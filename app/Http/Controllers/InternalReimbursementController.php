<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ExpenseDetail;
use App\Models\InternalReimbursement;
use App\Models\InternalReimbursementFile;
use App\Models\User;
use App\Services\DriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InternalReimbursementController extends Controller
{
    /**
     * Display a listing of internal reimbursements.
     */
    public function index(): Response
    {
        $reimbursements = InternalReimbursement::with(['fromPerson', 'toPerson', 'expenseDetail', 'files'])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'reimbursement_code' => $r->reimbursement_code,
                    'date' => $r->date?->format('Y-m-d'),
                    'amount' => $r->amount_cents / 100, // Rupees
                    'from_person' => $r->fromPerson ? ['id' => $r->fromPerson->id, 'name' => $r->fromPerson->name] : null,
                    'to_person' => $r->toPerson ? ['id' => $r->toPerson->id, 'name' => $r->toPerson->name] : null,
                    'expense_detail' => $r->expenseDetail ? [
                        'id' => $r->expenseDetail->id,
                        'expense_id' => $r->expenseDetail->expense_id,
                        'detail_code' => $r->expenseDetail->detail_code,
                        'description' => $r->expenseDetail->description,
                    ] : null,
                    'notes' => $r->notes,
                    'files' => $r->files->map(fn ($f) => [
                        'id' => $f->id,
                        'file_name' => $f->file_name,
                        'drive_file_id' => $f->drive_file_id,
                    ]),
                    'created_at' => $r->created_at->format('Y-m-d H:i'),
                ];
            });

        $totalReimbursements = InternalReimbursement::sum('amount_cents');

        return Inertia::render('InternalTransfers/Index', [
            'reimbursements' => $reimbursements,
            'totalReimbursements' => $totalReimbursements / 100, // Rupees
        ]);
    }

    /**
     * Show the form for creating a new internal reimbursement.
     */
    public function create(): Response
    {
        $people = Contact::orderBy('name')->get(['id', 'name', 'type']);

        // Calculate next code (e.g., IT001)
        $lastReimb = InternalReimbursement::latest('id')->first();
        $nextCode = 'IT001';

        if ($lastReimb && preg_match('/^IT(\d+)$/', $lastReimb->reimbursement_code, $matches)) {
            $num = intval($matches[1]) + 1;
            $nextCode = 'IT'.str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        // Get expense details that have a paid_by_person_id set (i.e., someone paid out-of-pocket)
        // Only show expenses with remaining balance > 0
        $expenseDetails = ExpenseDetail::with(['expense', 'budgetLine'])
            ->whereNotNull('paid_by_person_id')
            ->whereRaw('amount_cents > total_reimbursed_cents')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'detail_code' => $d->detail_code,
                'description' => $d->description,
                'amount' => $d->amount_cents / 100, // Rupees
                'total_reimbursed' => $d->total_reimbursed_cents / 100,
                'remaining' => ($d->amount_cents - $d->total_reimbursed_cents) / 100,
                'paid_by_person_id' => $d->paid_by_person_id,
                'budget_line' => $d->budgetLine ? [
                    'code' => $d->budgetLine->code,
                    'category' => $d->budgetLine->category,
                    'name' => $d->budgetLine->name,
                    'allocated' => $d->budgetLine->allocated_cents / 100,
                    'balance' => $d->budgetLine->remaining_cents / 100,
                ] : null,
            ]);

        return Inertia::render('InternalTransfers/Create', [
            'people' => $people,
            'expenseDetails' => $expenseDetails,
            'suggestedCode' => $nextCode,
        ]);
    }

    /**
     * Store a newly created internal reimbursement.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canCreate(), 403, 'You do not have permission to create records.');

        // Helper to resolve ID or Name to a Person ID
        $resolvePersonId = function ($input) {
            if (is_numeric($input)) {
                return $input;
            }
            if (is_string($input) && ! empty($input)) {
                $contact = Contact::firstOrCreate(
                    ['name' => $input],
                    ['type' => 'member']
                );

                return $contact->id;
            }

            return null;
        };

        $request->merge([
            'from_person_id' => $resolvePersonId($request->input('from_person_id')),
            'to_person_id' => $resolvePersonId($request->input('to_person_id')),
        ]);

        $validated = $request->validate([
            'reimbursement_code' => 'required|string|unique:internal_reimbursements,reimbursement_code',
            'expense_detail_id' => 'nullable|exists:expense_details,id',
            'from_person_id' => 'required|exists:contacts,id',
            'to_person_id' => 'required|exists:contacts,id|different:from_person_id',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'nullable|date',
            'notes' => 'nullable|string',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'file|max:10240', // 10MB
        ]);

        DB::transaction(function () use ($validated, $request) {
            $reimbursement = InternalReimbursement::create([
                'reimbursement_code' => $validated['reimbursement_code'],
                'expense_detail_id' => $validated['expense_detail_id'] ?? null,
                'from_person_id' => $validated['from_person_id'],
                'to_person_id' => $validated['to_person_id'],
                'amount_cents' => (int) round($validated['amount'] * 100),
                'date' => $validated['date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Update expense detail's total_reimbursed_cents
            if ($reimbursement->expense_detail_id) {
                ExpenseDetail::where('id', $reimbursement->expense_detail_id)
                    ->increment('total_reimbursed_cents', $reimbursement->amount_cents);
            }

            // Upload files if provided
            if ($request->hasFile('proof_files')) {
                $driveService = new DriveService;

                foreach ($request->file('proof_files') as $file) {
                    $uploadResult = $driveService->uploadReceipt(
                        $file,
                        'Internal Transfers',
                        $validated['date'] ?? null,
                        $validated['reimbursement_code']
                    );

                    InternalReimbursementFile::create([
                        'internal_reimbursement_id' => $reimbursement->id,
                        'drive_file_id' => $uploadResult['file_id'],
                        'drive_folder_id' => $uploadResult['folder_id'],
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                    ]);
                }
            }
        });

        return redirect()->route('internal-reimbursements.index')
            ->with('success', 'Internal reimbursement recorded successfully.');
    }

    /**
     * Display the specified internal reimbursement.
     */
    public function show(InternalReimbursement $internalReimbursement): Response
    {
        $internalReimbursement->load([
            'fromPerson',
            'toPerson',
            'expenseDetail.expense',
            'expenseDetail.budgetLine',
            'files',
        ]);

        return Inertia::render('InternalTransfers/Show', [
            'reimbursement' => [
                'id' => $internalReimbursement->id,
                'reimbursement_code' => $internalReimbursement->reimbursement_code,
                'date' => $internalReimbursement->date?->format('Y-m-d'),
                'amount' => $internalReimbursement->amount_cents / 100, // Rupees
                'from_person' => $internalReimbursement->fromPerson ? [
                    'id' => $internalReimbursement->fromPerson->id,
                    'name' => $internalReimbursement->fromPerson->name,
                    'type' => $internalReimbursement->fromPerson->type,
                ] : null,
                'to_person' => $internalReimbursement->toPerson ? [
                    'id' => $internalReimbursement->toPerson->id,
                    'name' => $internalReimbursement->toPerson->name,
                    'type' => $internalReimbursement->toPerson->type,
                ] : null,
                'expense_detail' => $internalReimbursement->expenseDetail ? [
                    'id' => $internalReimbursement->expenseDetail->id,
                    'expense_id' => $internalReimbursement->expenseDetail->expense_id,
                    'detail_code' => $internalReimbursement->expenseDetail->detail_code,
                    'description' => $internalReimbursement->expenseDetail->description,
                    'expense_title' => $internalReimbursement->expenseDetail->expense?->title,
                    'budget_line' => $internalReimbursement->expenseDetail->budgetLine ? [
                        'code' => $internalReimbursement->expenseDetail->budgetLine->code,
                        'name' => $internalReimbursement->expenseDetail->budgetLine->name,
                    ] : null,
                ] : null,
                'notes' => $internalReimbursement->notes,
                'attachments' => $internalReimbursement->files->map(fn ($f) => [
                    'id' => $f->id,
                    'file_name' => $f->file_name,
                    'file_id' => $f->drive_file_id,
                ]),
                'created_at' => $internalReimbursement->created_at->format('Y-m-d H:i'),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified internal reimbursement.
     */
    public function edit(InternalReimbursement $internalReimbursement): Response
    {
        $people = Contact::orderBy('name')->get(['id', 'name', 'type']);

        // Load the reimbursement with necessary relationships
        $internalReimbursement->load(['fromPerson', 'toPerson', 'files']);

        return Inertia::render('InternalTransfers/Edit', [
            'people' => $people,
            'reimbursement' => [
                'id' => $internalReimbursement->id,
                'reimbursement_code' => $internalReimbursement->reimbursement_code,
                'expense_detail_id' => $internalReimbursement->expense_detail_id,
                'from_person_id' => $internalReimbursement->from_person_id,
                'to_person_id' => $internalReimbursement->to_person_id,
                'amount' => $internalReimbursement->amount_cents / 100, // Rupees
                'date' => $internalReimbursement->date ? $internalReimbursement->date->format('Y-m-d') : '',
                'notes' => $internalReimbursement->notes,
                'files' => $internalReimbursement->files->map(fn ($f) => [
                    'id' => $f->id,
                    'file_name' => $f->file_name,
                    'drive_file_id' => $f->drive_file_id,
                ]),
            ],
            'expenseDetails' => ExpenseDetail::with(['expense', 'budgetLine'])
                ->whereNotNull('paid_by_person_id')
                ->where(function ($query) use ($internalReimbursement) {
                    // Show expenses with remaining balance OR the currently linked expense
                    $query->whereRaw('amount_cents > total_reimbursed_cents')
                        ->orWhere('id', $internalReimbursement->expense_detail_id);
                })
                ->orderByDesc('created_at')
                ->get()
                ->map(fn ($d) => [
                    'id' => $d->id,
                    'detail_code' => $d->detail_code,
                    'description' => $d->description,
                    'amount' => $d->amount_cents / 100, // Rupees
                    'total_reimbursed' => $d->total_reimbursed_cents / 100,
                    'remaining' => ($d->amount_cents - $d->total_reimbursed_cents) / 100,
                    'paid_by_person_id' => $d->paid_by_person_id,
                    'budget_line' => $d->budgetLine ? [
                        'code' => $d->budgetLine->code,
                        'category' => $d->budgetLine->category,
                        'name' => $d->budgetLine->name,
                        'allocated' => $d->budgetLine->allocated_cents / 100,
                        'balance' => $d->budgetLine->remaining_cents / 100,
                    ] : null,
                ]),
        ]);
    }

    /**
     * Update the specified internal reimbursement in storage.
     */
    public function update(Request $request, InternalReimbursement $internalReimbursement)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canEdit(), 403, 'You do not have permission to edit records.');

        // Helper to resolve ID or Name to a Person ID
        $resolvePersonId = function ($input) {
            if (is_numeric($input)) {
                return $input;
            }
            if (is_string($input) && ! empty($input)) {
                $contact = Contact::firstOrCreate(
                    ['name' => $input],
                    ['type' => 'member']
                );

                return $contact->id;
            }

            return null;
        };

        $request->merge([
            'from_person_id' => $resolvePersonId($request->input('from_person_id')),
            'to_person_id' => $resolvePersonId($request->input('to_person_id')),
        ]);

        $validated = $request->validate([
            'reimbursement_code' => 'required|string|unique:internal_reimbursements,reimbursement_code,'.$internalReimbursement->id,
            'expense_detail_id' => 'nullable|exists:expense_details,id',
            'from_person_id' => 'required|exists:contacts,id',
            'to_person_id' => 'required|exists:contacts,id|different:from_person_id',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'nullable|date',
            'notes' => 'nullable|string',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'file|max:10240', // 10MB
            'delete_file_ids' => 'nullable|array',
            'delete_file_ids.*' => 'exists:internal_reimbursement_files,id',
        ]);

        DB::transaction(function () use ($validated, $request, $internalReimbursement) {
            // Capture old values for adjustment
            $oldExpenseDetailId = $internalReimbursement->expense_detail_id;
            $oldAmountCents = $internalReimbursement->amount_cents;
            $newAmountCents = (int) round($validated['amount'] * 100);
            $newExpenseDetailId = $validated['expense_detail_id'] ?? null;

            $internalReimbursement->update([
                'reimbursement_code' => $validated['reimbursement_code'],
                'expense_detail_id' => $newExpenseDetailId,
                'from_person_id' => $validated['from_person_id'],
                'to_person_id' => $validated['to_person_id'],
                'amount_cents' => $newAmountCents,
                'date' => $validated['date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Adjust total_reimbursed_cents based on changes
            if ($oldExpenseDetailId !== $newExpenseDetailId) {
                // Expense changed: decrement old, increment new
                if ($oldExpenseDetailId) {
                    ExpenseDetail::where('id', $oldExpenseDetailId)
                        ->decrement('total_reimbursed_cents', $oldAmountCents);
                }
                if ($newExpenseDetailId) {
                    ExpenseDetail::where('id', $newExpenseDetailId)
                        ->increment('total_reimbursed_cents', $newAmountCents);
                }
            } elseif ($newExpenseDetailId && $oldAmountCents !== $newAmountCents) {
                // Same expense, different amount: adjust the difference
                $difference = $newAmountCents - $oldAmountCents;
                if ($difference > 0) {
                    ExpenseDetail::where('id', $newExpenseDetailId)
                        ->increment('total_reimbursed_cents', $difference);
                } else {
                    ExpenseDetail::where('id', $newExpenseDetailId)
                        ->decrement('total_reimbursed_cents', abs($difference));
                }
            }

            $driveService = new DriveService;

            // 1. Handle File Deletions
            if (! empty($validated['delete_file_ids'])) {
                foreach ($validated['delete_file_ids'] as $fileId) {
                    $fileRecord = InternalReimbursementFile::find($fileId);
                    if ($fileRecord && $fileRecord->internal_reimbursement_id === $internalReimbursement->id) {
                        // Delete from Google Drive
                        if ($fileRecord->drive_file_id) {
                            try {
                                $driveService->deleteFile($fileRecord->drive_file_id);
                            } catch (\Exception $e) {
                                // Log error but continue to delete record
                                \Illuminate\Support\Facades\Log::error("Failed to delete Drive file {$fileRecord->drive_file_id}: ".$e->getMessage());
                            }
                        }
                        // Delete database record
                        $fileRecord->delete();
                    }
                }
            }

            // 2. Handle New File Uploads
            if ($request->hasFile('proof_files')) {
                foreach ($request->file('proof_files') as $file) {
                    $uploadResult = $driveService->uploadReceipt(
                        $file,
                        'Internal Transfers',
                        $validated['date'] ?? null,
                        $validated['reimbursement_code']
                    );

                    InternalReimbursementFile::create([
                        'internal_reimbursement_id' => $internalReimbursement->id,
                        'drive_file_id' => $uploadResult['file_id'],
                        'drive_folder_id' => $uploadResult['folder_id'],
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                    ]);
                }
            }
        });

        return redirect()->route('internal-reimbursements.index')
            ->with('success', 'Internal reimbursement updated successfully.');
    }

    /**
     * Remove the specified internal reimbursement.
     */
    public function destroy(InternalReimbursement $internalReimbursement)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canDelete(), 403, 'You do not have permission to delete records.');

        // Decrement total_reimbursed_cents before deleting
        if ($internalReimbursement->expense_detail_id) {
            ExpenseDetail::where('id', $internalReimbursement->expense_detail_id)
                ->decrement('total_reimbursed_cents', $internalReimbursement->amount_cents);
        }

        $internalReimbursement->delete();

        return redirect()->route('internal-reimbursements.index')
            ->with('success', 'Internal reimbursement deleted successfully.');
    }
}

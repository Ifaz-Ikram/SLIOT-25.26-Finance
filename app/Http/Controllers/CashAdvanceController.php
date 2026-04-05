<?php

namespace App\Http\Controllers;

use App\Models\CashAdvance;
use App\Models\CashAdvanceFile;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CashAdvanceController extends Controller
{
    public function index(): Response
    {
        $advances = CashAdvance::with('person')
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($advance) {
                return [
                    'id' => $advance->id,
                    'advance_ref' => $advance->advance_ref,
                    'date' => $advance->date?->format('Y-m-d'),
                    'person' => $advance->person ? [
                        'id' => $advance->person->id,
                        'name' => $advance->person->name,
                    ] : null,
                    'amount' => $advance->amount_cents / 100, // Rupees
                    'method' => $advance->method,
                ];
            });

        // Calculate totals by person
        $byPerson = CashAdvance::with('person')
            ->selectRaw('person_id, SUM(amount_cents) as total_cents')
            ->groupBy('person_id')
            ->get()
            ->map(fn ($row) => [
                'person' => $row->person,
                'amount' => $row->total_cents / 100, // Matching frontend expected field name
            ]);

        return Inertia::render('FundWithdrawals/Index', [
            'advances' => $advances,
            'byPerson' => $byPerson,
        ]);
    }

    /**
     * Show the form for creating a new cash advance.
     */
    public function create(): Response
    {
        $people = Contact::all(['id', 'name', 'type']);

        $latestRef = CashAdvance::query()
            ->select('advance_ref')
            ->where('advance_ref', 'LIKE', 'FW%') // SQLite compatible pattern
            ->orderByRaw('CAST(SUBSTR(advance_ref, 3) AS INTEGER) DESC') // SQLite SUBSTR syntax
            ->value('advance_ref');

        $nextRef = 'FW001';
        if ($latestRef && preg_match('/FW(\d+)/', $latestRef, $matches)) {
            $num = intval($matches[1]) + 1;
            $nextRef = 'FW'.str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        // Final safety check
        while (CashAdvance::where('advance_ref', $nextRef)->exists()) {
            $num++;
            $nextRef = 'FW'.str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        return Inertia::render('FundWithdrawals/Create', [
            'people' => $people,
            'suggestedRef' => $nextRef,
        ]);
    }

    /**
     * Store a newly created cash advance.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canCreate(), 403, 'You do not have permission to create records.');

        $validated = $request->validate([
            'advance_ref' => 'required|string|unique:cash_advances,advance_ref',
            'person_id' => 'required|exists:contacts,id',
            'date' => 'nullable|date',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,bank_transfer,cheque,online',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'file|max:10240', // 10MB
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $mainFileId = null;
            $uploadedFiles = [];

            if ($request->hasFile('proof_files')) {
                $driveService = new \App\Services\DriveService;

                foreach ($request->file('proof_files') as $file) {
                    $uploadResult = $driveService->uploadReceipt(
                        $file,
                        'Fund Withdrawals',
                        $validated['date'],
                        $validated['advance_ref']
                    );

                    $uploadedFiles[] = [
                        'file_id' => $uploadResult['file_id'],
                        'folder_id' => $uploadResult['folder_id'],
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                    ];

                    if (! $mainFileId) {
                        $mainFileId = $uploadResult['file_id'];
                    }
                }
            }

            $advance = CashAdvance::create([
                'advance_ref' => $validated['advance_ref'],
                'person_id' => $validated['person_id'],
                'date' => $validated['date'],
                'amount_cents' => (int) round($validated['amount'] * 100),
                'method' => $validated['method'],
                'proof_drive_file_id' => $mainFileId,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($uploadedFiles as $f) {
                CashAdvanceFile::create([
                    'cash_advance_id' => $advance->id,
                    'file_id' => $f['file_id'],
                    'folder_id' => $f['folder_id'],
                    'file_name' => $f['file_name'],
                    'mime_type' => $f['mime_type'],
                ]);
            }
        });

        return redirect()->route('cash-advances.index')
            ->with('success', 'Cash advance created successfully.');
    }

    /**
     * Display the specified cash advance.
     */
    public function show(CashAdvance $cashAdvance): Response
    {
        $cashAdvance->load(['person', 'files']);

        // Map Attachments
        $attachments = $cashAdvance->files->map(function ($file) {
            return [
                'id' => $file->id,
                'file_id' => $file->file_id,
                'file_name' => $file->file_name,
                'mime_type' => 'application/octet-stream', // Default
            ];
        });

        // Fallback for legacy
        if ($attachments->isEmpty() && $cashAdvance->proof_drive_file_id) {
            $attachments->push([
                'id' => 'legacy',
                'file_id' => $cashAdvance->proof_drive_file_id,
                'file_name' => 'Legacy Proof',
                'mime_type' => 'application/pdf',
            ]);
        }

        return Inertia::render('FundWithdrawals/Show', [
            'advance' => [
                'id' => $cashAdvance->id,
                'advance_ref' => $cashAdvance->advance_ref,
                'date' => $cashAdvance->date?->format('Y-m-d'),
                'person' => $cashAdvance->person ? [
                    'id' => $cashAdvance->person->id,
                    'name' => $cashAdvance->person->name,
                    'type' => $cashAdvance->person->type,
                    'email' => $cashAdvance->person->email,
                ] : null,
                'amount' => $cashAdvance->amount_cents / 100, // Rupees
                'method' => $cashAdvance->method,
                'notes' => $cashAdvance->notes,
                'created_at' => $cashAdvance->created_at,
            ],
            'attachments' => $attachments,
        ]);
    }

    /**
     * Show the form for editing the specified cash advance.
     */
    public function edit(CashAdvance $cashAdvance): Response
    {
        $cashAdvance->load('files');
        $people = Contact::all(['id', 'name', 'type']);

        return Inertia::render('FundWithdrawals/Edit', [
            'people' => $people,
            'advance' => [
                'id' => $cashAdvance->id,
                'advance_ref' => $cashAdvance->advance_ref,
                'date' => $cashAdvance->date?->format('Y-m-d'),
                'person_id' => $cashAdvance->person_id,
                'amount' => $cashAdvance->amount_cents / 100, // Rupees
                'method' => $cashAdvance->method,
                'proof_drive_file_id' => $cashAdvance->proof_drive_file_id,
                'notes' => $cashAdvance->notes,
                'files' => $cashAdvance->files->map(fn ($f) => [
                    'id' => $f->id,
                    'file_name' => $f->file_name,
                    'file_id' => $f->file_id,
                ]),
            ],
        ]);
    }

    /**
     * Update the specified cash advance in storage.
     */
    public function update(Request $request, CashAdvance $cashAdvance)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canEdit(), 403, 'You do not have permission to edit records.');

        $validated = $request->validate([
            'advance_ref' => 'required|string|unique:cash_advances,advance_ref,'.$cashAdvance->id,
            'person_id' => 'required|exists:contacts,id',
            'date' => 'nullable|date',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,bank_transfer,cheque,online',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'file|max:10240', // 10MB
            'delete_file_ids' => 'nullable|array',
            'delete_file_ids.*' => 'exists:cash_advance_files,id',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $request, $cashAdvance) {
            $cashAdvance->update([
                'advance_ref' => $validated['advance_ref'],
                'person_id' => $validated['person_id'],
                'date' => $validated['date'],
                'amount_cents' => (int) round($validated['amount'] * 100),
                'method' => $validated['method'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $driveService = new \App\Services\DriveService;

            if (! empty($validated['delete_file_ids'])) {
                foreach ($validated['delete_file_ids'] as $fileId) {
                    $fileRecord = CashAdvanceFile::find($fileId);
                    if ($fileRecord && $fileRecord->cash_advance_id === $cashAdvance->id) {
                        if ($fileRecord->file_id) {
                            try {
                                $driveService->deleteFile($fileRecord->file_id);
                            } catch (\Exception $e) {
                                \Illuminate\Support\Facades\Log::error("Failed to delete Drive file {$fileRecord->file_id}: ".$e->getMessage());
                            }
                        }
                        $fileRecord->delete();
                    }
                }
            }

            if ($request->hasFile('proof_files')) {
                foreach ($request->file('proof_files') as $file) {
                    $uploadResult = $driveService->uploadReceipt(
                        $file,
                        'Fund Withdrawals',
                        $validated['date'],
                        $validated['advance_ref']
                    );

                    CashAdvanceFile::create([
                        'cash_advance_id' => $cashAdvance->id,
                        'file_id' => $uploadResult['file_id'],
                        'folder_id' => $uploadResult['folder_id'],
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                    ]);

                    if (! $cashAdvance->proof_drive_file_id) {
                        $cashAdvance->update(['proof_drive_file_id' => $uploadResult['file_id']]);
                    }
                }
            }
        });

        return redirect()->route('cash-advances.index')
            ->with('success', 'Fund withdrawal updated successfully.');
    }

    /**
     * Remove the specified cash advance.
     */
    public function destroy(CashAdvance $cashAdvance)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canDelete(), 403, 'You do not have permission to delete records.');

        $cashAdvance->delete();

        return redirect()->route('cash-advances.index')
            ->with('success', 'Fund withdrawal deleted successfully.');
    }
}

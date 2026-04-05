<?php

namespace App\Http\Controllers;

use App\Jobs\BackfillExpenseFileShortcutsJob;
use App\Models\BudgetLine;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\ExpenseDetail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    /**
     * Display listing of expenses with computed totals.
     */
    public function index(): Response
    {
        $expenses = Expense::with(['details.paymentLines', 'details.budgetLine', 'details.paidBy', 'attachments'])
            ->get()
            ->map(function ($expense) {
                $spentCents = $expense->details->sum('amount_cents');
                $reimbursedCents = $expense->details->flatMap(fn ($d) => $d->paymentLines)->sum('amount_cents');

                // Determine budget line display
                $uniqueBudgetLines = $expense->details->pluck('budgetLine')->unique('id')->filter();
                $budgetLinesList = $uniqueBudgetLines->map(fn ($line) => [
                    'id' => $line->id,
                    'code' => $line->code,
                    'name' => $line->name,
                    'category' => $line->category,
                    'allocated' => $line->allocated_cents / 100,
                    'spent' => $line->total_spent_cents / 100,
                    'balance' => $line->remaining_cents / 100,
                ])->values();
                $budgetLineDisplay = null;

                if ($uniqueBudgetLines->count() > 1) {
                    $budgetLineDisplay = [
                        'code' => 'SPLIT',
                        'name' => 'Multiple Lines',
                        'category' => 'Various',
                        'allocated' => $uniqueBudgetLines->sum('allocated_cents') / 100,
                        'spent' => $uniqueBudgetLines->sum(fn ($l) => $l->total_spent_cents) / 100,
                        'balance' => $uniqueBudgetLines->sum(fn ($l) => $l->remaining_cents) / 100,
                    ];
                } elseif ($uniqueBudgetLines->count() === 1) {
                    $line = $uniqueBudgetLines->first();
                    $budgetLineDisplay = [
                        'code' => $line->code,
                        'name' => $line->name,
                        'category' => $line->category,
                        'allocated' => $line->allocated_cents / 100,
                        'spent' => $line->total_spent_cents / 100,
                        'balance' => $line->remaining_cents / 100,
                    ];
                }

                // Determine category display (from budget line categories)
                $categories = $uniqueBudgetLines->pluck('category')->filter()->unique()->values()->all();
                $hasUnallocated = $expense->details->contains(fn ($d) => ! $d->budgetLine);
                if ($hasUnallocated) {
                    $categories[] = 'Unallocated';
                    $categories = collect($categories)->unique()->values()->all();
                }
                if (count($categories) === 0) {
                    $categories = [$expense->category ?: 'Unallocated'];
                }
                $categoryDisplay = implode(', ', $categories);

                // Determine Paid By display
                $uniquePayers = $expense->details->pluck('paidBy.name')->unique()->filter();
                $paidByDisplay = $uniquePayers->count() > 1 ? 'Multiple People' : ($uniquePayers->first() ?? '—');

                // Map Attachments
                $attachments = $expense->attachments->map(function ($file) {
                    return [
                        'id' => $file->id,
                        'file_id' => $file->file_id,
                        'file_name' => $file->file_name,
                    ];
                });

                // Fallback for legacy (if no attachments but legacy exists)
                if ($attachments->isEmpty()) {
                    $legacyFileId = $expense->details->first()?->receipt_drive_file_id;
                    if ($legacyFileId) {
                        $attachments->push([
                            'id' => 'legacy',
                            'file_id' => $legacyFileId,
                            'file_name' => 'Receipt',
                        ]);
                    }
                }

                return [
                    'id' => $expense->id,
                    'expense_code' => $expense->expense_code,
                    'title' => $expense->title,
                    'category' => $expense->category,
                    'categories' => $categories,
                    'category_display' => $categoryDisplay,
                    'budget_line' => $budgetLineDisplay,
                    'budget_lines' => $budgetLinesList,
                    'paid_by' => $paidByDisplay,
                    'attachments' => $attachments,
                    'date' => $expense->details->first()?->date?->format('Y-m-d') ?? null,
                    'spent' => $spentCents / 100,
                    'reimbursed' => $reimbursedCents / 100,
                    'outstanding' => ($spentCents - $reimbursedCents) / 100,
                    'status' => $expense->status,
                ];
            });

        return Inertia::render('BillsAndExpenses/Index', [
            'expenses' => $expenses,
        ]);
    }

    /**
     * Show expense details with line items.
     */
    public function show(Expense $expense): Response
    {
        $expense->load(['details.paidBy', 'details.paymentLines', 'details.budgetLine', 'attachments']);

        $spentCents = $expense->details->sum('amount_cents');

        $details = $expense->details->map(function ($detail) {
            $reimbursedCents = $detail->paymentLines->sum('amount_cents');

            return [
                'id' => $detail->id,
                'detail_code' => $detail->detail_code,
                'date' => $detail->date?->format('Y-m-d'),
                'description' => $detail->description,
                'amount' => $detail->amount_cents / 100, // Rupees
                'budget_line' => $detail->budgetLine ? [
                    'id' => $detail->budgetLine->id,
                    'code' => $detail->budgetLine->code,
                    'name' => $detail->budgetLine->name,
                    'category' => $detail->budgetLine->category,
                    'allocated' => $detail->budgetLine->allocated_cents / 100,
                    'spent' => $detail->budgetLine->total_spent_cents / 100,
                    'balance' => $detail->budgetLine->remaining_cents / 100,
                ] : null,
                'paid_by' => [
                    'id' => $detail->paidBy?->id,
                    'name' => $detail->paidBy?->name ?? 'Unknown',
                ],
                'vendor_name' => $detail->vendor_name,
                'vendor_payment_method' => $detail->vendor_payment_method,
                'receipt_drive_file_id' => $detail->receipt_drive_file_id,
                'reimbursed' => $reimbursedCents / 100,
                'outstanding' => ($detail->amount_cents - $reimbursedCents) / 100,
                'is_paid' => $reimbursedCents >= $detail->amount_cents,
            ];
        });

        // Determine main payer and date from first detail
        $firstDetail = $expense->details->first();
        $date = $firstDetail?->date?->format('Y-m-d');
        $personName = $firstDetail?->paidBy?->name;

        // Map Attachments
        $attachments = $expense->attachments->map(function ($file) {
            return [
                'id' => $file->id,
                'file_id' => $file->file_id,
                'file_name' => $file->file_name,
                'mime_type' => $file->mime_type,
            ];
        });

        // Fallback for legacy (if no attachments but legacy exists)
        if ($attachments->isEmpty() && $firstDetail?->receipt_drive_file_id) {
            $attachments->push([
                'id' => 'legacy',
                'file_id' => $firstDetail->receipt_drive_file_id,
                'file_name' => 'Legacy Receipt',
                'mime_type' => 'application/pdf',
            ]);
        }

        // Calculate variance (balance of unique budget lines)
        $uniqueBudgetLines = $expense->details->pluck('budgetLine')->unique('id')->filter();
        $totalBalance = $uniqueBudgetLines->sum(fn ($l) => $l->remaining_cents) / 100;

        return Inertia::render('BillsAndExpenses/Show', [
            'expense' => [
                'id' => $expense->id,
                'expense_code' => $expense->expense_code,
                'title' => $expense->title,
                'description' => $expense->description,
                'category' => $expense->category,
                'status' => $expense->status,
                'spent' => $spentCents / 100,
                'date' => $date,
                'person_name' => $personName,
                'variance' => $totalBalance,
            ],
            'details' => $details,
            'attachments' => $attachments,
            'people' => Contact::all(['id', 'name', 'type']),
            'budgetLines' => BudgetLine::all(),
        ]);
    }

    /**
     * Show form to create a new expense.
     */
    public function create(): Response
    {
        $budgetLines = BudgetLine::with('details')->get()->map(fn ($b) => [
            'id' => $b->id,
            'code' => $b->code,
            'name' => $b->name,
            'category' => $b->category,
            'allocated' => $b->allocated_cents / 100,
            'spent' => $b->total_spent_cents / 100,
            'balance' => $b->remaining_cents / 100,
        ]);

        // Calculate next code (e.g., BnE001)
        $lastExpense = Expense::latest('id')->first();
        $nextCode = 'BnE001';

        if ($lastExpense && preg_match('/^(?:BnE|E|B)(\d+)$/', $lastExpense->expense_code, $matches)) {
            $num = intval($matches[1]) + 1;
            $nextCode = 'BnE'.str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        // Get people names for autocomplete
        $peopleNames = Contact::distinct()->pluck('name');

        return Inertia::render('BillsAndExpenses/Create', [
            'budgetLines' => $budgetLines,
            'suggestedCode' => $nextCode,
            'peopleNames' => $peopleNames,
        ]);
    }

    /**
     * Store a newly created expense.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canCreate(), 403, 'You do not have permission to create records.');

        \Illuminate\Support\Facades\Log::info('Expense Store Initiated', $request->all());

        $validated = $request->validate([
            'expense_code' => 'required|string|unique:expenses,expense_code',
            'category' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'date' => 'nullable|date',
            'person_name' => 'required|string|max:255',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:10240',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.budget_line_id' => 'nullable|exists:budget_lines,id',
            'items.*.amount' => 'required|numeric', // Rupees
        ]);

        \Illuminate\Support\Facades\Log::info('Expense Validation Passed', $validated);

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request) {
            $items = collect($validated['items']);
            $budgetLineIds = $items->pluck('budget_line_id')->filter()->unique()->values();
            $budgetLinesById = BudgetLine::whereIn('id', $budgetLineIds)->get()->keyBy('id');
            $hasUnallocated = $items->contains(fn ($item) => empty($item['budget_line_id']));

            $itemCategories = $budgetLineIds
                ->map(fn ($id) => $budgetLinesById[$id]->category ?? null)
                ->filter()
                ->unique()
                ->values();

            if ($hasUnallocated) {
                $itemCategories = $itemCategories->push('Unallocated')->unique()->values();
            }

            $derivedCategory = $validated['category'] ?? '';
            if ($itemCategories->count() === 1) {
                $derivedCategory = $itemCategories->first();
            } elseif ($itemCategories->count() > 1) {
                $derivedCategory = 'Various';
            } elseif (empty($derivedCategory)) {
                $derivedCategory = 'Unallocated';
            }

            // 1. Create/Find Contact
            $contact = Contact::firstOrCreate(
                ['name' => $validated['person_name']],
                ['type' => 'external']
            );

            // 2. Create Expense Header
            $expense = Expense::create([
                'expense_code' => $validated['expense_code'],
                'category' => $derivedCategory, // Auto-set from items
                'title' => $validated['title'],
                'status' => 'ongoing',
            ]);

            // 3. Upload Files to Drive
            $mainFileId = null;
            $mainFolderId = null;

            if ($request->hasFile('proof_files')) {
                $driveService = new \App\Services\DriveService;

                // Root folder for Expenses
                $expensesRootId = $driveService->getOrCreateFolder('Bills & Expenses');

                $budgetLineFolders = [];
                foreach ($budgetLineIds as $lineId) {
                    $line = $budgetLinesById[$lineId];
                    if ($line) {
                        $folderName = trim("{$line->code} - {$line->name}");
                        $budgetLineFolders[$lineId] = $driveService->getOrCreateFolder($folderName, $expensesRootId);
                    }
                }
                $unallocatedFolderId = $hasUnallocated ? $driveService->getOrCreateFolder('Unallocated', $expensesRootId) : null;

                $primaryFolderId = null;
                foreach ($validated['items'] as $item) {
                    $lineId = $item['budget_line_id'] ?? null;
                    if ($lineId && isset($budgetLineFolders[$lineId])) {
                        $primaryFolderId = $budgetLineFolders[$lineId];
                        break;
                    }
                }
                if (! $primaryFolderId && $unallocatedFolderId) {
                    $primaryFolderId = $unallocatedFolderId;
                }
                if (! $primaryFolderId) {
                    $primaryFolderId = $driveService->getOrCreateFolder($derivedCategory, $expensesRootId);
                }

                $shortcutFolderIds = collect($budgetLineFolders)
                    ->values()
                    ->unique()
                    ->reject(fn ($id) => $id === $primaryFolderId)
                    ->values();
                if ($unallocatedFolderId && $unallocatedFolderId !== $primaryFolderId) {
                    $shortcutFolderIds->push($unallocatedFolderId);
                }

                foreach ($request->file('proof_files') as $file) {
                    $uploadResult = $driveService->uploadReceiptToFolder(
                        $file,
                        $primaryFolderId,
                        $validated['date'] ?? null,
                        $validated['title']
                    );

                    \App\Models\ExpenseFile::create([
                        'expense_id' => $expense->id,
                        'file_id' => $uploadResult['file_id'],
                        'folder_id' => $uploadResult['folder_id'],
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                        'budget_line_shortcuts_at' => now(),
                    ]);

                    foreach ($shortcutFolderIds as $folderId) {
                        try {
                            $driveService->createShortcut($uploadResult['file_id'], $folderId, $uploadResult['file_name']);
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning('Drive shortcut creation failed: '.$e->getMessage());
                        }
                    }

                    // Use first file as the "main" one for legacy columns
                    if (! $mainFileId) {
                        $mainFileId = $uploadResult['file_id'];
                        $mainFolderId = $uploadResult['folder_id'];
                    }
                }
            }

            // 4. Create Expense Details Loop

            foreach ($validated['items'] as $index => $item) {
                $detailNum = $index + 1;
                $detailCode = $expense->expense_code.'-'.str_pad($detailNum, 2, '0', STR_PAD_LEFT);

                ExpenseDetail::create([
                    'detail_code' => $detailCode,
                    'expense_id' => $expense->id,
                    'budget_line_id' => $item['budget_line_id'] ?? null,
                    'date' => $validated['date'] ?? null,
                    'description' => $item['description'],
                    'amount_cents' => (int) round($item['amount'] * 100), // Convert Rs to Cents
                    'paid_by_person_id' => $contact->id,
                    'receipt_drive_file_id' => $mainFileId,
                    'receipt_drive_folder_id' => $mainFolderId,
                ]);
            }
        });

        BackfillExpenseFileShortcutsJob::dispatch()->delay(now()->addSeconds(5));

        // Redirect to Show page
        $expense = Expense::where('expense_code', $validated['expense_code'])->first();

        return redirect()->route('expenses.show', $expense)
            ->with('success', 'Expense created successfully.');
    }

    /**
     * Show form to edit an expense.
     */
    public function edit(Expense $expense): Response
    {
        // 1. Lazy Migrate Legacy Files
        // Check if there are details with files but no corresponding entries in expense_files
        $legacyFileIds = $expense->details()
            ->whereNotNull('receipt_drive_file_id')
            ->distinct()
            ->pluck('receipt_drive_file_id', 'receipt_drive_folder_id'); // key is folder_id, value is file_id? No pluck is key/value.

        // actually pluck returns value keyed by key. If mapped like this ->pluck('value', 'key').
        // Let's just iterate details to be safe.
        foreach ($expense->details as $detail) {
            if ($detail->receipt_drive_file_id) {
                $exists = \App\Models\ExpenseFile::where('expense_id', $expense->id)
                    ->where('file_id', $detail->receipt_drive_file_id)
                    ->exists();

                if (! $exists) {
                    \App\Models\ExpenseFile::create([
                        'expense_id' => $expense->id,
                        'file_id' => $detail->receipt_drive_file_id,
                        'folder_id' => $detail->receipt_drive_folder_id,
                        'file_name' => 'Legacy Receipt', // We don't have the real name
                        'mime_type' => 'application/pdf', // Assumption
                    ]);
                }
            }
        }

        // 2. Load Relations
        $expense->load(['details.budgetLine', 'details.paidBy', 'attachments']);

        $budgetLines = BudgetLine::with('details')->get()->map(fn ($b) => [
            'id' => $b->id,
            'code' => $b->code,
            'name' => $b->name,
            'category' => $b->category,
            'allocated' => $b->allocated_cents / 100,
            'spent' => $b->total_spent_cents / 100,
            'balance' => $b->remaining_cents / 100,
        ]);

        $peopleNames = Contact::distinct()->pluck('name'); // Get people for autocomplete

        // Map details for frontend
        $details = $expense->details->map(function ($detail) {
            return [
                'id' => $detail->id,
                'description' => $detail->description,
                'budget_line_id' => $detail->budget_line_id,
                'amount' => $detail->amount_cents / 100, // Rupees
                'paid_by_person_id' => $detail->paid_by_person_id,
                'paid_by_name' => $detail->paidBy->name ?? '',
                'date' => $detail->date?->format('Y-m-d'), // Format for input[type=date]
                'receipt_drive_file_id' => $detail->receipt_drive_file_id,
                'receipt_drive_folder_id' => $detail->receipt_drive_folder_id,
            ];
        });

        return Inertia::render('BillsAndExpenses/Edit', [
            'expense' => $expense,
            'details' => $details,
            'budgetLines' => $budgetLines,
            'peopleNames' => $peopleNames,
        ]);
    }

    /**
     * Update the specified expense and its items.
     */
    public function update(Request $request, Expense $expense)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canEdit(), 403, 'You do not have permission to edit records.');

        $validated = $request->validate([
            'expense_code' => 'required|string|unique:expenses,expense_code,'.$expense->id,
            'category' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'date' => 'nullable|date',
            'person_name' => 'nullable|string|max:255',
            'status' => 'required|in:draft,ongoing,done,closed',
            'delete_file_ids' => 'nullable|array',
            'delete_file_ids.*' => 'integer|exists:expense_files,id',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'file|max:10240',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.budget_line_id' => 'nullable|exists:budget_lines,id',
            'items.*.amount' => 'required|numeric', // Rupees
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request, $expense) {
            $items = collect($validated['items']);
            $budgetLineIds = $items->pluck('budget_line_id')->filter()->unique()->values();
            $budgetLinesById = BudgetLine::whereIn('id', $budgetLineIds)->get()->keyBy('id');
            $hasUnallocated = $items->contains(fn ($item) => empty($item['budget_line_id']));

            $itemCategories = $budgetLineIds
                ->map(fn ($id) => $budgetLinesById[$id]->category ?? null)
                ->filter()
                ->unique()
                ->values();

            if ($hasUnallocated) {
                $itemCategories = $itemCategories->push('Unallocated')->unique()->values();
            }

            $derivedCategory = $validated['category'] ?? '';
            if ($itemCategories->count() === 1) {
                $derivedCategory = $itemCategories->first();
            } elseif ($itemCategories->count() > 1) {
                $derivedCategory = 'Various';
            } elseif (empty($derivedCategory)) {
                $derivedCategory = 'Unallocated';
            }

            // Update Expense Header
            $expense->update([
                'expense_code' => $validated['expense_code'],
                'category' => $derivedCategory,
                'title' => $validated['title'],
                'status' => $validated['status'],
            ]);

            $driveService = new \App\Services\DriveService;

            // 1. Handle Deletions
            if (! empty($validated['delete_file_ids'])) {
                foreach ($validated['delete_file_ids'] as $fileIdToDelete) {
                    $attachment = \App\Models\ExpenseFile::find($fileIdToDelete);
                    if ($attachment && $attachment->expense_id === $expense->id) {
                        try {
                            $driveService->deleteFile($attachment->file_id);
                            $attachment->delete();
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error("Failed to delete file {$attachment->file_id}: ".$e->getMessage());
                        }
                    }
                }
            }

            // 2. Handle New Uploads
            if ($request->hasFile('proof_files')) {
                $driveService = new \App\Services\DriveService;

                // Root folder for Expenses
                $expensesRootId = $driveService->getOrCreateFolder('Bills & Expenses');

                $budgetLineFolders = [];
                foreach ($budgetLineIds as $lineId) {
                    $line = $budgetLinesById[$lineId];
                    if ($line) {
                        $folderName = trim("{$line->code} - {$line->name}");
                        $budgetLineFolders[$lineId] = $driveService->getOrCreateFolder($folderName, $expensesRootId);
                    }
                }
                $unallocatedFolderId = $hasUnallocated ? $driveService->getOrCreateFolder('Unallocated', $expensesRootId) : null;

                $primaryFolderId = null;
                foreach ($validated['items'] as $item) {
                    $lineId = $item['budget_line_id'] ?? null;
                    if ($lineId && isset($budgetLineFolders[$lineId])) {
                        $primaryFolderId = $budgetLineFolders[$lineId];
                        break;
                    }
                }
                if (! $primaryFolderId && $unallocatedFolderId) {
                    $primaryFolderId = $unallocatedFolderId;
                }
                if (! $primaryFolderId) {
                    $primaryFolderId = $driveService->getOrCreateFolder($derivedCategory, $expensesRootId);
                }

                $shortcutFolderIds = collect($budgetLineFolders)
                    ->values()
                    ->unique()
                    ->reject(fn ($id) => $id === $primaryFolderId)
                    ->values();
                if ($unallocatedFolderId && $unallocatedFolderId !== $primaryFolderId) {
                    $shortcutFolderIds->push($unallocatedFolderId);
                }

                foreach ($request->file('proof_files') as $file) {
                    $uploadResult = $driveService->uploadReceiptToFolder(
                        $file,
                        $primaryFolderId,
                        $validated['date'] ?? null,
                        $validated['title']
                    );

                    \App\Models\ExpenseFile::create([
                        'expense_id' => $expense->id,
                        'file_id' => $uploadResult['file_id'],
                        'folder_id' => $uploadResult['folder_id'],
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                        'budget_line_shortcuts_at' => now(),
                    ]);

                    foreach ($shortcutFolderIds as $folderId) {
                        try {
                            $driveService->createShortcut($uploadResult['file_id'], $folderId, $uploadResult['file_name']);
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning('Drive shortcut creation failed: '.$e->getMessage());
                        }
                    }
                }
            }

            // 3. Sync Main File for Legacy Compatibility (First available file)
            $firstAttachment = $expense->attachments()->first();
            $mainFileId = $firstAttachment?->file_id;
            $mainFolderId = $firstAttachment?->folder_id;

            // Sync Items
            $incomingIds = collect($validated['items'])->pluck('id')->filter()->toArray();

            // Delete removed items
            $expense->details()->whereNotIn('id', $incomingIds)->delete();

            // Person resolution
            $personId = null;
            if (! empty($validated['person_name'])) {
                $contact = Contact::firstOrCreate(
                    ['name' => $validated['person_name']],
                    ['type' => 'external'] // Default role
                );
                $personId = $contact->id;
            }

            foreach ($validated['items'] as $index => $itemData) {
                // IMPORTANT: Validating 'amount' (Rs) and saving as 'amount_cents'
                $amountCents = (int) round(($itemData['amount'] ?? 0) * 100);

                // Determine item-specific person
                $itemPersonId = $personId;
                if (! $itemPersonId) {
                    // This handles case where user didn't change main name, try to keep existing person
                    // But if we are ENFORCING single payer, we generally want $personId from input.
                    // If 'person_name' input was blank (Edit.vue says "Leave blank to keep existing"), then we need to fetch existing person?
                    // But wait, `Edit.vue` behavior for `person_name` (Leave blank) is handled by...
                    // Actually, if `person_name` is blank in update, it means "don't change it"?
                    // My previous code: `person_name` is NULLABLE.
                    // If null, `$personId` is null.

                    // Fallback logic:
                    if (isset($itemData['id'])) {
                        $existing = ExpenseDetail::find($itemData['id']);
                        $itemPersonId = $existing?->paid_by_person_id;
                    }
                    if (! $itemPersonId) {
                        $itemPersonId = $expense->details->first()?->paid_by_person_id ?? Contact::first()->id ?? 1;
                    }
                }

                if (isset($itemData['id']) && $itemData['id']) {
                    // Update Existing
                    $detail = ExpenseDetail::find($itemData['id']);
                    if ($detail) {
                        $detail->update([
                            'description' => $itemData['description'],
                            'budget_line_id' => $itemData['budget_line_id'] ?? null,
                            'amount_cents' => $amountCents,
                            'date' => array_key_exists('date', $validated) ? $validated['date'] : $detail->date,
                            'paid_by_person_id' => $itemPersonId,
                            'receipt_drive_file_id' => $mainFileId, // Sync main file
                            'receipt_drive_folder_id' => $mainFolderId,
                        ]);
                    }
                } else {
                    // Create New
                    $detailNum = $expense->details()->count() + 1;
                    $detailCode = $expense->expense_code.'-'.str_pad($detailNum, 2, '0', STR_PAD_LEFT);

                    ExpenseDetail::create([
                        'detail_code' => $detailCode,
                        'expense_id' => $expense->id,
                        'budget_line_id' => $itemData['budget_line_id'] ?? null,
                        'date' => $validated['date'] ?? null,
                        'description' => $itemData['description'],
                        'amount_cents' => $amountCents,
                        'paid_by_person_id' => $itemPersonId,
                        'receipt_drive_file_id' => $mainFileId, // Sync main file
                        'receipt_drive_folder_id' => $mainFolderId,
                    ]);
                }
            }
        });

        BackfillExpenseFileShortcutsJob::dispatch()->delay(now()->addSeconds(5));

        // Redirect to Show page
        return redirect()->route('expenses.show', $expense)
            ->with('success', 'Expense updated successfully.');
    }

    /**
     * Remove the specified expense.
     */
    public function destroy(Expense $expense)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canDelete(), 403, 'You do not have permission to delete records.');

        $expense->delete();

        return redirect()->route('expenses.index')
            ->with('success', 'Expense deleted successfully.');
    }

    /**
     * Add a detail to an expense.
     */
    public function addDetail(Request $request, Expense $expense)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canCreate(), 403, 'You do not have permission to create records.');

        $validated = $request->validate([
            'detail_code' => 'required|string|unique:expense_details,detail_code',
            'date' => 'nullable|date',
            'budget_line_id' => 'nullable|exists:budget_lines,id',
            'description' => 'required|string',
            'amount' => 'required|numeric', // Rupees
            'paid_by_person_id' => 'required|exists:contacts,id',
            'vendor_name' => 'nullable|string|max:255',
            'vendor_payment_method' => 'nullable|in:cash,bank_transfer,card,online,other',
            'notes' => 'nullable|string',
        ]);

        $createData = [
            'detail_code' => $validated['detail_code'],
            'expense_id' => $expense->id,
            'date' => $validated['date'] ?? null,
            'budget_line_id' => $validated['budget_line_id'],
            'description' => $validated['description'],
            'amount_cents' => (int) round($validated['amount'] * 100), // Convert to cents
            'paid_by_person_id' => $validated['paid_by_person_id'],
            'vendor_name' => $validated['vendor_name'],
            'vendor_payment_method' => $validated['vendor_payment_method'],
            'notes' => $validated['notes'],
        ];

        ExpenseDetail::create($createData);

        return redirect()->route('expenses.show', $expense)
            ->with('success', 'Expense detail added successfully.');
    }

    /**
     * Update an expense detail.
     */
    public function updateDetail(Request $request, ExpenseDetail $detail)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canEdit(), 403, 'You do not have permission to edit records.');

        $validated = $request->validate([
            'detail_code' => 'required|string|unique:expense_details,detail_code,'.$detail->id,
            'date' => 'nullable|date',
            'budget_line_id' => 'nullable|exists:budget_lines,id',
            'description' => 'required|string',
            'amount' => 'required|numeric', // Rupees
            'paid_by_person_id' => 'required|exists:contacts,id',
            'vendor_name' => 'nullable|string|max:255',
            'vendor_payment_method' => 'nullable|in:cash,bank_transfer,card,online,other',
            'notes' => 'nullable|string',
        ]);

        $updateData = [
            'detail_code' => $validated['detail_code'],
            'date' => $validated['date'] ?? null,
            'budget_line_id' => $validated['budget_line_id'],
            'description' => $validated['description'],
            'amount_cents' => (int) round($validated['amount'] * 100), // Convert to cents
            'paid_by_person_id' => $validated['paid_by_person_id'],
            'vendor_name' => $validated['vendor_name'],
            'vendor_payment_method' => $validated['vendor_payment_method'],
            'notes' => $validated['notes'],
        ];

        $detail->update($updateData);

        return redirect()->back()
            ->with('success', 'Expense detail updated successfully.');
    }
}

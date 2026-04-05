<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BudgetLine;
use App\Models\CashAdvance;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\ExpenseDetail;
use App\Models\InternalReimbursement;
use App\Models\Payment;
use App\Models\PaymentLine;
use App\Models\Setting;
use App\Models\SponsorInflow;
use App\Models\User;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Facades\Log;

class SheetsService
{
    protected ?Client $client = null;

    protected ?Sheets $sheetsService = null;

    protected ?array $sheetTitles = null;

    protected ?array $sheetIdMap = null;

    protected ?array $sheetBandingMap = null;

    protected ?array $themePalette = null;

    public function __construct(
        protected DriveService $driveService
    ) {}

    /**
     * Get Sheets service instance.
     */
    public function getSheetsService(): Sheets
    {
        if ($this->sheetsService) {
            return $this->sheetsService;
        }

        $client = $this->driveService->getClient();
        // Scope is already set in DriveService

        $this->sheetsService = new Sheets($client);

        return $this->sheetsService;
    }

    /**
     * Get spreadsheet ID from settings.
     */
    public function getSpreadsheetId(): ?string
    {
        return Setting::getValue('sheets_export_spreadsheet_id');
    }

    /**
     * Check if sheets export is configured.
     */
    public function isConfigured(): bool
    {
        return ! empty($this->getSpreadsheetId()) && $this->driveService->isConnected();
    }

    /**
     * Export all data to Google Sheets.
     */
    public function exportAll(): void
    {
        $spreadsheetId = $this->getSpreadsheetId();

        if (! $spreadsheetId) {
            throw new \Exception('Spreadsheet ID not configured.');
        }

        // Refresh sheet metadata for each export run.
        $this->sheetTitles = null;
        $this->sheetIdMap = null;
        $this->sheetBandingMap = null;

        $sheets = $this->getSheetsService();

        $exports = [
            'Expense Details' => 'exportExpenseDetailsSheet',
            'Payment Lines' => 'exportPaymentLinesSheet',
            'Budget Lines' => 'exportBudgetLinesSheet',
            'Contacts' => 'exportContactsSheet',
            'Contact Balances' => 'exportContactBalancesSheet',
            'Sponsor Inflows' => 'exportSponsorInflowsSheet',
            'Bills & Expenses' => 'exportExpensesSheet',
            'Expense Settlements' => 'exportExpenseSettlementsSheet',
            'Fund Withdrawals' => 'exportFundWithdrawalsSheet',
            'Internal Transfers' => 'exportInternalTransfersSheet',
            'Users' => 'exportUsersSheet',
            'Activity Logs' => 'exportActivityLogsSheet',
        ];

        foreach ($exports as $label => $method) {
            try {
                $this->{$method}($sheets, $spreadsheetId);
            } catch (\Exception $e) {
                Log::error("Sheets Export - {$label} failed: ".$e->getMessage());
            }
        }
    }

    /**
     * Export Expense Details sheet (raw line items + formulas).
     */
    protected function exportExpenseDetailsSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $details = ExpenseDetail::with(['expense', 'budgetLine', 'paidBy'])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->get();

        $headers = [
            'Detail Code',
            'Expense Code',
            'Date',
            'Description',
            'Budget Line Code',
            'Paid By Code',
            'Paid By Name',
            'Amount',
            'Receipt Link',
            'Fund Reimbursed',
            'Internal Reimbursed',
            'Total Reimbursed',
            'Outstanding',
            'Vendor Name',
            'Vendor Payment Method',
            'Notes',
        ];

        $rows = [$headers];

        foreach ($details as $index => $detail) {
            $rowNumber = $index + 2;
            $fundReimbursedFormula = sprintf(
                '=IF($A%d="","",SUMIFS(\'Payment Lines\'!G:G,\'Payment Lines\'!C:C,$A%d))',
                $rowNumber,
                $rowNumber
            );
            $totalReimbursedFormula = sprintf('=IF($A%d="","",$J%d+$K%d)', $rowNumber, $rowNumber, $rowNumber);
            $outstandingFormula = sprintf('=IF($A%d="","",$H%d-$L%d)', $rowNumber, $rowNumber, $rowNumber);

            $rows[] = [
                $this->safeText($detail->detail_code),
                $this->safeText($detail->expense?->expense_code),
                $detail->date?->format('Y-m-d') ?? '',
                $this->safeText($detail->description),
                $this->safeText($detail->budgetLine?->code),
                $this->safeText($detail->paidBy?->contact_code),
                $detail->paidBy?->name ?? 'Unknown',
                $this->formatMoney($detail->amount_cents),
                $this->driveUrl($detail->receipt_drive_file_id),
                $fundReimbursedFormula,
                $this->formatMoney($detail->total_reimbursed_cents ?? 0),
                $totalReimbursedFormula,
                $outstandingFormula,
                $this->safeText($detail->vendor_name),
                $this->safeText($detail->vendor_payment_method),
                $this->safeText($detail->notes),
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Expense Details', $rows);
    }

    /**
     * Export Payment Lines sheet (raw allocations).
     */
    protected function exportPaymentLinesSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $lines = PaymentLine::with(['payment.paidFrom', 'expenseDetail.expense', 'expenseDetail.paidBy'])
            ->orderByDesc('id')
            ->get();

        $headers = [
            'Payment Ref',
            'Payment Date',
            'Detail Code',
            'Expense Code',
            'Paid By Code',
            'Paid By Name',
            'Amount',
            'Payment Method',
            'Paid From Code',
            'Paid From Name',
        ];

        $rows = [$headers];

        foreach ($lines as $line) {
            $rows[] = [
                $this->safeText($line->payment?->payment_ref),
                $line->payment?->date?->format('Y-m-d') ?? '',
                $this->safeText($line->expenseDetail?->detail_code),
                $this->safeText($line->expenseDetail?->expense?->expense_code),
                $this->safeText($line->expenseDetail?->paidBy?->contact_code),
                $line->expenseDetail?->paidBy?->name ?? 'Unknown',
                $this->formatMoney($line->amount_cents),
                $line->payment?->method ?? '',
                $this->safeText($line->payment?->paidFrom?->contact_code),
                $line->payment?->paidFrom?->name ?? 'Official Fund',
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Payment Lines', $rows);
    }

    /**
     * Export Budget Lines sheet.
     */
    protected function exportBudgetLinesSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $lines = BudgetLine::with('phase')->orderBy('code')->get();

        $headers = [
            'Code',
            'Phase',
            'Category',
            'Name',
            'Allocated',
            'Spent',
            'Balance',
            'Status',
            'Notes',
        ];

        $rows = [$headers];
        foreach ($lines as $index => $line) {
            $rowNumber = $index + 2;
            $spentFormula = sprintf(
                '=IF($A%d="","",SUMIFS(\'Expense Details\'!H:H,\'Expense Details\'!E:E,$A%d))',
                $rowNumber,
                $rowNumber
            );
            $balanceFormula = sprintf('=IF($A%d="","",$E%d-$F%d)', $rowNumber, $rowNumber, $rowNumber);

            $rows[] = [
                $this->safeText($line->code),
                $this->safeText($line->phase?->name ?? 'Unassigned'),
                $this->safeText($line->category),
                $this->safeText($line->name),
                $this->formatMoney($line->allocated_cents),
                $spentFormula,
                $balanceFormula,
                $line->status,
                $this->safeText($line->notes),
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Budget Lines', $rows);
    }

    /**
     * Export Contacts sheet.
     */
    protected function exportContactsSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $contacts = Contact::orderBy('name')->get();

        $headers = ['Contact Code', 'Name', 'Type', 'Email'];
        $rows = [$headers];

        foreach ($contacts as $contact) {
            $rows[] = [
                $this->safeText($contact->contact_code),
                $this->safeText($contact->name),
                $contact->type,
                $this->safeText($contact->email),

            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Contacts', $rows);
    }

    /**
     * Export Contact Balances sheet.
     */
    protected function exportContactBalancesSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $contacts = Contact::orderBy('name')->get();

        $headers = ['Contact Code', 'Name', 'Type', 'Total Claims', 'Total Received', 'Net Balance'];
        $rows = [$headers];

        foreach ($contacts as $index => $contact) {
            $rowNumber = $index + 2;
            $claimsFormula = sprintf(
                '=IF($A%d="","",SUMIFS(\'Expense Details\'!H:H,\'Expense Details\'!F:F,$A%d)+SUMIFS(\'Internal Transfers\'!G:G,\'Internal Transfers\'!C:C,$A%d))',
                $rowNumber,
                $rowNumber,
                $rowNumber
            );
            $receivedFormula = sprintf(
                '=IF($A%d="","",SUMIFS(\'Fund Withdrawals\'!F:F,\'Fund Withdrawals\'!C:C,$A%d)+SUMIFS(\'Internal Transfers\'!G:G,\'Internal Transfers\'!E:E,$A%d)+SUMIFS(\'Payment Lines\'!G:G,\'Payment Lines\'!E:E,$A%d))',
                $rowNumber,
                $rowNumber,
                $rowNumber,
                $rowNumber
            );
            $netFormula = sprintf('=IF($A%d="","",$D%d-$E%d)', $rowNumber, $rowNumber, $rowNumber);

            $rows[] = [
                $this->safeText($contact->contact_code),
                $this->safeText($contact->name),
                $contact->type,
                $claimsFormula,
                $receivedFormula,
                $netFormula,
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Contact Balances', $rows);
    }

    /**
     * Export Sponsor Inflows sheet.
     */
    protected function exportSponsorInflowsSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $inflows = SponsorInflow::with('files')
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->get();

        $headers = ['Inflow Code', 'Date', 'Reference', 'Amount', 'Notes', 'Proof Links'];
        $rows = [$headers];

        foreach ($inflows as $inflow) {
            $proofLinks = $this->joinDriveUrls($inflow->files->pluck('drive_file_id')->all());

            $rows[] = [
                $this->safeText($inflow->inflow_code),
                $inflow->date?->format('Y-m-d') ?? '',
                $this->safeText($inflow->reference),
                $this->formatMoney($inflow->amount_cents),
                $this->safeText($inflow->notes),
                $proofLinks,
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Sponsor Inflows', $rows);
    }

    /**
     * Export Bills & Expenses sheet.
     */
    protected function exportExpensesSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $expenses = Expense::with(['details.budgetLine', 'attachments'])
            ->orderBy('expense_code')
            ->get();

        $headers = [
            'Expense Code',
            'Title',
            'Category',
            'Description',
            'Budget Line',
            'Paid By',
            'Date',
            'Spent',
            'Reimbursed',
            'Outstanding',
            'Status',
            'Attachments',
        ];

        $rows = [$headers];

        foreach ($expenses as $index => $expense) {
            $rowNumber = $index + 2;

            $budgetLineFormula = sprintf(
                '=IF($A%d="","",IFERROR(IF(ROWS(UNIQUE(FILTER(\'Expense Details\'!E:E,\'Expense Details\'!B:B=$A%d)))>1,"SPLIT",INDEX(UNIQUE(FILTER(\'Expense Details\'!E:E,\'Expense Details\'!B:B=$A%d)),1)),""))',
                $rowNumber,
                $rowNumber,
                $rowNumber
            );

            $paidByFormula = sprintf(
                '=IF($A%d="","",IFERROR(IF(ROWS(UNIQUE(FILTER(\'Expense Details\'!G:G,\'Expense Details\'!B:B=$A%d)))>1,"Multiple People",INDEX(UNIQUE(FILTER(\'Expense Details\'!G:G,\'Expense Details\'!B:B=$A%d)),1)),"-"))',
                $rowNumber,
                $rowNumber,
                $rowNumber
            );

            $dateFormula = sprintf(
                '=IFERROR(MIN(FILTER(\'Expense Details\'!C:C,\'Expense Details\'!B:B=$A%d)),"")',
                $rowNumber
            );

            $spentFormula = sprintf(
                '=IF($A%d="","",SUMIFS(\'Expense Details\'!H:H,\'Expense Details\'!B:B,$A%d))',
                $rowNumber,
                $rowNumber
            );

            $reimbursedFormula = sprintf(
                '=IF($A%d="","",SUMIFS(\'Payment Lines\'!G:G,\'Payment Lines\'!D:D,$A%d))',
                $rowNumber,
                $rowNumber
            );

            $outstandingFormula = sprintf('=IF($A%d="","",$H%d-$I%d)', $rowNumber, $rowNumber, $rowNumber);

            $attachmentIds = $expense->attachments->pluck('file_id')->all();
            if (empty($attachmentIds)) {
                $legacyFileId = $expense->details->first()?->receipt_drive_file_id;
                if ($legacyFileId) {
                    $attachmentIds[] = $legacyFileId;
                }
            }

            $categories = $expense->details
                ->pluck('budgetLine.category')
                ->filter()
                ->unique()
                ->values()
                ->all();

            $hasUnallocated = $expense->details->contains(fn ($detail) => ! $detail->budgetLine);
            if ($hasUnallocated) {
                $categories[] = 'Unallocated';
                $categories = collect($categories)->unique()->values()->all();
            }

            if (empty($categories)) {
                $categories = [$expense->category ?: 'Unallocated'];
            }

            $categoryDisplay = implode(', ', $categories);

            $rows[] = [
                $this->safeText($expense->expense_code),
                $this->safeText($expense->title),
                $this->safeText($categoryDisplay),
                $this->safeText($expense->description),
                $budgetLineFormula,
                $paidByFormula,
                $dateFormula,
                $spentFormula,
                $reimbursedFormula,
                $outstandingFormula,
                $expense->status,
                $this->joinDriveUrls($attachmentIds),
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Bills & Expenses', $rows);
    }

    /**
     * Export Expense Settlements sheet.
     */
    protected function exportExpenseSettlementsSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $payments = Payment::with(['paidFrom', 'files'])
            ->orderBy('date', 'desc')
            ->get();

        $headers = [
            'Payment Ref',
            'Date',
            'Paid From',
            'Paid To',
            'Method',
            'Amount',
            'Lines Count',
            'Proof Links',
            'Notes',
        ];

        $rows = [$headers];

        $methodLabels = [
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'cheque' => 'Cheque',
            'online' => 'Online',
        ];

        foreach ($payments as $index => $payment) {
            $rowNumber = $index + 2;
            $paidToFormula = sprintf(
                '=IF($A%d="","",IFERROR(TEXTJOIN(", ",TRUE,UNIQUE(FILTER(\'Payment Lines\'!F:F,\'Payment Lines\'!A:A=$A%d))),""))',
                $rowNumber,
                $rowNumber
            );
            $amountFormula = sprintf(
                '=IF($A%d="","",SUMIFS(\'Payment Lines\'!G:G,\'Payment Lines\'!A:A,$A%d))',
                $rowNumber,
                $rowNumber
            );
            $linesCountFormula = sprintf('=IF($A%d="","",COUNTIFS(\'Payment Lines\'!A:A,$A%d))', $rowNumber, $rowNumber);

            $proofIds = $payment->files->pluck('file_id')->all();
            if (empty($proofIds) && $payment->proof_drive_file_id) {
                $proofIds[] = $payment->proof_drive_file_id;
            }

            $rows[] = [
                $this->safeText($payment->payment_ref),
                $payment->date?->format('Y-m-d') ?? '',
                $payment->paidFrom?->name ?? 'Official Fund',
                $paidToFormula,
                $methodLabels[$payment->method] ?? $payment->method,
                $amountFormula,
                $linesCountFormula,
                $this->joinDriveUrls($proofIds),
                $this->safeText($payment->notes),
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Expense Settlements', $rows);
    }

    /**
     * Export Fund Withdrawals sheet.
     */
    protected function exportFundWithdrawalsSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $advances = CashAdvance::with(['person', 'files'])
            ->orderBy('date', 'desc')
            ->get();

        $headers = ['Advance Ref', 'Date', 'Person Code', 'Person', 'Method', 'Amount', 'Proof Links', 'Notes'];
        $rows = [$headers];

        $methodLabels = [
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'cheque' => 'Cheque',
            'online' => 'Online',
        ];

        foreach ($advances as $advance) {
            $proofIds = $advance->files->pluck('file_id')->all();
            if (empty($proofIds) && $advance->proof_drive_file_id) {
                $proofIds[] = $advance->proof_drive_file_id;
            }

            $rows[] = [
                $this->safeText($advance->advance_ref),
                $advance->date?->format('Y-m-d') ?? '',
                $this->safeText($advance->person?->contact_code),
                $advance->person?->name ?? 'Unknown',
                $methodLabels[$advance->method] ?? $advance->method,
                $this->formatMoney($advance->amount_cents),
                $this->joinDriveUrls($proofIds),
                $this->safeText($advance->notes),
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Fund Withdrawals', $rows);
    }

    /**
     * Export Internal Transfers sheet.
     */
    protected function exportInternalTransfersSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $reimbursements = InternalReimbursement::with(['fromPerson', 'toPerson', 'expenseDetail.expense', 'files'])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->get();

        $headers = [
            'Reimbursement Code',
            'Date',
            'From Person Code',
            'From',
            'To Person Code',
            'To',
            'Amount',
            'Detail Code',
            'Expense Code',
            'Detail Description',
            'Notes',
            'Proof Links',
        ];

        $rows = [$headers];

        foreach ($reimbursements as $reimbursement) {
            $rows[] = [
                $this->safeText($reimbursement->reimbursement_code),
                $reimbursement->date?->format('Y-m-d') ?? '',
                $this->safeText($reimbursement->fromPerson?->contact_code),
                $reimbursement->fromPerson?->name ?? 'Unknown',
                $this->safeText($reimbursement->toPerson?->contact_code),
                $reimbursement->toPerson?->name ?? 'Unknown',
                $this->formatMoney($reimbursement->amount_cents),
                $reimbursement->expenseDetail?->detail_code ?? '',
                $reimbursement->expenseDetail?->expense?->expense_code ?? '',
                $this->safeText($reimbursement->expenseDetail?->description),
                $this->safeText($reimbursement->notes),
                $this->joinDriveUrls($reimbursement->files->pluck('drive_file_id')->all()),
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Internal Transfers', $rows);
    }

    /**
     * Export Users sheet.
     */
    protected function exportUsersSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $users = User::select('id', 'name', 'email', 'role', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        $headers = ['Name', 'Email', 'Role', 'Role Label', 'Joined Date'];
        $rows = [$headers];

        foreach ($users as $index => $user) {
            $rowNumber = $index + 2;
            $roleLabelFormula = sprintf(
                '=IF($C%d="","",SWITCH($C%d,"super_admin","Super Admin","finance_lead","Finance Committee Lead","lic","Lecturer in Charge","chair","Chair","vice_chair","Vice Chair","finance_member","Finance Committee Member","committee_lead","Committee Lead","committee_member","Committee Member","vendor","Vendor / External",$C%d))',
                $rowNumber,
                $rowNumber,
                $rowNumber
            );

            $rows[] = [
                $this->safeText($user->name),
                $this->safeText($user->email),
                $user->role,
                $roleLabelFormula,
                $user->created_at->format('Y-m-d'),
                $user->created_at->format('Y-m-d'),
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Users', $rows);
    }

    /**
     * Export Activity Logs sheet (includes deletions).
     */
    protected function exportActivityLogsSheet(Sheets $sheets, string $spreadsheetId): void
    {
        $limit = (int) config('services.sheets.activity_log_limit', 5000);

        $logs = ActivityLog::with('causer')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        $headers = [
            'Timestamp',
            'Action',
            'Model',
            'Subject ID',
            'User',
            'User ID',
            'Old Values',
            'New Values',
        ];

        $rows = [$headers];

        foreach ($logs as $log) {
            $rows[] = [
                $log->created_at?->format('Y-m-d H:i:s') ?? '',
                $this->safeText($log->description),
                $this->safeText(class_basename($log->subject_type ?? '')),
                $log->subject_id ?? '',
                $this->safeText($log->causer?->name ?? ''),
                $log->causer_id ?? '',
                $this->safeJson($log->properties['old'] ?? []),
                $this->safeJson($log->properties['new'] ?? []),
            ];
        }

        $this->updateSheet($sheets, $spreadsheetId, 'Activity Logs', $rows);
    }

    /**
     * Update a sheet with data (clear and write).
     */
    protected function updateSheet(Sheets $sheets, string $spreadsheetId, string $sheetName, array $rows): void
    {
        if (empty($rows)) {
            return;
        }

        $maxColumns = 0;
        foreach ($rows as $row) {
            $maxColumns = max($maxColumns, count($row));
        }

        if ($maxColumns === 0) {
            return;
        }

        $rows = array_map(fn ($row) => array_pad($row, $maxColumns, ''), $rows);

        $this->ensureSheetExists($sheets, $spreadsheetId, $sheetName);

        $range = $this->sheetRange($sheetName, 'A1');

        // Clear existing data only in the exported range
        try {
            $sheets->spreadsheets_values->clear(
                $spreadsheetId,
                $this->sheetRange($sheetName, 'A:ZZ'),
                new \Google\Service\Sheets\ClearValuesRequest
            );
        } catch (\Exception $e) {
            // Log this so we know if it was a real permission error or just "tab missing"
            Log::warning("Sheets clear failed ({$sheetName}): ".$e->getMessage());
        }

        // Write new data
        $body = new ValueRange(['values' => $rows]);

        $sheets->spreadsheets_values->update(
            $spreadsheetId,
            $range,
            $body,
            ['valueInputOption' => 'USER_ENTERED']
        );

        $this->formatSheet($sheets, $spreadsheetId, $sheetName, count($rows), $maxColumns);
    }

    /**
     * Apply basic formatting to a sheet (header, widths, formats).
     */
    protected function formatSheet(Sheets $sheets, string $spreadsheetId, string $sheetName, int $rowCount, int $columnCount): void
    {
        if ($rowCount <= 0 || $columnCount <= 0) {
            return;
        }

        $sheetId = $this->getSheetId($sheets, $spreadsheetId, $sheetName);
        if ($sheetId === null) {
            return;
        }

        $formats = $this->sheetFormatConfig();
        $config = $formats[$sheetName] ?? [
            'date_columns' => [],
            'money_columns' => [],
            'wrap_columns' => [],
            'center_columns' => [],
            'theme' => 'primary',
            'widths' => [],
        ];

        $palette = $this->getThemePalette();
        $themeKey = $config['theme'] ?? 'primary';
        $baseColor = $palette[$themeKey] ?? ($palette['primary'] ?? [0.2, 0.6, 0.9]);
        // Force a light theme for sheets: pastel header + very light bands.
        $headerColor = $this->mixColor($baseColor, [1, 1, 1], 0.75);
        $headerTextColor = ['red' => 0.05, 'green' => 0.06, 'blue' => 0.08];
        $band1 = $this->mixColor($baseColor, [1, 1, 1], 0.96);
        $band2 = $this->mixColor($baseColor, [1, 1, 1], 0.9);

        $requests = [];

        // Remove any previous banding to keep the look consistent.
        foreach ($this->getSheetBandingIds($sheets, $spreadsheetId, $sheetName) as $bandingId) {
            $requests[] = [
                'deleteBanding' => [
                    'bandedRangeId' => $bandingId,
                ],
            ];
        }

        // Freeze header row
        $requests[] = [
            'updateSheetProperties' => [
                'properties' => [
                    'sheetId' => $sheetId,
                    'gridProperties' => [
                        'frozenRowCount' => 1,
                    ],
                ],
                'fields' => 'gridProperties.frozenRowCount',
            ],
        ];

        // Header styling (light theme, black text)
        $requests[] = [
            'repeatCell' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 0,
                    'endRowIndex' => 1,
                    'startColumnIndex' => 0,
                    'endColumnIndex' => $columnCount,
                ],
                'cell' => [
                    'userEnteredFormat' => [
                        'textFormat' => [
                            'bold' => true,
                            'fontFamily' => 'Roboto',
                            'fontSize' => 10,
                            'foregroundColor' => $headerTextColor,
                        ],
                        'backgroundColor' => $this->rgbToGoogleColor($headerColor),
                        'horizontalAlignment' => 'LEFT',
                        'verticalAlignment' => 'MIDDLE',
                    ],
                ],
                'fields' => 'userEnteredFormat(textFormat,backgroundColor,horizontalAlignment,verticalAlignment)',
            ],
        ];

        // Body styling (light theme, black text, Roboto)
        if ($rowCount > 1) {
            $requests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 1,
                        'endRowIndex' => $rowCount,
                        'startColumnIndex' => 0,
                        'endColumnIndex' => $columnCount,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'textFormat' => [
                                'fontFamily' => 'Roboto',
                                'fontSize' => 10,
                                'foregroundColor' => ['red' => 0.06, 'green' => 0.07, 'blue' => 0.09],
                            ],
                        ],
                    ],
                    'fields' => 'userEnteredFormat.textFormat',
                ],
            ];
        }

        // Alternating row colors (banded range)
        $requests[] = [
            'addBanding' => [
                'bandedRange' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 0,
                        'endRowIndex' => $rowCount,
                        'startColumnIndex' => 0,
                        'endColumnIndex' => $columnCount,
                    ],
                    'rowProperties' => [
                        'headerColor' => $this->rgbToGoogleColor($headerColor),
                        'firstBandColor' => $this->rgbToGoogleColor($band1),
                        'secondBandColor' => $this->rgbToGoogleColor($band2),
                    ],
                ],
            ],
        ];

        // Add basic filter on header row
        $requests[] = [
            'setBasicFilter' => [
                'filter' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 0,
                        'endRowIndex' => $rowCount,
                        'startColumnIndex' => 0,
                        'endColumnIndex' => $columnCount,
                    ],
                ],
            ],
        ];

        // Header row height
        $requests[] = [
            'updateDimensionProperties' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'dimension' => 'ROWS',
                    'startIndex' => 0,
                    'endIndex' => 1,
                ],
                'properties' => ['pixelSize' => 34],
                'fields' => 'pixelSize',
            ],
        ];

        // Body row height
        if ($rowCount > 1) {
            $requests[] = [
                'updateDimensionProperties' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'dimension' => 'ROWS',
                        'startIndex' => 1,
                        'endIndex' => $rowCount,
                    ],
                    'properties' => ['pixelSize' => 24],
                    'fields' => 'pixelSize',
                ],
            ];
        }

        // Auto-fit all columns to content
        $requests[] = [
            'autoResizeDimensions' => [
                'dimensions' => [
                    'sheetId' => $sheetId,
                    'dimension' => 'COLUMNS',
                    'startIndex' => 0,
                    'endIndex' => $columnCount,
                ],
            ],
        ];

        // Column width overrides
        foreach ($config['widths'] as $columnIndex => $pixelSize) {
            $requests[] = [
                'updateDimensionProperties' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'dimension' => 'COLUMNS',
                        'startIndex' => $columnIndex,
                        'endIndex' => $columnIndex + 1,
                    ],
                    'properties' => ['pixelSize' => $pixelSize],
                    'fields' => 'pixelSize',
                ],
            ];
        }

        // Wrap columns
        foreach ($config['wrap_columns'] as $columnIndex) {
            $requests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 1,
                        'endRowIndex' => $rowCount,
                        'startColumnIndex' => $columnIndex,
                        'endColumnIndex' => $columnIndex + 1,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'wrapStrategy' => 'WRAP',
                            'verticalAlignment' => 'TOP',
                        ],
                    ],
                    'fields' => 'userEnteredFormat.wrapStrategy,userEnteredFormat.verticalAlignment',
                ],
            ];
        }

        // Date columns
        foreach ($config['date_columns'] as $columnIndex) {
            $requests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 1,
                        'endRowIndex' => $rowCount,
                        'startColumnIndex' => $columnIndex,
                        'endColumnIndex' => $columnIndex + 1,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => [
                                'type' => 'DATE',
                                'pattern' => 'yyyy-mm-dd',
                            ],
                            'horizontalAlignment' => 'CENTER',
                        ],
                    ],
                    'fields' => 'userEnteredFormat.numberFormat,userEnteredFormat.horizontalAlignment',
                ],
            ];
        }

        // Money columns
        foreach ($config['money_columns'] as $columnIndex) {
            $requests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 1,
                        'endRowIndex' => $rowCount,
                        'startColumnIndex' => $columnIndex,
                        'endColumnIndex' => $columnIndex + 1,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => [
                                'type' => 'NUMBER',
                                'pattern' => '#,##0.00',
                            ],
                            'horizontalAlignment' => 'RIGHT',
                        ],
                    ],
                    'fields' => 'userEnteredFormat.numberFormat,userEnteredFormat.horizontalAlignment',
                ],
            ];
        }

        // Center-aligned columns (codes, statuses)
        foreach ($config['center_columns'] as $columnIndex) {
            $requests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 1,
                        'endRowIndex' => $rowCount,
                        'startColumnIndex' => $columnIndex,
                        'endColumnIndex' => $columnIndex + 1,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'horizontalAlignment' => 'CENTER',
                        ],
                    ],
                    'fields' => 'userEnteredFormat.horizontalAlignment',
                ],
            ];
        }

        // Subtle grid borders around the data range
        $requests[] = [
            'updateBorders' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 0,
                    'endRowIndex' => $rowCount,
                    'startColumnIndex' => 0,
                    'endColumnIndex' => $columnCount,
                ],
                'innerHorizontal' => [
                    'style' => 'SOLID',
                    'width' => 1,
                    'color' => ['red' => 0.86, 'green' => 0.88, 'blue' => 0.92],
                ],
                'innerVertical' => [
                    'style' => 'SOLID',
                    'width' => 1,
                    'color' => ['red' => 0.86, 'green' => 0.88, 'blue' => 0.92],
                ],
            ],
        ];

        if (empty($requests)) {
            return;
        }

        $requestBody = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest([
            'requests' => $requests,
        ]);

        $sheets->spreadsheets->batchUpdate($spreadsheetId, $requestBody);
    }

    /**
     * Formatting config for each sheet (0-based column indexes).
     */
    protected function sheetFormatConfig(): array
    {
        return [
            'Expense Details' => [
                'date_columns' => [2],
                'money_columns' => [7, 9, 10, 11, 12],
                'wrap_columns' => [3, 8, 15],
                'center_columns' => [0, 1, 4, 5],
                'theme' => 'primary',
                'widths' => [
                    3 => 280,
                    8 => 320,
                    15 => 300,
                ],
            ],
            'Payment Lines' => [
                'date_columns' => [1],
                'money_columns' => [6],
                'wrap_columns' => [],
                'center_columns' => [0, 1, 2, 3, 4, 7, 8],
                'theme' => 'secondary',
                'widths' => [],
            ],
            'Budget Lines' => [
                'date_columns' => [],
                'money_columns' => [4, 5, 6],
                'wrap_columns' => [8],
                'center_columns' => [0, 7],
                'theme' => 'accent',
                'widths' => [
                    1 => 150,
                    8 => 300,
                ],
            ],
            'Contacts' => [
                'date_columns' => [],
                'money_columns' => [],
                'wrap_columns' => [],
                'center_columns' => [0, 2],
                'theme' => 'info',
                'widths' => [],
            ],
            'Contact Balances' => [
                'date_columns' => [],
                'money_columns' => [3, 4, 5],
                'wrap_columns' => [],
                'center_columns' => [0, 2],
                'theme' => 'success',
                'widths' => [],
            ],
            'Sponsor Inflows' => [
                'date_columns' => [1],
                'money_columns' => [3],
                'wrap_columns' => [4, 5],
                'center_columns' => [0, 1],
                'theme' => 'warning',
                'widths' => [
                    4 => 260,
                    5 => 360,
                ],
            ],
            'Bills & Expenses' => [
                'date_columns' => [6],
                'money_columns' => [7, 8, 9],
                'wrap_columns' => [3, 11],
                'center_columns' => [0, 6, 10],
                'theme' => 'error',
                'widths' => [
                    3 => 260,
                    11 => 360,
                ],
            ],
            'Expense Settlements' => [
                'date_columns' => [1],
                'money_columns' => [5],
                'wrap_columns' => [7, 8],
                'center_columns' => [0, 1, 4, 6],
                'theme' => 'neutral',
                'widths' => [
                    7 => 360,
                    8 => 260,
                ],
            ],
            'Fund Withdrawals' => [
                'date_columns' => [1],
                'money_columns' => [5],
                'wrap_columns' => [6, 7],
                'center_columns' => [0, 1, 2, 4],
                'theme' => 'info',
                'widths' => [
                    6 => 360,
                    7 => 260,
                ],
            ],
            'Internal Transfers' => [
                'date_columns' => [1],
                'money_columns' => [6],
                'wrap_columns' => [9, 10, 11],
                'center_columns' => [0, 1, 2, 4, 7, 8, 12],
                'theme' => 'accent',
                'widths' => [
                    9 => 260,
                    10 => 240,
                    11 => 360,
                ],
            ],
            'Users' => [
                'date_columns' => [4],
                'money_columns' => [],
                'wrap_columns' => [],
                'center_columns' => [2, 4],
                'theme' => 'secondary',
                'widths' => [],
            ],
        ];
    }

    /**
     * Ensure a sheet tab exists (create if missing).
     */
    protected function ensureSheetExists(Sheets $sheets, string $spreadsheetId, string $sheetName): void
    {
        $titles = $this->getSheetTitles($sheets, $spreadsheetId);

        if (in_array($sheetName, $titles, true)) {
            return;
        }

        $requestBody = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest([
            'requests' => [
                [
                    'addSheet' => [
                        'properties' => [
                            'title' => $sheetName,
                        ],
                    ],
                ],
            ],
        ]);

        $response = $sheets->spreadsheets->batchUpdate($spreadsheetId, $requestBody);

        $sheetId = null;
        $replies = $response->getReplies();
        if (! empty($replies)) {
            $addSheet = $replies[0]->getAddSheet();
            if ($addSheet) {
                $sheetId = $addSheet->getProperties()?->getSheetId();
            }
        }

        $this->sheetTitles[] = $sheetName;
        if ($sheetId !== null) {
            $this->sheetIdMap[$sheetName] = $sheetId;
        }
        if ($this->sheetBandingMap !== null) {
            $this->sheetBandingMap[$sheetName] = [];
        }
    }

    /**
     * Fetch and cache sheet titles for the spreadsheet.
     */
    protected function getSheetTitles(Sheets $sheets, string $spreadsheetId): array
    {
        if ($this->sheetTitles !== null) {
            return $this->sheetTitles;
        }

        $spreadsheet = $sheets->spreadsheets->get($spreadsheetId);
        $titles = [];
        $ids = [];
        $banding = [];
        foreach ($spreadsheet->getSheets() as $sheet) {
            $title = $sheet->getProperties()->getTitle();
            $titles[] = $title;
            $ids[$title] = $sheet->getProperties()->getSheetId();
            $bandingIds = [];
            $bandedRanges = $sheet->getBandedRanges();
            if ($bandedRanges) {
                foreach ($bandedRanges as $bandedRange) {
                    $bandingId = $bandedRange->getBandedRangeId();
                    if ($bandingId !== null) {
                        $bandingIds[] = $bandingId;
                    }
                }
            }
            $banding[$title] = $bandingIds;
        }

        $this->sheetTitles = $titles;
        $this->sheetIdMap = $ids;
        $this->sheetBandingMap = $banding;

        return $titles;
    }

    /**
     * Get sheet ID by title (cached).
     */
    protected function getSheetId(Sheets $sheets, string $spreadsheetId, string $sheetName): ?int
    {
        $this->getSheetTitles($sheets, $spreadsheetId);
        if ($this->sheetIdMap && array_key_exists($sheetName, $this->sheetIdMap)) {
            return $this->sheetIdMap[$sheetName];
        }

        return null;
    }

    /**
     * Get banded range IDs for a sheet (cached).
     */
    protected function getSheetBandingIds(Sheets $sheets, string $spreadsheetId, string $sheetName): array
    {
        $this->getSheetTitles($sheets, $spreadsheetId);
        if ($this->sheetBandingMap && array_key_exists($sheetName, $this->sheetBandingMap)) {
            return $this->sheetBandingMap[$sheetName];
        }

        return [];
    }

    /**
     * Load theme palette from resources/css/app.css (oklch -> sRGB).
     */
    protected function getThemePalette(): array
    {
        if ($this->themePalette !== null) {
            return $this->themePalette;
        }

        $cssPath = resource_path('css/app.css');
        $css = @file_get_contents($cssPath);
        if ($css === false) {
            $this->themePalette = [];

            return $this->themePalette;
        }

        $palette = [];
        if (preg_match_all('/--color-([a-z-]+):\s*oklch\(([^)]+)\);/i', $css, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $name = strtolower(trim($match[1]));
                $oklch = $this->parseOklch($match[2]);
                if ($oklch) {
                    [$l, $c, $h] = $oklch;
                    $palette[$name] = $this->oklchToSrgb($l, $c, $h);
                }
            }
        }

        $this->themePalette = $palette;

        return $this->themePalette;
    }

    /**
     * Parse "L% C H" from oklch(...).
     */
    protected function parseOklch(string $raw): ?array
    {
        $clean = trim($raw);
        $parts = preg_split('/\s+/', $clean);
        if (! $parts || count($parts) < 3) {
            return null;
        }

        $l = rtrim($parts[0], '%');
        $c = $parts[1];
        $h = $parts[2];

        if (! is_numeric($l) || ! is_numeric($c) || ! is_numeric($h)) {
            return null;
        }

        return [floatval($l) / 100.0, floatval($c), floatval($h)];
    }

    /**
     * Convert OKLCH to sRGB (0..1).
     */
    protected function oklchToSrgb(float $l, float $c, float $h): array
    {
        $hr = deg2rad($h);
        $a = $c * cos($hr);
        $b = $c * sin($hr);

        $l_ = $l + 0.3963377774 * $a + 0.2158037573 * $b;
        $m_ = $l - 0.1055613458 * $a - 0.0638541728 * $b;
        $s_ = $l - 0.0894841775 * $a - 1.2914855480 * $b;

        $l3 = $l_ * $l_ * $l_;
        $m3 = $m_ * $m_ * $m_;
        $s3 = $s_ * $s_ * $s_;

        $r = 4.0767416621 * $l3 - 3.3077115913 * $m3 + 0.2309699292 * $s3;
        $g = -1.2684380046 * $l3 + 2.6097574011 * $m3 - 0.3413193965 * $s3;
        $b = -0.0041960863 * $l3 - 0.7034186147 * $m3 + 1.7076147010 * $s3;

        return [
            $this->linearToSrgb($r),
            $this->linearToSrgb($g),
            $this->linearToSrgb($b),
        ];
    }

    protected function linearToSrgb(float $value): float
    {
        $value = max(0.0, min(1.0, $value));
        if ($value <= 0.0031308) {
            return 12.92 * $value;
        }

        return 1.055 * pow($value, 1 / 2.4) - 0.055;
    }

    protected function rgbToGoogleColor(array $rgb): array
    {
        return [
            'red' => $this->clamp01($rgb[0] ?? 0.0),
            'green' => $this->clamp01($rgb[1] ?? 0.0),
            'blue' => $this->clamp01($rgb[2] ?? 0.0),
        ];
    }

    protected function mixColor(array $base, array $target, float $ratio): array
    {
        $r = $this->clamp01(($base[0] ?? 0) * (1 - $ratio) + ($target[0] ?? 0) * $ratio);
        $g = $this->clamp01(($base[1] ?? 0) * (1 - $ratio) + ($target[1] ?? 0) * $ratio);
        $b = $this->clamp01(($base[2] ?? 0) * (1 - $ratio) + ($target[2] ?? 0) * $ratio);

        return [$r, $g, $b];
    }

    protected function getReadableTextColor(array $bg): array
    {
        $luminance = 0.2126 * $bg[0] + 0.7152 * $bg[1] + 0.0722 * $bg[2];
        if ($luminance > 0.6) {
            return ['red' => 0.08, 'green' => 0.1, 'blue' => 0.14];
        }

        return ['red' => 0.97, 'green' => 0.98, 'blue' => 0.99];
    }

    protected function clamp01(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }

    /**
     * Format cents to numeric string for Sheets.
     */
    protected function formatMoney(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Escape and quote sheet names for ranges.
     */
    protected function sheetRange(string $sheetName, string $range): string
    {
        $escaped = str_replace("'", "''", $sheetName);

        return "'{$escaped}'!{$range}";
    }

    /**
     * Prevent formula injection for user-supplied strings.
     */
    protected function safeText(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (preg_match('/^[=+\-@]/', $value)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Encode arrays to JSON strings safely for Sheets.
     */
    protected function safeJson(array $value): string
    {
        if (empty($value)) {
            return '';
        }

        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $this->safeText($encoded === false ? '' : $encoded);
    }

    /**
     * Normalize date values to Y-m-d strings.
     */
    protected function normalizeDate($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        // Handle ISO 8601 strings (e.g., 2026-02-09T00:00:00.000000Z)
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return substr($value, 0, 10);
        }

        return $value ? (string) $value : '';
    }

    /**
     * Build a Drive URL from file ID.
     */
    protected function driveUrl(?string $fileId): string
    {
        if (! $fileId) {
            return '';
        }

        return "https://drive.google.com/file/d/{$fileId}/view";
    }

    /**
     * Join multiple Drive URLs into a single cell (newline-separated).
     */
    protected function joinDriveUrls(array $fileIds): string
    {
        $links = [];
        foreach ($fileIds as $fileId) {
            $url = $this->driveUrl($fileId);
            if ($url !== '') {
                $links[] = $url;
            }
        }

        return implode("\n", $links);
    }

    /**
     * Convert a 1-based column index to a sheet column letter.
     */
    protected function columnLetter(int $index): string
    {
        $letter = '';
        $value = $index;

        while ($value > 0) {
            $mod = ($value - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $value = intdiv($value - 1, 26);
        }

        return $letter;
    }
}

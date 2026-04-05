<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseFile;
use App\Models\User;
use App\Services\DriveService;
use Barryvdh\DomPDF\Facade\Pdf;
use iio\libmergepdf\Merger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ClaimExportController extends Controller
{
    public function __construct(
        protected DriveService $driveService
    ) {}

    /**
     * Build a stitched reimbursement claim PDF with a cover page + proof attachments.
     */
    public function export(Request $request): Response|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user && $user->canView(), 403, 'You do not have permission to export claim PDFs.');

        $validated = $request->validate([
            'expense_ids' => ['required', 'array', 'min:1'],
            'expense_ids.*' => ['required', 'integer', 'distinct', 'exists:expenses,id'],
            'transfer_id' => ['nullable', 'string', 'max:255'],
            'account_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:255'],
            'account_details' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! $this->driveService->isConnected()) {
            return response()->json([
                'message' => 'Google Drive is not connected. Connect Drive in Settings first.',
            ], 422);
        }

        $selectedIds = collect($validated['expense_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $expenses = Expense::with([
            'details.paidBy',
            'details.paymentLines',
            'attachments' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
        ])
            ->whereIn('id', $selectedIds)
            ->get()
            ->sortBy(fn (Expense $expense) => $this->resolveExpenseDate($expense)?->getTimestamp() ?? PHP_INT_MAX)
            ->values();

        if ($expenses->isEmpty()) {
            return response()->json([
                'message' => 'No valid expenses were found for PDF export.',
            ], 422);
        }

        $coverRows = $expenses->map(fn (Expense $expense) => $this->toCoverRow($expense))->values();
        $totalClaimCents = (int) $coverRows->sum('claim_cents');
        $proofCount = $expenses->sum(
            fn (Expense $expense) => $this->collectProofFiles($expense)->count()
        );

        $tmpDir = storage_path('app/tmp/claim-export-'.Str::uuid());
        File::ensureDirectoryExists($tmpDir);

        try {
            $mergeEngine = new class extends \setasign\Fpdi\Tcpdf\Fpdi
            {
                public function Header(): void {}

                public function Footer(): void {}
            };
            $mergeEngine->SetPrintHeader(false);
            $mergeEngine->SetPrintFooter(false);
            $mergeEngine->setAutoPageBreak(false, 0);
            $mergeEngine->SetMargins(0, 0, 0, true);

            $merger = new Merger(new Fpdi2Driver($mergeEngine));

            // Determine brand colors based on app name
            $appName = config('app.name', 'Finance Tracker');
            $isSliot = stripos($appName, 'sliot') !== false;
            
            $brandColors = $isSliot 
                ? ['primary' => '#E91E8C', 'secondary' => '#7C3AED', 'width' => 65]
                : ['primary' => '#000000', 'secondary' => '#FDB928', 'width' => 50];
            
            $subtitle = $isSliot 
                ? 'SLIOT Finance Ledger Export'
                : 'IESL RoboGames Finance Ledger Export';

            $coverPdf = Pdf::loadView('pdf.reimbursement-cover', [
                'generated_at' => now(),
                'account_name' => $validated['account_name'] ?? null,
                'account_number' => $validated['account_number'] ?? null,
                'account_details' => $validated['account_details'] ?? null,
                'rows' => $coverRows,
                'total_claim_cents' => $totalClaimCents,
                'proof_count' => $proofCount,
                'brand_colors' => $brandColors,
                'subtitle' => $subtitle,
            ])->setPaper('a4')->output();

            $merger->addRaw($coverPdf);

            foreach ($expenses as $expense) {
                $proofs = $this->collectProofFiles($expense);

                foreach ($proofs as $proof) {
                    try {
                        $chunk = $this->buildAttachmentPdfChunk($proof, $tmpDir);

                        if ($chunk !== null) {
                            $merger->addRaw($chunk);
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Claim export skipped an attachment', [
                            'expense_id' => $expense->id,
                            'expense_code' => $expense->expense_code,
                            'file_id' => $proof['file_id'] ?? null,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            $mergedPdf = $merger->merge();
            $filename = 'reimbursement-claim-'.now()->format('Ymd-His').'.pdf';

            return response($mergedPdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
        } catch (\Throwable $e) {
            Log::error('Claim export failed', [
                'expense_ids' => $selectedIds->all(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Failed to generate the reimbursement claim PDF.',
            ], 500);
        } finally {
            File::deleteDirectory($tmpDir);
        }
    }

    /**
     * Collect proof files for one expense in chronological order.
     */
    protected function collectProofFiles(Expense $expense): Collection
    {
        $proofs = $expense->attachments
            ->filter(fn (ExpenseFile $file) => ! empty($file->file_id))
            ->sortBy(fn (ExpenseFile $file) => sprintf(
                '%020d-%010d',
                $file->created_at?->getTimestamp() ?? 0,
                (int) $file->id
            ))
            ->map(fn (ExpenseFile $file) => [
                'file_id' => $file->file_id,
                'file_name' => $file->file_name ?: 'Proof Attachment',
                'mime_type' => $file->mime_type,
            ])
            ->values();

        if ($proofs->isNotEmpty()) {
            return $proofs;
        }

        // Legacy fallback path (older records that only stored one receipt file id on details)
        $legacyProofs = $expense->details
            ->filter(fn ($detail) => ! empty($detail->receipt_drive_file_id))
            ->sortBy(fn ($detail) => $detail->date?->getTimestamp() ?? PHP_INT_MAX)
            ->pluck('receipt_drive_file_id')
            ->unique()
            ->values()
            ->map(fn ($fileId) => [
                'file_id' => $fileId,
                'file_name' => 'Legacy Receipt',
                'mime_type' => 'application/pdf',
            ]);

        if ($legacyProofs->isNotEmpty()) {
            return $legacyProofs->values();
        }

        return collect();
    }

    /**
     * Build a single cover row from an expense.
     */
    protected function toCoverRow(Expense $expense): array
    {
        $spentCents = (int) $expense->details->sum('amount_cents');
        $paidCents = (int) $expense->details->flatMap(fn ($detail) => $detail->paymentLines)->sum('amount_cents');
        $claimCents = max($spentCents - $paidCents, 0);
        $date = $this->resolveExpenseDate($expense);
        $payerNames = $expense->details
            ->pluck('paidBy.name')
            ->filter()
            ->unique()
            ->values();

        return [
            'expense_code' => $expense->expense_code,
            'title' => $expense->title,
            'date' => $date?->format('Y-m-d'),
            'payer' => $payerNames->isEmpty() ? '—' : $payerNames->implode(', '),
            'claim_cents' => $claimCents,
        ];
    }

    /**
     * Resolve chronological date for an expense.
     */
    protected function resolveExpenseDate(Expense $expense): ?Carbon
    {
        $datedDetail = $expense->details
            ->filter(fn ($detail) => $detail->date !== null)
            ->sortBy(fn ($detail) => $detail->date->getTimestamp())
            ->first();

        if ($datedDetail && $datedDetail->date) {
            return $datedDetail->date->copy();
        }

        return $expense->created_at?->copy();
    }

    /**
     * Download an attachment and return a PDF chunk (raw PDF bytes).
     */
    protected function buildAttachmentPdfChunk(array $proof, string $tmpDir): ?string
    {
        $fileId = $proof['file_id'] ?? null;
        if (! $fileId) {
            return null;
        }

        $downloaded = $this->driveService->downloadFileBytes($fileId);
        $content = (string) ($downloaded['content'] ?? '');
        $name = (string) ($downloaded['name'] ?? ($proof['file_name'] ?? 'proof'));
        $mimeType = strtolower((string) ($downloaded['mimeType'] ?? ($proof['mime_type'] ?? '')));

        if ($content === '') {
            return null;
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $safeBase = Str::slug(pathinfo($name, PATHINFO_FILENAME) ?: 'proof');
        $tmpFilename = $safeBase.'-'.Str::uuid().($extension ? '.'.$extension : '');
        File::put($tmpDir.'/'.$tmpFilename, $content);

        if ($this->isPdfPayload($mimeType, $extension, $content)) {
            return $content;
        }

        if ($this->isImagePayload($mimeType, $extension)) {
            return $this->renderImageSheetPdf($content, $mimeType, $name);
        }

        return null;
    }

    protected function isPdfPayload(string $mimeType, string $extension, string $content): bool
    {
        if (str_contains($mimeType, 'pdf')) {
            return true;
        }

        if ($extension === 'pdf') {
            return true;
        }

        return str_starts_with($content, '%PDF-');
    }

    protected function isImagePayload(string $mimeType, string $extension): bool
    {
        if (str_starts_with($mimeType, 'image/')) {
            return true;
        }

        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
    }

    /**
     * Wrap a raw image into an A4 PDF page.
     */
    protected function renderImageSheetPdf(string $imageBytes, string $mimeType, string $name): string
    {
        $safeMime = $this->normalizeImageMimeType($mimeType, $name);
        $encoded = base64_encode($imageBytes);
        $safeTitle = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 20px;
            font-family: DejaVu Sans, sans-serif;
            color: #111827;
        }
        .sheet {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px;
        }
        .title {
            margin: 0 0 10px 0;
            font-size: 12px;
            color: #334155;
        }
        .image-wrap {
            width: 100%;
            height: 700px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            overflow: hidden;
        }
        .image-wrap img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <div class="sheet">
        <p class="title">Attachment: {$safeTitle}</p>
        <div class="image-wrap">
            <img alt="Attachment" src="data:{$safeMime};base64,{$encoded}">
        </div>
    </div>
</body>
</html>
HTML;

        return Pdf::loadHTML($html)->setPaper('a4')->output();
    }

    protected function normalizeImageMimeType(string $mimeType, string $name): string
    {
        $mimeType = strtolower($mimeType);
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];

        if (in_array($mimeType, $allowed, true)) {
            return $mimeType;
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return match ($extension) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            default => 'image/jpeg',
        };
    }
}

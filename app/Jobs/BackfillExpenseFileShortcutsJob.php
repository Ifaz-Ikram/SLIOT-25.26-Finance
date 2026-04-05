<?php

namespace App\Jobs;

use App\Models\ExpenseFile;
use App\Services\DriveService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BackfillExpenseFileShortcutsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(public int $batchSize = 25) {}

    public function middleware(): array
    {
        return [new WithoutOverlapping('expense_file_shortcut_backfill')];
    }

    public function handle(DriveService $driveService): void
    {
        if (! $driveService->isConnected() || ! $driveService->getRootFolderId()) {
            return;
        }

        $files = ExpenseFile::with(['expense.details.budgetLine'])
            ->whereNull('budget_line_shortcuts_at')
            ->limit($this->batchSize)
            ->get();

        if ($files->isEmpty()) {
            return;
        }

        $filesByExpense = $files->groupBy('expense_id');

        foreach ($filesByExpense as $expenseId => $expenseFiles) {
            $expense = $expenseFiles->first()?->expense;
            $fileIds = $expenseFiles->pluck('id')->all();

            if (! $expense) {
                ExpenseFile::whereIn('id', $fileIds)->update(['budget_line_shortcuts_at' => now()]);

                continue;
            }

            try {
                $driveService->ensureExpenseFileShortcuts($expense, $expenseFiles);
            } catch (\Throwable $e) {
                Log::warning('Expense file shortcut backfill failed for expense '.$expenseId.': '.$e->getMessage());
            }

            ExpenseFile::whereIn('id', $fileIds)->update(['budget_line_shortcuts_at' => now()]);
        }

        if (ExpenseFile::whereNull('budget_line_shortcuts_at')->exists()) {
            self::dispatch($this->batchSize)->delay(now()->addSeconds(10));
        }
    }
}

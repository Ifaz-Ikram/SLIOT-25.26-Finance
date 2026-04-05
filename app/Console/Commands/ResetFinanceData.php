<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetFinanceData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finance:reset-data {--force : Force the operation to run when in production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset Bills/Expenses, Settlements, Withdrawals, Transfers, Inflows, & Audit Log.';

    /**
     * Tables to truncate.
     *
     * @var array
     */
    protected $tables = [
        'activity_log',
        // 'budget_lines', -- PRESERVED
        'cash_advances',
        'cash_advance_files',
        // 'contacts', -- PRESERVED
        'expenses',
        'expense_details',
        'expense_files',
        'internal_reimbursements',
        'internal_reimbursement_files',
        'payments',
        'payment_files',
        'payment_lines',
        'sponsor_inflows',
        'sponsor_inflow_files',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (app()->environment() === 'production' && ! $this->option('force')) {
            if (! $this->confirm('Application is in Production! Do you wish to run this command?')) {
                return 1;
            }
        }

        $this->warn('This will DELETE: Expenses, Settlements, Withdrawals, Transfers, Inflows, & Audit Log.');
        $this->warn('Users, Budget Lines, Settings, and Contacts will be PRESERVED.');

        if (! $this->confirm('Are you absolutely sure you want to proceed?')) {
            $this->info('Operation cancelled.');

            return 1;
        }

        if (! $this->confirm('Really? Confirm one last time.')) {
            $this->info('Operation cancelled.');

            return 1;
        }

        $this->info('Starting data reset...');

        // Initialize Drive Service
        try {
            $driveService = new \App\Services\DriveService;

            // 1. Delete Drive Files
            $this->info('Deleting files from Google Drive...');

            // Helper to delete files from a table
            $deleteFiles = function ($tableName, $idColumn, $label) use ($driveService) {
                if (\Illuminate\Support\Facades\Schema::hasTable($tableName)) {
                    $files = \Illuminate\Support\Facades\DB::table($tableName)->get([$idColumn]);
                    $count = $files->count();

                    if ($count > 0) {
                        $this->line("Found {$count} files in {$label}. Deleting...");
                        $bar = $this->output->createProgressBar($count);
                        $bar->start();

                        foreach ($files as $file) {
                            $fileId = $file->$idColumn;
                            if ($fileId) {
                                try {
                                    $driveService->deleteFile($fileId);
                                } catch (\Exception $e) {
                                    // Ignore if already deleted or not found
                                    // \Illuminate\Support\Facades\Log::warning("Failed to delete drive file {$fileId}: " . $e->getMessage());
                                }
                            }
                            $bar->advance();
                        }
                        $bar->finish();
                        $this->newLine();
                    }
                }
            };

            // Execute deletions
            $deleteFiles('expense_files', 'file_id', 'Expenses');
            $deleteFiles('payment_files', 'file_id', 'Expense Settlements');
            $deleteFiles('sponsor_inflow_files', 'drive_file_id', 'Sponsor Inflows');
            $deleteFiles('internal_reimbursement_files', 'drive_file_id', 'Internal Transfers');
            $deleteFiles('cash_advance_files', 'file_id', 'Fund Withdrawals');
        } catch (\Exception $e) {
            $this->warn('Drive Service not available or failed: '.$e->getMessage());
            $this->warn('Proceeding with database reset only...');
        }

        Schema::disableForeignKeyConstraints();

        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                $this->line("Truncating table: {$table}");
                DB::table($table)->truncate();
            } else {
                $this->warn("Table not found (skipping): {$table}");
            }
        }

        // Reset auto_increment to 1 is handled by truncate

        Schema::enableForeignKeyConstraints();

        $this->info('Finance data reset successfully.');
        $this->info('Users table was NOT touched.');

        return 0;
    }
}

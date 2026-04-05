<?php

namespace App\Jobs;

use App\Services\SheetsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyncSheetsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function middleware(): array
    {
        return [new WithoutOverlapping('sheets_sync_job')];
    }

    public function handle(SheetsService $sheetsService): void
    {
        Cache::forget('sheets_sync_scheduled');

        if (! $sheetsService->isConfigured()) {
            $state = Cache::get('sheets_sync_state', []);
            $state['status'] = 'idle';
            $state['updated_at'] = Carbon::now()->toIso8601String();
            Cache::forever('sheets_sync_state', $state);

            return;
        }

        try {
            $state = Cache::get('sheets_sync_state', []);
            $state['status'] = 'syncing';
            $state['last_error'] = null;
            $state['updated_at'] = Carbon::now()->toIso8601String();
            Cache::forever('sheets_sync_state', $state);

            $sheetsService->exportAll();

            $state['status'] = 'success';
            $state['last_synced_at'] = Carbon::now()->toIso8601String();
            $state['updated_at'] = $state['last_synced_at'];
            Cache::forever('sheets_sync_state', $state);
        } catch (\Throwable $e) {
            $state = Cache::get('sheets_sync_state', []);
            $state['status'] = 'failed';
            $state['last_error'] = $e->getMessage();
            $state['updated_at'] = Carbon::now()->toIso8601String();
            Cache::forever('sheets_sync_state', $state);

            Log::error('Auto Sheets Sync failed: '.$e->getMessage());
        }
    }
}

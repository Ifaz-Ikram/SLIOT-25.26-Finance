<?php

namespace App\Services;

use App\Jobs\SyncSheetsJob;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SheetsSyncService
{
    public function queueSync(?int $delaySeconds = null): void
    {
        if (! config('services.sheets.auto_sync', true)) {
            return;
        }

        if (! app(SheetsService::class)->isConfigured()) {
            return;
        }

        $delaySeconds ??= (int) config('services.sheets.debounce_seconds', 30);

        $lockKey = 'sheets_sync_scheduled';
        $lockTtl = max(5, $delaySeconds + 30);

        if (! Cache::add($lockKey, true, $lockTtl)) {
            return;
        }

        $state = Cache::get('sheets_sync_state', []);
        if (($state['status'] ?? null) !== 'syncing') {
            $state['status'] = 'queued';
        }
        $state['queued_at'] = Carbon::now()->toIso8601String();
        Cache::forever('sheets_sync_state', $state);

        SyncSheetsJob::dispatch()->delay(now()->addSeconds($delaySeconds));
    }
}

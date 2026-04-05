<?php

namespace App\Http\Controllers;

use App\Services\SheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class ExportController extends Controller
{
    public function __construct(
        protected SheetsService $sheetsService
    ) {}

    /**
     * Export all data to Google Sheets.
     */
    public function exportToSheets(Request $request)
    {
        // Only admin roles can sync
        abort_unless(auth()->user()->isAdmin(), 403, 'You do not have permission to sync data.');

        if (! $this->sheetsService->isConfigured()) {
            return redirect()->back()
                ->with('error', 'Google Sheets export is not configured. Please connect Google Drive and set a spreadsheet ID in Settings.');
        }

        try {
            $state = Cache::get('sheets_sync_state', []);
            $state['status'] = 'syncing';
            $state['last_error'] = null;
            $state['updated_at'] = Carbon::now()->toIso8601String();
            Cache::forever('sheets_sync_state', $state);

            $this->sheetsService->exportAll();

            $state['status'] = 'success';
            $state['last_synced_at'] = Carbon::now()->toIso8601String();
            $state['updated_at'] = $state['last_synced_at'];
            Cache::forever('sheets_sync_state', $state);

            return redirect()->back()
                ->with('success', 'Data exported to Google Sheets successfully!');
        } catch (\Exception $e) {
            $state = Cache::get('sheets_sync_state', []);
            $state['status'] = 'failed';
            $state['last_error'] = $e->getMessage();
            $state['updated_at'] = Carbon::now()->toIso8601String();
            Cache::forever('sheets_sync_state', $state);

            return redirect()->back()
                ->with('error', 'Export failed: '.$e->getMessage());
        }
    }
}

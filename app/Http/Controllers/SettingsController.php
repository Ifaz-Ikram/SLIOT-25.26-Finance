<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\DriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(
        protected DriveService $driveService
    ) {}

    /**
     * Display settings page.
     */
    public function index(): Response
    {
        $settings = Setting::instance();
        $user = auth()->user();
        $syncState = Cache::get('sheets_sync_state', []);

        return Inertia::render('Settings/Index', [
            'settings' => [
                'drive_root_folder_id' => $settings->drive_root_folder_id,
                'sheets_export_spreadsheet_id' => $settings->sheets_export_spreadsheet_id,
            ],
            'googleConnected' => $this->driveService->isConnected(),
            'canConfigure' => $user->isSuperAdmin(),
            'canSync' => $user->isAdmin(),
            'syncState' => [
                'status' => $syncState['status'] ?? 'idle',
                'lastSyncedAt' => $syncState['last_synced_at'] ?? null,
                'lastError' => $syncState['last_error'] ?? null,
                'queued' => Cache::has('sheets_sync_scheduled'),
            ],
        ]);
    }

    /**
     * Update settings.
     */
    public function update(Request $request)
    {
        // Only finance_lead (super admin) can update settings
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Only Finance Committee Lead can modify settings.');

        $validated = $request->validate([
            'drive_root_folder_id' => 'nullable|string|max:255',
            'sheets_export_spreadsheet_id' => 'nullable|string|max:255',
        ]);

        $settings = Setting::instance();
        $oldRootId = $settings->drive_root_folder_id;
        $settings->update($validated);
        $newRootId = $settings->drive_root_folder_id;

        if ($newRootId && $oldRootId !== $newRootId) {
            $this->driveService->syncRootFolderContents($oldRootId, $newRootId);
        }

        return redirect()->route('settings.index')
            ->with('success', 'Settings updated successfully.');
    }

    /**
     * Redirect to Google OAuth.
     */
    public function connectGoogle()
    {
        $authUrl = $this->driveService->getAuthUrl();

        return redirect()->away($authUrl);
    }

    /**
     * Handle Google OAuth callback.
     */
    public function googleCallback(Request $request)
    {
        $code = $request->get('code');

        if (! $code) {
            return redirect()->route('settings.index')
                ->with('error', 'Google authorization was cancelled.');
        }

        try {
            $this->driveService->handleCallback($code);

            return redirect()->route('settings.index')
                ->with('success', 'Google Drive connected successfully!');
        } catch (\Exception $e) {
            return redirect()->route('settings.index')
                ->with('error', 'Failed to connect: '.$e->getMessage());
        }
    }

    /**
     * Disconnect Google Drive.
     */
    public function disconnectGoogle()
    {
        // Only finance_lead (super admin) can disconnect
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Only Finance Committee Lead can disconnect Google Drive.');

        $this->driveService->disconnect();

        return redirect()->route('settings.index')
            ->with('success', 'Google Drive disconnected.');
    }
}

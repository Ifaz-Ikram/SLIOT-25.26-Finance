<?php

namespace App\Services;

use App\Models\CashAdvanceFile;
use App\Models\Expense;
use App\Models\ExpenseDetail;
use App\Models\ExpenseFile;
use App\Models\InternalReimbursementFile;
use App\Models\Payment;
use App\Models\PaymentFile;
use App\Models\Setting;
use App\Models\SponsorInflowFile;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class DriveService
{
    protected ?Client $client = null;

    protected ?Drive $driveService = null;

    /**
     * Get configured Google Client.
     */
    public function getClient(): Client
    {
        if ($this->client) {
            return $this->client;
        }

        $this->client = new Client;
        $this->client->setApplicationName(config('app.name').' Finance');
        $this->client->setScopes([
            Drive::DRIVE_FILE,
            Drive::DRIVE_METADATA_READONLY,
            'https://www.googleapis.com/auth/spreadsheets',
        ]);
        $this->client->setClientId(config('services.google.client_id'));
        $this->client->setClientSecret(config('services.google.client_secret'));
        $this->client->setRedirectUri(config('services.google.redirect_uri'));
        $this->client->setAccessType('offline');
        $this->client->setPrompt('consent');

        // Load tokens from settings
        $accessToken = Setting::getValue('google_access_token');
        $refreshToken = Setting::getValue('google_refresh_token');
        $created = (int) Setting::getValue('google_token_created');
        $expiresIn = (int) Setting::getValue('google_token_expires_in');

        if ($accessToken) {
            $this->client->setAccessToken([
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'created' => $created ?: time(),
                'expires_in' => $expiresIn ?: 3600,
            ]);

            // Refresh if expired
            if ($this->client->isAccessTokenExpired() && $refreshToken) {
                // If we have a refresh token but access token is expired, refresh it
                $newToken = $this->client->fetchAccessTokenWithRefreshToken($refreshToken);

                // Update settings with new token data
                if (! isset($newToken['error'])) {
                    Setting::setValue('google_access_token', $newToken['access_token']);
                    Setting::setValue('google_token_created', time());
                    Setting::setValue('google_token_expires_in', $newToken['expires_in']);

                    if (isset($newToken['refresh_token'])) {
                        Setting::setValue('google_refresh_token', $newToken['refresh_token']);
                    }

                    // Update the client instance with the new token
                    $this->client->setAccessToken($newToken);
                }
            }
        }

        return $this->client;
    }

    /**
     * Get Drive service instance.
     */
    public function getDriveService(): Drive
    {
        if ($this->driveService) {
            return $this->driveService;
        }

        $this->driveService = new Drive($this->getClient());

        return $this->driveService;
    }

    /**
     * Check if Google Drive is connected.
     */
    public function isConnected(): bool
    {
        $token = Setting::getValue('google_access_token');

        return ! empty($token);
    }

    /**
     * Generate OAuth authorization URL.
     */
    public function getAuthUrl(): string
    {
        return $this->getClient()->createAuthUrl();
    }

    /**
     * Handle OAuth callback and store tokens.
     */
    public function handleCallback(string $code): void
    {
        $client = $this->getClient();
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new \Exception('OAuth error: '.$token['error_description']);
        }

        Setting::setValue('google_access_token', $token['access_token']);
        Setting::setValue('google_token_created', time());
        Setting::setValue('google_token_expires_in', $token['expires_in']);

        if (isset($token['refresh_token'])) {
            Setting::setValue('google_refresh_token', $token['refresh_token']);
        } elseif (! Setting::getValue('google_refresh_token')) {
            throw new \Exception('No refresh token returned. Disconnect and re-consent.');
        }
    }

    /**
     * Disconnect Google Drive.
     */
    public function disconnect(): void
    {
        Setting::setValue('google_access_token', null);
        Setting::setValue('google_refresh_token', null);
        Setting::setValue('google_token_created', null);
        Setting::setValue('google_token_expires_in', null);
    }

    /**
     * Get root folder ID from settings.
     */
    public function getRootFolderId(): ?string
    {
        return Setting::getValue('drive_root_folder_id');
    }

    /**
     * Create a folder in Drive.
     */
    public function createFolder(string $name, ?string $parentId = null): string
    {
        $drive = $this->getDriveService();

        $fileMetadata = new DriveFile([
            'name' => $name,
            'mimeType' => 'application/vnd.google-apps.folder',
        ]);

        if ($parentId) {
            $fileMetadata->setParents([$parentId]);
        }

        $folder = $drive->files->create($fileMetadata, [
            'fields' => 'id',
        ]);

        return $folder->id;
    }

    /**
     * Find folder by name in parent.
     */
    public function findFolder(string $name, ?string $parentId = null): ?string
    {
        $drive = $this->getDriveService();

        $query = "name = '{$name}' and mimeType = 'application/vnd.google-apps.folder' and trashed = false";
        if ($parentId) {
            $query .= " and '{$parentId}' in parents";
        }

        $results = $drive->files->listFiles([
            'q' => $query,
            'fields' => 'files(id, name)',
            'pageSize' => 1,
        ]);

        $files = $results->getFiles();

        return count($files) > 0 ? $files[0]->getId() : null;
    }

    /**
     * Get or create folder for an expense.
     */
    public function getOrCreateExpenseFolder(string $expenseCode): string
    {
        $rootFolderId = $this->getRootFolderId();

        if (! $rootFolderId) {
            throw new \Exception('Drive root folder ID not configured.');
        }

        // Check if folder exists
        $existingId = $this->findFolder($expenseCode, $rootFolderId);
        if ($existingId) {
            return $existingId;
        }

        // Create new folder
        return $this->createFolder($expenseCode, $rootFolderId);
    }

    /**
     * Get or create a folder.
     */
    public function getOrCreateFolder(string $name, ?string $parentId = null): string
    {
        $parentId = $parentId ?? $this->getRootFolderId();

        if (! $parentId) {
            throw new \Exception('Drive parent folder ID not available.');
        }

        // Check if folder exists
        $existingId = $this->findFolder($name, $parentId);
        if ($existingId) {
            return $existingId;
        }

        // Create new folder
        return $this->createFolder($name, $parentId);
    }

    /**
     * Get or create category folder (e.g., "Transport").
     */
    public function getOrCreateCategoryFolder(string $category): string
    {
        return $this->getOrCreateFolder($category);
    }

    /**
     * Get or create a static system folder under root.
     */
    public function getOrCreateStaticFolder(string $name): string
    {
        $rootFolderId = $this->getRootFolderId();

        if (! $rootFolderId) {
            throw new \Exception('Drive root folder ID not configured.');
        }

        $existingId = $this->findFolder($name, $rootFolderId);
        if ($existingId) {
            return $existingId;
        }

        return $this->createFolder($name, $rootFolderId);
    }

    /**
     * Upload a file to Drive.
     */
    public function uploadFile(
        UploadedFile $file,
        string $name,
        string $folderId
    ): string {
        $drive = $this->getDriveService();

        $fileMetadata = new DriveFile([
            'name' => $name,
            'parents' => [$folderId],
        ]);

        $content = file_get_contents($file->getRealPath());

        $driveFile = $drive->files->create($fileMetadata, [
            'data' => $content,
            'mimeType' => $file->getMimeType(),
            'uploadType' => 'multipart',
            'fields' => 'id',
        ]);

        return $driveFile->id;
    }

    /**
     * Upload receipt for an expense detail.
     * Returns [file_id, folder_id].
     */
    public function uploadReceipt(
        UploadedFile $file,
        string $category, // Changed from expenseCode
        ?string $date, // YYYY-MM-DD (Nullable)
        string $description
    ): array {
        // Get or create category folder
        $folderId = $this->getOrCreateCategoryFolder($category);

        return $this->uploadReceiptToFolder($file, $folderId, $date, $description);
    }

    /**
     * Upload receipt to a specific Drive folder.
     * Returns [file_id, folder_id, file_name].
     */
    public function uploadReceiptToFolder(
        UploadedFile $file,
        string $folderId,
        ?string $date,
        string $description
    ): array {
        $filename = $this->buildReceiptFilename($file, $date, $description);

        $fileId = $this->uploadFile($file, $filename, $folderId);

        return [
            'file_id' => $fileId,
            'folder_id' => $folderId,
            'file_name' => $filename,
        ];
    }

    /**
     * Create a Drive shortcut in the given folder pointing to an existing file.
     */
    public function createShortcut(string $targetFileId, string $folderId, string $name): ?string
    {
        $drive = $this->getDriveService();

        $fileMetadata = new DriveFile([
            'name' => $name,
            'mimeType' => 'application/vnd.google-apps.shortcut',
            'shortcutDetails' => ['targetId' => $targetFileId],
            'parents' => [$folderId],
        ]);

        $shortcut = $drive->files->create($fileMetadata, [
            'fields' => 'id',
        ]);

        return $shortcut->id;
    }

    /**
     * Get or create a budget line folder (e.g., "BL001 - Transport").
     */
    public function getOrCreateBudgetLineFolder(string $code, string $name): string
    {
        $folderName = trim("{$code} - {$name}");

        $rootFolderId = $this->getRootFolderId();

        if (! $rootFolderId) {
            throw new \Exception('Drive root folder ID not configured.');
        }

        $existingId = $this->findFolder($folderName, $rootFolderId);
        if ($existingId) {
            return $existingId;
        }

        return $this->createFolder($folderName, $rootFolderId);
    }

    /**
     * Ensure shortcuts exist for an expense's files in all budget-line folders.
     */
    public function ensureExpenseFileShortcuts(Expense $expense, iterable $files): void
    {
        $folderIds = $this->getBudgetLineFolderIdsForExpense($expense);
        if (empty($folderIds)) {
            return;
        }

        foreach ($files as $file) {
            $shortcutName = $file->file_name ?: 'Receipt';
            foreach ($folderIds as $folderId) {
                if ($file->folder_id && $file->folder_id === $folderId) {
                    continue;
                }
                try {
                    $this->createShortcut($file->file_id, $folderId, $shortcutName);
                } catch (\Throwable $e) {
                    Log::warning('Drive shortcut creation failed: '.$e->getMessage());
                }
            }
        }
    }

    /**
     * Resolve budget-line folder IDs for an expense.
     */
    public function getBudgetLineFolderIdsForExpense(Expense $expense): array
    {
        $expense->loadMissing('details.budgetLine');

        $folders = [];
        $folderMap = [];
        $hasUnallocated = false;

        foreach ($expense->details as $detail) {
            if ($detail->budgetLine) {
                $lineId = $detail->budgetLine->id;
                if (! isset($folderMap[$lineId])) {
                    $folderMap[$lineId] = $this->getOrCreateBudgetLineFolder($detail->budgetLine->code, $detail->budgetLine->name);
                }
                $folders[] = $folderMap[$lineId];
            } else {
                $hasUnallocated = true;
            }
        }

        if ($hasUnallocated) {
            $folders[] = $this->getOrCreateCategoryFolder('Unallocated');
        }

        return array_values(array_unique(array_filter($folders)));
    }

    /**
     * Build receipt filename.
     */
    protected function buildReceiptFilename(UploadedFile $file, ?string $date, string $description): string
    {
        Log::info('DriveService: building filename. Date: '.($date ?? 'NULL').", Desc: {$description}");
        $shortDesc = str($description)->limit(30, '');
        $safeDesc = preg_replace('/[^a-zA-Z0-9\-\s]/', '', $shortDesc);
        $extension = $file->getClientOriginalExtension();
        $prefix = $date ? "{$date} - " : '';

        return "{$prefix}{$safeDesc}.{$extension}";
    }

    /**
     * Delete a file or folder from Google Drive.
     */
    public function deleteFile(string $fileId): void
    {
        $this->getDriveService()->files->delete($fileId);
    }

    /**
     * Download a file's content and metadata from Google Drive.
     */
    public function downloadFileBytes(string $fileId): array
    {
        $drive = $this->getDriveService();
        $metadata = $drive->files->get($fileId, ['fields' => 'id, name, mimeType']);
        
        // Use alt=media to stream the actual binary payload
        $response = $drive->files->get($fileId, ['alt' => 'media']);
        
        return [
            'content' => $response->getBody()->getContents(),
            'mimeType' => $metadata->getMimeType(),
            'name' => $metadata->getName()
        ];
    }

    /**
     * Sync existing Drive files/folders into the new root folder.
     */
    public function syncRootFolderContents(?string $oldRootId, ?string $newRootId): void
    {
        if (! $newRootId || $oldRootId === $newRootId) {
            return;
        }

        $drive = $this->getDriveService();

        try {
            // Move known folders (category/system folders) to the new root
            $folderIds = collect([
                ExpenseDetail::whereNotNull('receipt_drive_folder_id')->pluck('receipt_drive_folder_id')->all(),
                ExpenseFile::whereNotNull('folder_id')->pluck('folder_id')->all(),
                PaymentFile::whereNotNull('folder_id')->pluck('folder_id')->all(),
                SponsorInflowFile::whereNotNull('drive_folder_id')->pluck('drive_folder_id')->all(),
                InternalReimbursementFile::whereNotNull('drive_folder_id')->pluck('drive_folder_id')->all(),
                CashAdvanceFile::whereNotNull('folder_id')->pluck('folder_id')->all(),
            ])->flatten()->filter()->unique();

            foreach ($folderIds as $folderId) {
                $this->ensureParent($drive, $folderId, $newRootId, $oldRootId);
            }

            // Expense details with legacy file-only receipts
            $details = ExpenseDetail::with('expense')
                ->whereNotNull('receipt_drive_file_id')
                ->whereNull('receipt_drive_folder_id')
                ->get();

            foreach ($details as $detail) {
                $category = $detail->expense?->category ?? 'Unsorted';
                $folderId = $this->getOrCreateCategoryFolder($category);
                $this->ensureParent($drive, $detail->receipt_drive_file_id, $folderId, null);
                $detail->receipt_drive_folder_id = $folderId;
                $detail->save();
            }

            // Expense attachments
            $expenseFiles = ExpenseFile::whereNotNull('file_id')->whereNull('folder_id')->get();
            if ($expenseFiles->isNotEmpty()) {
                $folderId = $this->getOrCreateStaticFolder('Bills & Expenses');
                foreach ($expenseFiles as $file) {
                    $this->ensureParent($drive, $file->file_id, $folderId, null);
                    $file->folder_id = $folderId;
                    $file->save();
                }
            }

            // Payment proofs
            $paymentFiles = PaymentFile::whereNotNull('file_id')->whereNull('folder_id')->get();
            if ($paymentFiles->isNotEmpty()) {
                $folderId = $this->getOrCreateStaticFolder('Expense Settlements');
                foreach ($paymentFiles as $file) {
                    $this->ensureParent($drive, $file->file_id, $folderId, null);
                    $file->folder_id = $folderId;
                    $file->save();
                }
            }

            // Sponsor inflow proofs
            $inflowFiles = SponsorInflowFile::whereNotNull('drive_file_id')->whereNull('drive_folder_id')->get();
            if ($inflowFiles->isNotEmpty()) {
                $folderId = $this->getOrCreateStaticFolder('Sponsor Inflows');
                foreach ($inflowFiles as $file) {
                    $this->ensureParent($drive, $file->drive_file_id, $folderId, null);
                    $file->drive_folder_id = $folderId;
                    $file->save();
                }
            }

            // Internal reimbursements proofs
            $transferFiles = InternalReimbursementFile::whereNotNull('drive_file_id')->whereNull('drive_folder_id')->get();
            if ($transferFiles->isNotEmpty()) {
                $folderId = $this->getOrCreateStaticFolder('Internal Transfers');
                foreach ($transferFiles as $file) {
                    $this->ensureParent($drive, $file->drive_file_id, $folderId, null);
                    $file->drive_folder_id = $folderId;
                    $file->save();
                }
            }

            // Fund withdrawals proofs
            $advanceFiles = CashAdvanceFile::whereNotNull('file_id')->whereNull('folder_id')->get();
            if ($advanceFiles->isNotEmpty()) {
                $folderId = $this->getOrCreateStaticFolder('Fund Withdrawals');
                foreach ($advanceFiles as $file) {
                    $this->ensureParent($drive, $file->file_id, $folderId, null);
                    $file->folder_id = $folderId;
                    $file->save();
                }
            }
        } catch (\Exception $e) {
            Log::error('Drive root sync failed: '.$e->getMessage());
        }
    }

    /**
     * Ensure a Drive file/folder has the new parent.
     */
    protected function ensureParent(Drive $drive, string $fileId, string $newParentId, ?string $oldParentId = null): void
    {
        $file = $drive->files->get($fileId, ['fields' => 'parents']);
        $parents = $file->getParents() ?? [];

        if (in_array($newParentId, $parents, true)) {
            return;
        }

        $removeParents = [];
        if ($oldParentId && in_array($oldParentId, $parents, true)) {
            $removeParents[] = $oldParentId;
        }

        $params = [
            'addParents' => $newParentId,
            'fields' => 'id, parents',
        ];
        if (! empty($removeParents)) {
            $params['removeParents'] = implode(',', $removeParents);
        }

        $drive->files->update($fileId, new DriveFile, $params);
    }
}

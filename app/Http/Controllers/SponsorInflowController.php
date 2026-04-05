<?php

namespace App\Http\Controllers;

use App\Models\SponsorInflow;
use App\Models\SponsorInflowFile;
use App\Models\User;
use App\Services\DriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SponsorInflowController extends Controller
{
    /**
     * Display a listing of sponsor inflows.
     */
    public function index(): Response
    {
        $inflows = SponsorInflow::with('files')
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($inflow) {
                return [
                    'id' => $inflow->id,
                    'inflow_code' => $inflow->inflow_code,
                    'date' => $inflow->date?->format('Y-m-d'),
                    'amount' => $inflow->amount_cents / 100, // Rupees
                    'reference' => $inflow->reference,
                    'notes' => $inflow->notes,
                    'files' => $inflow->files->map(fn ($f) => [
                        'id' => $f->id,
                        'file_name' => $f->file_name,
                        'drive_file_id' => $f->drive_file_id,
                    ]),
                    'created_at' => $inflow->created_at->format('Y-m-d H:i'),
                ];
            });

        $totalInflows = SponsorInflow::sum('amount_cents') / 100; // Rupees

        return Inertia::render('SponsorInflows/Index', [
            'inflows' => $inflows,
            'totalInflows' => $totalInflows,
        ]);
    }

    /**
     * Show the form for creating a new sponsor inflow.
     */
    public function create(): Response
    {
        // Calculate next code (e.g., SI001)
        $lastInflow = SponsorInflow::latest('id')->first();
        $nextCode = 'SI001';

        if ($lastInflow && preg_match('/^SI(\d+)$/', $lastInflow->inflow_code, $matches)) {
            $num = intval($matches[1]) + 1;
            $nextCode = 'SI'.str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        return Inertia::render('SponsorInflows/Create', [
            'suggestedCode' => $nextCode,
        ]);
    }

    /**
     * Store a newly created sponsor inflow.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canCreate(), 403, 'You do not have permission to create records.');

        $validated = $request->validate([
            'inflow_code' => 'required|string|unique:sponsor_inflows,inflow_code',
            'date' => 'nullable|date',
            'amount' => 'required|numeric|min:0.01', // Rupees
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'file|max:10240', // 10MB
        ]);

        DB::transaction(function () use ($validated, $request) {
            // Create inflow record
            $inflow = SponsorInflow::create([
                'inflow_code' => $validated['inflow_code'],
                'date' => $validated['date'] ?? null,
                'amount_cents' => (int) round($validated['amount'] * 100),
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Upload files if provided
            if ($request->hasFile('proof_files')) {
                $driveService = new DriveService;

                foreach ($request->file('proof_files') as $file) {
                    $uploadResult = $driveService->uploadReceipt(
                        $file,
                        'Sponsor Inflows',
                        $validated['date'] ?? null,
                        $validated['inflow_code'] // Use inflow_code for filename
                    );

                    SponsorInflowFile::create([
                        'sponsor_inflow_id' => $inflow->id,
                        'drive_file_id' => $uploadResult['file_id'],
                        'drive_folder_id' => $uploadResult['folder_id'],
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                    ]);
                }
            }
        });

        return redirect()->route('sponsor-inflows.index')
            ->with('success', 'Sponsor inflow recorded successfully.');
    }

    /**
     * Display the specified sponsor inflow.
     */
    public function show(SponsorInflow $sponsorInflow): Response
    {
        $sponsorInflow->load('files');

        return Inertia::render('SponsorInflows/Show', [
            'inflow' => [
                'id' => $sponsorInflow->id,
                'inflow_code' => $sponsorInflow->inflow_code,
                'date' => $sponsorInflow->date?->format('Y-m-d'),
                'amount' => $sponsorInflow->amount_cents / 100, // Rupees
                'reference' => $sponsorInflow->reference,
                'notes' => $sponsorInflow->notes,
                'attachments' => $sponsorInflow->files->map(fn ($f) => [
                    'id' => $f->id,
                    'file_name' => $f->file_name,
                    'file_id' => $f->drive_file_id,
                ]),
                'created_at' => $sponsorInflow->created_at->format('Y-m-d H:i'),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified sponsor inflow.
     */
    public function edit(SponsorInflow $sponsorInflow): Response
    {
        $sponsorInflow->load('files');

        return Inertia::render('SponsorInflows/Edit', [
            'inflow' => [
                'id' => $sponsorInflow->id,
                'inflow_code' => $sponsorInflow->inflow_code,
                'date' => $sponsorInflow->date ? $sponsorInflow->date->format('Y-m-d') : '',
                'amount' => $sponsorInflow->amount_cents / 100, // Rupees
                'reference' => $sponsorInflow->reference,
                'notes' => $sponsorInflow->notes,
                'files' => $sponsorInflow->files->map(fn ($f) => [
                    'id' => $f->id,
                    'file_name' => $f->file_name,
                    'drive_file_id' => $f->drive_file_id,
                ]),
            ],
        ]);
    }

    /**
     * Update the specified sponsor inflow in storage.
     */
    public function update(Request $request, SponsorInflow $sponsorInflow)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canEdit(), 403, 'You do not have permission to edit records.');

        $validated = $request->validate([
            'inflow_code' => 'required|string|unique:sponsor_inflows,inflow_code,'.$sponsorInflow->id,
            'date' => 'nullable|date',
            'amount' => 'required|numeric|min:0.01', // Rupees
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'delete_file_ids' => 'nullable|array',
            'delete_file_ids.*' => 'integer|exists:sponsor_inflow_files,id',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'file|max:10240', // 10MB
        ]);

        DB::transaction(function () use ($validated, $request, $sponsorInflow) {
            $sponsorInflow->update([
                'inflow_code' => $validated['inflow_code'],
                'date' => $validated['date'] ?? null,
                'amount_cents' => (int) round($validated['amount'] * 100),
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $driveService = new DriveService;

            // 1. Handle Deletions
            if (! empty($validated['delete_file_ids'])) {
                foreach ($validated['delete_file_ids'] as $fileIdToDelete) {
                    $attachment = SponsorInflowFile::find($fileIdToDelete);
                    if ($attachment && $attachment->sponsor_inflow_id === $sponsorInflow->id) {
                        try {
                            $driveService->deleteFile($attachment->drive_file_id);
                            $attachment->delete();
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error("Failed to delete file {$attachment->drive_file_id}: ".$e->getMessage());
                        }
                    }
                }
            }

            // 2. Handle New Uploads
            if ($request->hasFile('proof_files')) {
                \Illuminate\Support\Facades\Log::info('SponsorInflowController: Found proof_files in request', ['count' => count($request->file('proof_files'))]);
                foreach ($request->file('proof_files') as $file) {
                    $uploadResult = $driveService->uploadReceipt(
                        $file,
                        'Sponsor Inflows',
                        $validated['date'] ?? null,
                        'INFLOW-'.$sponsorInflow->id
                    );

                    $fileRecord = SponsorInflowFile::create([
                        'sponsor_inflow_id' => $sponsorInflow->id,
                        'drive_file_id' => $uploadResult['file_id'],
                        'drive_folder_id' => $uploadResult['folder_id'],
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                    ]);
                    \Illuminate\Support\Facades\Log::info('SponsorInflowController: Created file record', ['id' => $fileRecord->id]);
                }
            } else {
                \Illuminate\Support\Facades\Log::info('SponsorInflowController: NO proof_files in request');
            }
        });

        return redirect()->route('sponsor-inflows.index')
            ->with('success', 'Sponsor inflow updated successfully.');
    }

    /**
     * Remove the specified sponsor inflow.
     */
    public function destroy(SponsorInflow $sponsorInflow)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canDelete(), 403, 'You do not have permission to delete records.');

        // Note: Files on Drive won't be deleted automatically
        // Consider implementing Drive cleanup if needed
        $sponsorInflow->delete();

        return redirect()->route('sponsor-inflows.index')
            ->with('success', 'Sponsor inflow deleted successfully.');
    }
}

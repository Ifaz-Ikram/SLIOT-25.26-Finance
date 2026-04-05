<?php

namespace App\Http\Controllers;

use App\Models\BudgetLine;
use App\Models\Phase;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class BudgetLineController extends Controller
{
    /**
     * Display budget lines with computed spent and variance.
     */
    public function index(): Response
    {
        $budgetLines = BudgetLine::with(['details', 'phase'])
            ->get()
            ->map(function ($line) {
                // Sum amount_cents from related details
                $spentCents = $line->details->sum('amount_cents');

                return [
                    'id' => $line->id,
                    'code' => $line->code,
                    'category' => $line->category,
                    'name' => $line->name,
                    'phase_name' => $line->phase ? $line->phase->name : null,
                    'allocated' => $line->allocated_cents / 100, // Rupees
                    'spent' => $spentCents / 100, // Rupees
                    'variance' => ($line->allocated_cents - $spentCents) / 100, // Rupees
                    'notes' => $line->notes,
                    'status' => $line->status,
                ];
            });

        return Inertia::render('BudgetLines/Index', [
            'budgetLines' => $budgetLines,
        ]);
    }

    /**
     * Show the form for creating a new budget line.
     */
    public function create(): Response
    {
        // Calculate next code (e.g., BL001)
        $lastLine = BudgetLine::latest('id')->first();
        $nextCode = 'BL001';

        if ($lastLine && preg_match('/^BL(\d+)$/', $lastLine->code, $matches)) {
            $num = intval($matches[1]) + 1;
            $nextCode = 'BL'.str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        $categories = BudgetLine::select('category')->distinct()->orderBy('category')->pluck('category');
        $phases = Phase::orderBy('id')->get();

        return Inertia::render('BudgetLines/Create', [
            'suggestedCode' => $nextCode,
            'categories' => $categories,
            'phases' => $phases,
        ]);
    }

    /**
     * Store a newly created budget line.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canCreate(), 403, 'You do not have permission to create records.');

        $validated = $request->validate([
            'code' => 'required|string|unique:budget_lines,code',
            'category' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'phase_name' => 'nullable|string|max:255',
            'allocated' => 'required|numeric|min:0', // Rupees
            'notes' => 'nullable|string',
        ]);

        // Convert Rupees to Cents
        BudgetLine::create([
            'code' => $validated['code'],
            'category' => $validated['category'],
            'name' => $validated['name'],
            'phase_id' => !empty($validated['phase_name']) ? \App\Models\Phase::firstOrCreate(['name' => $validated['phase_name']])->id : null,
            'allocated_cents' => (int) round($validated['allocated'] * 100),
            'notes' => $validated['notes'] ?? null,
            'status' => 'draft',
        ]);

        return redirect()->route('budget-lines.index')
            ->with('success', 'Budget line created successfully.');
    }

    /**
     * Show the form for editing the specified budget line.
     */
    public function edit(BudgetLine $budgetLine): Response
    {
        $budgetLine->load('phase');
        $categories = BudgetLine::select('category')->distinct()->orderBy('category')->pluck('category');
        $phases = Phase::orderBy('id')->get();

        return Inertia::render('BudgetLines/Edit', [
            'categories' => $categories,
            'phases' => $phases,
            'budgetLine' => [
                'id' => $budgetLine->id,
                'code' => $budgetLine->code,
                'category' => $budgetLine->category,
                'name' => $budgetLine->name,
                'phase_name' => $budgetLine->phase ? $budgetLine->phase->name : '',
                'allocated' => $budgetLine->allocated_cents / 100, // Rupees
                'notes' => $budgetLine->notes,
                'status' => $budgetLine->status,
            ],
        ]);
    }

    /**
     * Update the specified budget line.
     */
    public function update(Request $request, BudgetLine $budgetLine)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canEdit(), 403, 'You do not have permission to edit records.');

        $validated = $request->validate([
            'code' => 'required|string|unique:budget_lines,code,'.$budgetLine->id,
            'category' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'phase_name' => 'nullable|string|max:255',
            'allocated' => 'required|numeric|min:0', // Rupees
            'notes' => 'nullable|string',
            'status' => 'required|in:draft,ongoing,done,closed',
        ]);

        $budgetLine->update([
            'code' => $validated['code'],
            'category' => $validated['category'],
            'name' => $validated['name'],
            'phase_id' => !empty($validated['phase_name']) ? \App\Models\Phase::firstOrCreate(['name' => $validated['phase_name']])->id : null,
            'allocated_cents' => (int) round($validated['allocated'] * 100),
            'notes' => $validated['notes'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()->route('budget-lines.index')
            ->with('success', 'Budget line updated successfully.');
    }

    /**
     * Remove the specified budget line.
     */
    public function destroy(BudgetLine $budgetLine)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canDelete(), 403, 'You do not have permission to delete records.');

        $budgetLine->delete();

        return redirect()->route('budget-lines.index')
            ->with('success', 'Budget line deleted successfully.');
    }

    /**
     * Display the specified budget line.
     */
    public function show(BudgetLine $budgetLine): Response
    {
        $budgetLine->load(['details.paidBy', 'details.expense', 'phase']);

        $details = $budgetLine->details->map(function ($detail) {
            return [
                'id' => $detail->id,
                'date' => $detail->date?->format('Y-m-d'),
                'detail_code' => $detail->detail_code,
                'description' => $detail->description,
                'title' => $detail->expense->title,
                'expense_code' => $detail->expense->expense_code,
                'category' => $detail->expense->category,
                'spent' => $detail->amount_cents / 100, // Rupees
            ];
        })->sortByDesc('date')->values();

        $spentCents = $budgetLine->details->sum('amount_cents');

        return Inertia::render('BudgetLines/Show', [
            'budgetLine' => [
                'id' => $budgetLine->id,
                'code' => $budgetLine->code,
                'category' => $budgetLine->category,
                'name' => $budgetLine->name,
                'phase_name' => $budgetLine->phase ? $budgetLine->phase->name : null,
                'allocated' => $budgetLine->allocated_cents / 100,
                'spent' => $spentCents / 100,
                'variance' => ($budgetLine->allocated_cents - $spentCents) / 100,
                'notes' => $budgetLine->notes,
                'status' => $budgetLine->status,
            ],
            'details' => $details,
        ]);
    }
}

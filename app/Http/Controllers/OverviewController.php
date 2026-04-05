<?php

namespace App\Http\Controllers;

use App\Models\BudgetLine;
use App\Models\ExpenseDetail;
use App\Models\SponsorInflow;
use App\Models\Phase;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * Display the Strategic Overview (Live Budgeting / Forecasting) page.
     */
    public function index(Request $request): Response
    {
        // 1. Funding Gap Calculation
        $totalAllocated = BudgetLine::sum('allocated_cents');
        $totalSecured = SponsorInflow::sum('amount_cents');
        $fundingGap = max(0, $totalAllocated - $totalSecured);

        // 2. Unencumbered Cash Pipeline
        $totalSpent = ExpenseDetail::sum('amount_cents');
        // Unencumbered Cash (Free Cash) = Secured - Spent
        $unencumberedCash = $totalSecured - $totalSpent;

        // 3. Phase Calculation
        $budgetLines = BudgetLine::with('details')->get();
        
        $phasesData = Phase::all()->keyBy('id')->map(function ($phase) {
            return [
                'id' => $phase->id,
                'name' => $phase->name,
                'allocated' => 0,
                'spent' => 0,
                'budgetLines' => [],
            ];
        })->toArray();

        $phasesData['unassigned'] = ['id' => 'unassigned', 'name' => 'Unassigned', 'allocated' => 0, 'spent' => 0, 'budgetLines' => []];

        foreach ($budgetLines as $line) {
            $phaseKey = $line->phase_id ? $line->phase_id : 'unassigned';
            $spent = $line->details->sum('amount_cents');

            if (isset($phasesData[$phaseKey])) {
                $phasesData[$phaseKey]['allocated'] += $line->allocated_cents;
                $phasesData[$phaseKey]['spent'] += $spent;
                $phasesData[$phaseKey]['budgetLines'][] = [
                    'id' => $line->id,
                    'code' => $line->code,
                    'name' => $line->name,
                    'category' => $line->category,
                    'allocated' => $line->allocated_cents / 100,
                    'spent' => $spent / 100,
                ];
            }
        }

        // Format to actual currency (rupees) and compute progress
        $phasesList = [];
        foreach ($phasesData as $key => $data) {
            $allocated = $data['allocated'] / 100;
            $spent = $data['spent'] / 100;
            $progress = $allocated > 0 ? round(($spent / $allocated) * 100, 1) : ($spent > 0 ? 100 : 0);
            $status = $spent > $allocated ? 'danger' : ($progress >= 100 ? 'success' : 'active');

            // Do not show unassigned if it has no allocation and no spend
            if ($key === 'unassigned' && $allocated == 0 && $spent == 0) {
                continue;
            }

            $phasesList[] = [
                'id' => $data['id'],
                'name' => $data['name'],
                'allocated' => $allocated,
                'spent' => $spent,
                'progress' => $progress,
                'status' => $status,
                'budgetLines' => $data['budgetLines']
            ];
        }

        return Inertia::render('Overview', [
            'overview' => [
                'total_allocated' => $totalAllocated / 100,
                'total_secured' => $totalSecured / 100,
                'funding_gap' => $fundingGap / 100,
                'total_spent' => $totalSpent / 100,
                'unencumbered_cash' => $unencumberedCash / 100,
            ],
            'phases' => array_values($phasesList)
        ]);
    }
}

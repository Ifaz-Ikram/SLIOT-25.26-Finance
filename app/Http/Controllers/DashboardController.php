<?php

namespace App\Http\Controllers;

use App\Models\BudgetLine;
use App\Models\CashAdvance;
use App\Models\Contact;
use App\Models\ExpenseDetail;
use App\Models\PaymentLine;
use App\Models\SponsorInflow;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the dashboard with financial summary tiles and who-owes table.
     */
    public function index(Request $request): Response
    {
        // 1. Calculate Summary Metrics
        $totalAllocated = BudgetLine::sum('allocated_cents');
        $totalSponsorInflows = SponsorInflow::sum('amount_cents');
        $totalSpent = ExpenseDetail::sum('amount_cents');
        $totalReimbursed = PaymentLine::sum('amount_cents');
        // Note: PaymentLines represent actual reimbursements.
        // ExpenseDetail->paymentLines relation is used in other places.

        $netBalance = $totalSponsorInflows - $totalSpent;
        $budgetUsagePercentage = $totalAllocated > 0 ? ($totalSpent / $totalAllocated) * 100 : 0;

        // 2. Category Breakdown (Top 5)
        $categoryBreakdown = ExpenseDetail::leftJoin('budget_lines', 'expense_details.budget_line_id', '=', 'budget_lines.id')
            ->selectRaw('COALESCE(budget_lines.category, "Unallocated") as category, SUM(expense_details.amount_cents) as total_cents')
            ->groupBy('category')
            ->orderByDesc('total_cents')
            ->take(5)
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category,
                'total_cents' => (int) $row->total_cents,
                'percentage' => $totalSpent > 0 ? round(($row->total_cents / $totalSpent) * 100, 1) : 0,
            ]);

        // 3. Recent Activity Feed (Merge & Sort)
        // We will fetch latest 5 of each type and then merge/sort in PHP for simplicity
        // (Union queries can be complex with different column structures)

        $recentInflows = SponsorInflow::latest('date')->take(5)->get()->map(fn ($i) => [
            'type' => 'inflow',
            'id' => $i->id,
            'date' => $i->date,
            'title' => 'Sponsor Inflow',
            'description' => $i->reference ?? 'Fund received',
            'amount_cents' => $i->amount_cents,
            'user' => 'Sponsor',
        ]);

        $recentExpenses = \App\Models\Expense::latest('created_at')->take(5)->get()->map(fn ($e) => [
            'type' => 'expense',
            'id' => $e->id,
            'date' => $e->details->first()?->date ?? $e->created_at, // Use first detail date or created_at
            'title' => 'New Expense ('.$e->expense_code.')',
            'description' => $e->title,
            'amount_cents' => $e->details->sum('amount_cents'), // Sum details
            'user' => $e->details->first()?->paidBy?->name ?? 'Unknown',
        ]);

        $recentWithdrawals = CashAdvance::with('person')->latest('date')->take(5)->get()->map(fn ($w) => [
            'type' => 'withdrawal',
            'id' => $w->id,
            'date' => $w->date,
            'title' => 'Fund Withdrawal',
            'description' => $w->method,
            'amount_cents' => $w->amount_cents,
            'user' => $w->person->name,
        ]);

        $recentActivity = $recentInflows->concat($recentExpenses)->concat($recentWithdrawals)
            ->sortByDesc('date')
            ->take(10)
            ->values()
            ->map(function ($item) {
                return [
                    ...$item,
                    'date_human' => $item['date'] ? \Carbon\Carbon::parse($item['date'])->format('Y-m-d') : null,
                ];
            });

        // 4. Contact Balance Report (Simplified for Dashboard)
        $personBalances = Contact::all()->map(function ($contact) {
            $spent = ExpenseDetail::where('paid_by_person_id', $contact->id)->sum('amount_cents');
            $reimbursed = ExpenseDetail::where('paid_by_person_id', $contact->id)
                ->join('payment_lines', 'expense_details.id', '=', 'payment_lines.expense_detail_id')
                ->sum('payment_lines.amount_cents');
            $advances = CashAdvance::where('person_id', $contact->id)->sum('amount_cents');

            return [
                'id' => $contact->id,
                'name' => $contact->name,
                'balance_cents' => ($spent - $reimbursed) + $advances,
            ];
        });

        // 5. Cash Flow Trend (Last 6 Months)
        $months = collect([]);
        for ($i = 5; $i >= 0; $i--) {
            $months->push(now()->subMonths($i)->format('Y-m'));
        }

        $cashFlowData = $months->map(function ($month) {
            $inflow = SponsorInflow::where('date', 'like', "$month%")->sum('amount_cents');
            $outflow = ExpenseDetail::where('date', 'like', "$month%")->sum('amount_cents');

            return [
                'month' => \Carbon\Carbon::createFromFormat('Y-m', $month)->format('M'),
                'inflow' => $inflow / 100,
                'outflow' => $outflow / 100,
            ];
        });

        // 6. Action Items (Over Budget)
        // Fix: 'spent_cents' does not exist as column. Use aggregate or collection filter.
        $budgetLines = BudgetLine::withSum('details', 'amount_cents')->get();

        $overBudgetItems = $budgetLines->filter(function ($b) {
            return ($b->details_sum_amount_cents ?? 0) > $b->allocated_cents;
        })->count();

        // 7. Budget Health (Detailed) in Rupees
        $budgetHealth = $budgetLines->map(function ($b) {
            $allocated = $b->allocated_cents;
            $spent = $b->details_sum_amount_cents ?? 0;

            return [
                'name' => $b->name,
                'allocated' => $allocated / 100,
                'spent' => $spent / 100,
                'usage_pct' => $allocated > 0 ? round(($spent / $allocated) * 100, 1) : 0,
                'status' => $spent > $allocated ? 'danger' : ($spent > ($allocated * 0.8) ? 'warning' : 'success'),
            ];
        })->sortByDesc('spent')->values();

        // 8. Convert Summaries to Rupees
        return Inertia::render('Dashboard', [
            'metrics' => [
                'net_balance' => $netBalance / 100,
                'total_allocated' => $totalAllocated / 100,
                'total_spent' => $totalSpent / 100,
                'budget_usage_pct' => round($budgetUsagePercentage, 1),
                'total_inflows' => $totalSponsorInflows / 100,
                'total_reimbursed' => $totalReimbursed / 100,
                'over_budget_count' => $overBudgetItems,
            ],
            'categoryBreakdown' => $categoryBreakdown->map(fn ($c) => [
                'category' => $c['category'],
                'total' => $c['total_cents'] / 100,
                'percentage' => $c['percentage'],
            ]),
            'recentActivity' => $recentActivity->map(fn ($a) => [
                'type' => $a['type'],
                'title' => $a['title'], // Fixed: Access via array key since we converted to array in previous step
                'description' => $a['description'],
                'user' => $a['user'],
                'amount' => $a['amount_cents'] / 100,
                'date_human' => $a['date_human'],
            ]),
            'personBalances' => $personBalances->map(fn ($p) => [
                'id' => $p['id'],
                'name' => $p['name'],
                'balance' => $p['balance_cents'] / 100,
            ])->values(), // Ensure array
            'cashFlowData' => $cashFlowData,
            'budgetHealth' => $budgetHealth,
        ]);
    }
}

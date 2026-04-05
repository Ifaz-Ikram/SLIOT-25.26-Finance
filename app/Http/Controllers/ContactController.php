<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('Contacts/Index', [
            'contacts' => Contact::orderBy('name')->get(),
            'types' => Contact::getTypes(),
        ]);
    }

    /**
     * Show the form for creating a new contact.
     */
    public function create(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->canCreate()) {
            abort(403, 'You do not have permission to add contacts.');
        }

        // Calculate next code (e.g., CTC001)
        // Calculate next code (e.g., CTC001)
        $latestCode = Contact::query()
            ->select('contact_code')
            ->where('contact_code', 'LIKE', 'CTC%')
            ->orderByRaw('CAST(SUBSTR(contact_code, 4) AS INTEGER) DESC')
            ->value('contact_code');

        $nextCode = 'CTC001';
        if ($latestCode && preg_match('/CTC(\d+)/', $latestCode, $matches)) {
            $num = intval($matches[1]) + 1;
            $nextCode = 'CTC'.str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        // Safety check for collisions
        while (Contact::where('contact_code', $nextCode)->exists()) {
            $num++;
            $nextCode = 'CTC'.str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        return Inertia::render('Contacts/Create', [
            'types' => Contact::getTypes(),
            'suggestedCode' => $nextCode,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->canCreate()) {
            abort(403, 'You do not have permission to add contacts.');
        }

        $validated = $request->validate([
            'contact_code' => 'required|string|unique:contacts,contact_code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:member,vendor,external',
            'email' => 'nullable|email|max:255',
        ]);

        Contact::create($validated);

        return redirect()->route('contacts.index')->with('success', 'Contact created successfully.');
    }

    /**
     * Show the form for editing the specified contact.
     */
    public function edit(Contact $contact): Response
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->canEdit()) {
            abort(403, 'You do not have permission to edit contacts.');
        }

        return Inertia::render('Contacts/Edit', [
            'contact' => $contact,
            'types' => Contact::getTypes(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Contact $contact)
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->canEdit()) {
            abort(403, 'You do not have permission to edit contacts.');
        }

        $validated = $request->validate([
            'contact_code' => 'required|string|unique:contacts,contact_code,'.$contact->id,
            'name' => 'required|string|max:255',
            'type' => 'required|in:member,vendor,external',
            'email' => 'nullable|email|max:255',
        ]);

        $contact->update($validated);

        return redirect()->route('contacts.index')->with('success', 'Contact updated successfully.');
    }

    /**
     * Display the specified contact's financial ledger.
     */
    public function show(Contact $contact): Response
    {
        // Expenses they paid for (We owe them)
        $expenses = \App\Models\ExpenseDetail::with('expense')
            ->where('paid_by_person_id', $contact->id)
            ->get()
            ->map(fn ($item) => [
                'type' => 'expense_paid',
                'date' => $item->date,
                'description' => 'Paid: '.($item->expense->title ?? 'Unknown').($item->description ? ' ('.$item->description.')' : ''),
                'amount' => $item->amount_cents / 100,
                'is_claim' => true,
                'action_url' => route('expenses.show', $item->expense_id),
            ]);

        // Cash Advances they received (They owe us)
        $advances = \App\Models\CashAdvance::where('person_id', $contact->id)
            ->get()
            ->map(fn ($item) => [
                'type' => 'advance_received',
                'date' => $item->date,
                'description' => 'Fund Withdrawal: '.($item->notes ?? 'Cash Advance').' ('.$item->method.') - '.$item->advance_ref,
                'amount' => $item->amount_cents / 100,
                'is_claim' => false,
                'action_url' => route('cash-advances.show', $item->id),
            ]);

        // Internal Reimbursements GIVEN by them
        $transfersOut = \App\Models\InternalReimbursement::with('toPerson')
            ->where('from_person_id', $contact->id)
            ->get()
            ->map(fn ($item) => [
                'type' => 'transfer_out',
                'date' => $item->date,
                'description' => 'P2P Sent: To '.($item->toPerson->name ?? 'Unknown').($item->notes ? ' - '.$item->notes : '').' ['.$item->reimbursement_code.']',
                'amount' => $item->amount_cents / 100,
                'is_claim' => true,
                'action_url' => route('internal-reimbursements.edit', $item->id),
            ]);

        // Internal Reimbursements RECEIVED by them
        $transfersIn = \App\Models\InternalReimbursement::with('fromPerson')
            ->where('to_person_id', $contact->id)
            ->get()
            ->map(fn ($item) => [
                'type' => 'transfer_in',
                'date' => $item->date,
                'description' => 'P2P Received: From '.($item->fromPerson->name ?? 'Unknown').($item->notes ? ' - '.$item->notes : '').' ['.$item->reimbursement_code.']',
                'amount' => $item->amount_cents / 100,
                'is_claim' => false,
                'action_url' => route('internal-reimbursements.show', $item->id),
            ]);

        // Expense Settlements PAID by them (personal funds)
        $paymentsMade = \App\Models\Payment::with(['lines' => function($query) use ($contact) {
                $query->whereHas('expenseDetail', function($q) use ($contact) {
                    $q->where('paid_by_person_id', '!=', $contact->id);
                });
            }, 'lines.expenseDetail.paidBy'])
            ->where('paid_from_person_id', $contact->id)
            ->whereHas('lines.expenseDetail', function($query) use ($contact) {
                $query->where('paid_by_person_id', '!=', $contact->id);
            })
            ->get()
            ->map(function ($payment) {
                $paidToNames = $payment->lines
                    ->map(fn ($line) => $line->expenseDetail?->paidBy?->name ?? 'Unknown')
                    ->unique()
                    ->values();

                $displayPaidTo = 'Unknown';
                if ($paidToNames->count() === 1) {
                    $displayPaidTo = $paidToNames->first();
                } elseif ($paidToNames->count() > 1) {
                    $displayPaidTo = $paidToNames->first().' + '.($paidToNames->count() - 1).' others';
                }

                return [
                    'type' => 'payment_made',
                    'date' => $payment->date,
                    'description' => 'Settlement Paid: To '.$displayPaidTo.' ('.$payment->method.') - '.$payment->payment_ref.($payment->notes ? ' ['.$payment->notes.']' : ''),
                    'amount' => $payment->lines->sum('amount_cents') / 100,
                    'is_claim' => true,
                    'action_url' => route('payments.show', $payment->id),
                ];
            });

        // Fund Payments RECEIVED
        $paymentsReceived = \App\Models\PaymentLine::join('expense_details', 'payment_lines.expense_detail_id', '=', 'expense_details.id')
            ->join('payments', 'payment_lines.payment_id', '=', 'payments.id')
            ->where('expense_details.paid_by_person_id', $contact->id)
            ->where('payments.paid_from_person_id', '!=', $contact->id)
            ->select('payments.date', 'payments.method', 'payments.payment_ref', 'payments.notes', 'payment_lines.amount_cents', 'payment_lines.id', 'payments.id as payment_id')
            ->get()
            ->map(fn ($item) => [
                'type' => 'payment_received',
                'date' => $item->date,
                'description' => 'Settlement Received: via '.$item->method.' - '.$item->payment_ref.($item->notes ? ' ['.$item->notes.']' : ''),
                'amount' => $item->amount_cents / 100,
                'is_claim' => false,
                'action_url' => route('payments.show', $item->payment_id),
            ]);

        // Merge and Sort
        $history = $expenses
            ->concat($advances)
            ->concat($transfersOut)
            ->concat($transfersIn)
            ->concat($paymentsMade)
            ->concat($paymentsReceived)
            ->sortByDesc('date')
            ->values()
            ->map(function ($item) {
                return [
                    ...$item,
                    'date_human' => \Carbon\Carbon::parse($item['date'])->format('Y-m-d'),
                ];
            });

        // Calculate totals
        $totalClaims = $expenses->sum('amount') + $transfersOut->sum('amount') + $paymentsMade->sum('amount');
        $totalReceived = $advances->sum('amount') + $transfersIn->sum('amount') + $paymentsReceived->sum('amount');
        $netBalance = $totalClaims - $totalReceived;

        return Inertia::render('Contacts/Show', [
            'contact' => $contact,
            'history' => $history,
            'stats' => [
                'total_claims' => $totalClaims,
                'total_received' => $totalReceived,
                'net_balance' => $netBalance,
            ],
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Contact $contact)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->canDelete(), 403, 'You do not have permission to delete records.');

        $hasExpenseDetails = $contact->expenseDetails()->exists();
        $hasPayments = $contact->payments()->exists();
        $hasCashAdvances = $contact->cashAdvances()->exists();

        if ($hasExpenseDetails || $hasPayments || $hasCashAdvances) {
            $linkedRecords = [];
            if ($hasExpenseDetails) {
                $linkedRecords[] = 'expense claims';
            }
            if ($hasPayments) {
                $linkedRecords[] = 'payments';
            }
            if ($hasCashAdvances) {
                $linkedRecords[] = 'fund withdrawals';
            }

            return redirect()->back()->with(
                'error',
                'Cannot delete this contact. They have linked '.implode(', ', $linkedRecords).'. Please remove or reassign those records first.'
            );
        }

        $contact->delete();

        return redirect()->back()->with('success', 'Contact deleted successfully.');
    }

    /**
     * Display financial summary for all contacts.
     */
    public function summary(): Response
    {
        $contacts = Contact::orderBy('name')->get()->map(function ($contact) {
            $expensesPaid = \App\Models\ExpenseDetail::where('paid_by_person_id', $contact->id)->sum('amount_cents');
            $reimbursementsMade = \App\Models\InternalReimbursement::where('from_person_id', $contact->id)->sum('amount_cents');

            $paymentsMadeCents = \Illuminate\Support\Facades\DB::table('payment_lines')
                ->join('payments', 'payment_lines.payment_id', '=', 'payments.id')
                ->join('expense_details', 'payment_lines.expense_detail_id', '=', 'expense_details.id')
                ->where('payments.paid_from_person_id', $contact->id)
                ->where('expense_details.paid_by_person_id', '!=', $contact->id)
                ->sum('payment_lines.amount_cents');

            $totalClaimsCents = (int) $expensesPaid + (int) $reimbursementsMade + (int) $paymentsMadeCents;

            $advancesReceived = \App\Models\CashAdvance::where('person_id', $contact->id)->sum('amount_cents');
            $reimbursementsReceived = \App\Models\InternalReimbursement::where('to_person_id', $contact->id)->sum('amount_cents');

            $fundPaymentsReceived = \Illuminate\Support\Facades\DB::table('payment_lines')
                ->join('expense_details', 'payment_lines.expense_detail_id', '=', 'expense_details.id')
                ->join('payments', 'payment_lines.payment_id', '=', 'payments.id')
                ->where('expense_details.paid_by_person_id', $contact->id)
                ->where('payments.paid_from_person_id', '!=', $contact->id)
                ->sum('payment_lines.amount_cents');

            $totalReceivedCents = (int) $advancesReceived + (int) $reimbursementsReceived + (int) $fundPaymentsReceived;

            $netBalanceCents = $totalClaimsCents - $totalReceivedCents;

            return [
                'id' => $contact->id,
                'contact_code' => $contact->contact_code,
                'name' => $contact->name,
                'type' => $contact->type,
                'total_claims' => $totalClaimsCents / 100,
                'total_received' => $totalReceivedCents / 100,
                'net_balance' => $netBalanceCents / 100,
            ];
        });

        return Inertia::render('Contacts/Summary', [
            'contacts' => $contacts,
        ]);
    }
}

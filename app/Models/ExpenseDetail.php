<?php

namespace App\Models;

use App\Models\Traits\HasMoneyAccessors;
use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseDetail extends Model
{
    use HasMoneyAccessors;
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'expense_id',
        'budget_line_id',
        'detail_code',
        'date',
        'description',
        'amount_cents',
        'paid_by_person_id',
        'vendor_name',
        'vendor_payment_method',
        'notes',
        'receipt_drive_file_id',
        'receipt_drive_folder_id',
    ];

    protected $casts = [
        'date' => 'date',
        'amount_cents' => 'integer',
    ];

    /**
     * Get formatted amount.
     */
    public function getAmountFormattedAttribute(): string
    {
        return $this->formatMoney($this->amount_cents);
    }

    /**
     * Get the expense that owns the detail.
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /**
     * Get the contact (person) who paid.
     */
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'paid_by_person_id');
    }

    /**
     * Get the budget line this detail belongs to.
     */
    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(BudgetLine::class);
    }

    /**
     * Get payment line allocations for this detail.
     */
    public function paymentLines(): HasMany
    {
        return $this->hasMany(PaymentLine::class);
    }

    /**
     * Compute total paid against this detail.
     */
    public function getTotalPaidCentsAttribute(): int
    {
        return $this->paymentLines()->sum('amount_cents');
    }

    /**
     * Get remaining unpaid amount for this detail.
     */
    public function getRemainingCentsAttribute(): int
    {
        return $this->amount_cents - $this->total_paid_cents;
    }

    /**
     * Check if this detail is fully paid.
     */
    public function getIsPaidAttribute(): bool
    {
        return $this->remaining_cents <= 0;
    }
}

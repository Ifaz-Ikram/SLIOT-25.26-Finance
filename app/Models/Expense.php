<?php

namespace App\Models;

use App\Models\Traits\HasMoneyAccessors;
use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    use HasMoneyAccessors;
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'expense_code',
        'category',
        'title',
        'description',
        'expected_cents',
        'finalised_cents',
        'status',
    ];

    protected $casts = [
        'expected_cents' => 'integer',
        'finalised_cents' => 'integer',
        'status' => 'string',
    ];

    /**
     * Get formatted expected amount.
     */
    public function getExpectedFormattedAttribute(): string
    {
        return $this->formatMoney($this->expected_cents);
    }

    /**
     * Get formatted finalised amount.
     */
    public function getFinalisedFormattedAttribute(): string
    {
        return $this->formatMoney($this->finalised_cents);
    }

    /**
     * Get expense details.
     */
    public function details(): HasMany
    {
        return $this->hasMany(ExpenseDetail::class);
    }

    /**
     * Get budget lines associated via details.
     */
    public function budgetLines()
    {
        return $this->hasManyThrough(BudgetLine::class, ExpenseDetail::class, 'expense_id', 'id', 'id', 'budget_line_id')->distinct();
    }

    /**
     * Get associated files.
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ExpenseFile::class);
    }

    /**
     * Compute total from details (source of truth).
     */
    public function getTotalCentsAttribute(): int
    {
        return $this->details()->sum('amount_cents');
    }

    /**
     * Get formatted total from details.
     */
    public function getTotalFormattedAttribute(): string
    {
        return $this->formatMoney($this->total_cents);
    }

    /**
     * Compute total paid amount from payment allocations.
     */
    public function getTotalPaidCentsAttribute(): int
    {
        return $this->details()
            ->with('paymentLines')
            ->get()
            ->flatMap(fn ($detail) => $detail->paymentLines)
            ->sum('amount_cents');
    }

    /**
     * Get remaining unpaid amount.
     */
    public function getRemainingCentsAttribute(): int
    {
        return $this->total_cents - $this->total_paid_cents;
    }

    /**
     * Update status based on payments.
     * Logic:
     * - If fully paid (total_paid >= total_spent), set to 'done' (if currently 'ongoing' or 'draft').
     * - If partially paid (total_paid > 0), set to 'ongoing' (if currently 'draft').
     * - Does NOT automatically close (that's an admin action) or revert to draft.
     */
    public function updateStatusFromPayments(): void
    {
        $totalPaid = $this->total_paid_cents;
        $totalSpent = $this->total_cents;

        // Only update if we have spent something
        if ($totalSpent > 0) {
            if ($totalPaid >= $totalSpent) {
                // Case: Fully Paid
                // Promote Draft/Ongoing -> Done
                if (in_array($this->status, ['draft', 'ongoing'])) {
                    $this->update(['status' => 'done']);
                }
            } else {
                // Case: Not Fully Paid
                if ($this->status === 'done') {
                    // Revert Done -> Ongoing (if partially paid) or Draft (if unpaid? let's stick to Ongoing for safety or checks)
                    // Actually if it was Done, it implies work was finished. Reverting to Ongoing seems correct if payment is revoked.
                    $this->update(['status' => 'ongoing']);
                } elseif ($this->status === 'draft' && $totalPaid > 0) {
                    // Promote Draft -> Ongoing (Partially Paid)
                    $this->update(['status' => 'ongoing']);
                }
            }
        }
    }
}

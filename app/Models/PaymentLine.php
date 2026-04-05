<?php

namespace App\Models;

use App\Models\Traits\HasMoneyAccessors;
use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentLine extends Model
{
    use HasMoneyAccessors;
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'payment_id',
        'expense_detail_id',
        'amount_cents',
    ];

    protected $casts = [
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
     * Get the payment this line belongs to.
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * Get the expense detail this payment is allocated to.
     */
    public function expenseDetail(): BelongsTo
    {
        return $this->belongsTo(ExpenseDetail::class);
    }
}

<?php

namespace App\Models;

use App\Models\Traits\HasMoneyAccessors;
use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetLine extends Model
{
    use HasMoneyAccessors;
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'code',
        'category',
        'name',
        'phase_id',
        'allocated_cents',
        'notes',
        'status',
    ];

    protected $casts = [
        'allocated_cents' => 'integer',
        'phase_id' => 'integer',
    ];

    /**
     * Money fields for accessor generation.
     */
    protected array $moneyFields = ['allocated_cents'];

    /**
     * Get formatted allocated amount (e.g., "Rs1,234.56").
     */
    public function getAllocatedFormattedAttribute(): string
    {
        return $this->formatMoney($this->allocated_cents);
    }

    /**
     * Get expense details linked to this budget line.
     */
    public function details(): HasMany
    {
        return $this->hasMany(ExpenseDetail::class);
    }

    /**
     * Get the phase that owns this budget line.
     */
    public function phase()
    {
        return $this->belongsTo(Phase::class);
    }

    /**
     * Get the total spent (sum of all expense details) in cents.
     */
    public function getTotalSpentCentsAttribute(): int
    {
        return $this->details()->sum('amount_cents');
    }

    /**
     * Get the remaining budget in cents.
     */
    public function getRemainingCentsAttribute(): int
    {
        return $this->allocated_cents - $this->total_spent_cents;
    }
}

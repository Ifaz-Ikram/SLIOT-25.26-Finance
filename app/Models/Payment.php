<?php

namespace App\Models;

use App\Models\Traits\HasMoneyAccessors;
use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasMoneyAccessors;
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'payment_ref',
        'date',
        'paid_from_person_id',
        'method',
        'proof_drive_file_id',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'method' => 'string',
    ];

    public function files(): HasMany
    {
        return $this->hasMany(PaymentFile::class);
    }

    /**
     * Get the contact who made the payment (reimburser).
     */
    public function paidFrom(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'paid_from_person_id');
    }

    /**
     * Get payment line allocations.
     */
    public function lines(): HasMany
    {
        return $this->hasMany(PaymentLine::class);
    }

    /**
     * Compute total payment amount from lines.
     */
    public function getTotalCentsAttribute(): int
    {
        return $this->lines()->sum('amount_cents');
    }

    /**
     * Get formatted total.
     */
    public function getTotalFormattedAttribute(): string
    {
        return $this->formatMoney($this->total_cents);
    }
}

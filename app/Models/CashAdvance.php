<?php

namespace App\Models;

use App\Models\Traits\HasMoneyAccessors;
use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashAdvance extends Model
{
    use HasMoneyAccessors;
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'advance_ref',
        'person_id',
        'date',
        'amount_cents',
        'method',
        'proof_drive_file_id',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'amount_cents' => 'integer',
        'method' => 'string',
    ];

    /**
     * Get formatted amount.
     */
    public function getAmountFormattedAttribute(): string
    {
        return $this->formatMoney($this->amount_cents);
    }

    /**
     * Get the contact who received the advance.
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get associated files.
     */
    public function files()
    {
        return $this->hasMany(CashAdvanceFile::class);
    }
}

<?php

namespace App\Models;

use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SponsorInflow extends Model
{
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'inflow_code',
        'date',
        'amount_cents',
        'reference',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function files(): HasMany
    {
        return $this->hasMany(SponsorInflowFile::class);
    }

    public function getAmountAttribute(): float
    {
        return $this->amount_cents / 100;
    }
}

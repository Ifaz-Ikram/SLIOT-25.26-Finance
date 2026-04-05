<?php

namespace App\Models;

use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternalReimbursement extends Model
{
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'reimbursement_code',
        'expense_detail_id',
        'from_person_id',
        'to_person_id',
        'amount_cents',
        'date',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function expenseDetail(): BelongsTo
    {
        return $this->belongsTo(ExpenseDetail::class);
    }

    public function fromPerson(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'from_person_id');
    }

    public function toPerson(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'to_person_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(InternalReimbursementFile::class);
    }

    public function getAmountAttribute(): float
    {
        return $this->amount_cents / 100;
    }
}

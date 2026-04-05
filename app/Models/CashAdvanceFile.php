<?php

namespace App\Models;

use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashAdvanceFile extends Model
{
    use SyncsToSheets;

    protected $fillable = [
        'cash_advance_id',
        'file_id',
        'folder_id',
        'file_name',
        'mime_type',
    ];

    public function cashAdvance(): BelongsTo
    {
        return $this->belongsTo(CashAdvance::class);
    }
}

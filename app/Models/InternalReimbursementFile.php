<?php

namespace App\Models;

use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalReimbursementFile extends Model
{
    use SyncsToSheets;

    protected $fillable = [
        'internal_reimbursement_id',
        'drive_file_id',
        'drive_folder_id',
        'file_name',
        'mime_type',
    ];

    public function internalReimbursement(): BelongsTo
    {
        return $this->belongsTo(InternalReimbursement::class);
    }
}

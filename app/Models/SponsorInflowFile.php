<?php

namespace App\Models;

use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsorInflowFile extends Model
{
    use SyncsToSheets;

    protected $fillable = [
        'sponsor_inflow_id',
        'drive_file_id',
        'drive_folder_id',
        'file_name',
        'mime_type',
    ];

    public function sponsorInflow(): BelongsTo
    {
        return $this->belongsTo(SponsorInflow::class);
    }
}

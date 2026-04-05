<?php

namespace App\Models;

use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;

class PaymentFile extends Model
{
    use SyncsToSheets;

    protected $fillable = [
        'payment_id',
        'file_id',
        'folder_id',
        'file_name',
        'mime_type',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}

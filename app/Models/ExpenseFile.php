<?php

namespace App\Models;

use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;

class ExpenseFile extends Model
{
    use SyncsToSheets;

    protected $fillable = [
        'expense_id',
        'file_id',
        'folder_id',
        'file_name',
        'mime_type',
        'budget_line_shortcuts_at',
    ];

    protected $casts = [
        'budget_line_shortcuts_at' => 'datetime',
    ];

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }
}

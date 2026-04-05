<?php

namespace App\Models;

use App\Observers\LogsActivity;
use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    use LogsActivity;
    use SyncsToSheets;

    protected $fillable = [
        'contact_code',
        'name',
        'type',
        'email',
        'user_id',
    ];

    protected $casts = [
        'type' => 'string',
    ];

    /**
     * Contact types.
     */
    const TYPE_VENDOR = 'vendor';

    const TYPE_EXTERNAL = 'external';

    const TYPE_MEMBER = 'member';

    /**
     * Get the user linked to this contact (if any).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get expense details where this contact paid.
     */
    public function expenseDetails(): HasMany
    {
        return $this->hasMany(ExpenseDetail::class, 'paid_by_person_id');
    }

    /**
     * Get payments made from this contact (reimburser).
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'paid_from_person_id');
    }

    /**
     * Get cash advances for this contact.
     */
    public function cashAdvances(): HasMany
    {
        return $this->hasMany(CashAdvance::class, 'person_id');
    }

    /**
     * Get all available contact types.
     */
    public static function getTypes(): array
    {
        return [
            ['value' => self::TYPE_MEMBER, 'label' => 'Member'],
            ['value' => self::TYPE_VENDOR, 'label' => 'Vendor'],
            ['value' => self::TYPE_EXTERNAL, 'label' => 'External'],
        ];
    }
}

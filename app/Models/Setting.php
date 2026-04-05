<?php

namespace App\Models;

use App\Observers\SyncsToSheets;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use SyncsToSheets;

    protected $fillable = [
        'drive_root_folder_id',
        'sheets_export_spreadsheet_id',
        'google_access_token',
        'google_refresh_token',
        'google_token_created',
        'google_token_expires_in',
    ];

    /**
     * Get the singleton instance of settings.
     * Creates one if it doesn't exist.
     */
    public static function instance(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }

    /**
     * Get a setting value.
     */
    public static function getValue(string $key): ?string
    {
        $setting = static::instance();

        return $setting->$key ?? null;
    }

    /**
     * Set a setting value.
     */
    public static function setValue(string $key, ?string $value): void
    {
        $setting = static::instance();
        $setting->$key = $value;
        $setting->save();
    }
}

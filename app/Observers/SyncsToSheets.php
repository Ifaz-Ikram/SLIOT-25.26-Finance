<?php

namespace App\Observers;

use App\Services\SheetsSyncService;
use Illuminate\Database\Eloquent\Model;

trait SyncsToSheets
{
    public static function bootSyncsToSheets(): void
    {
        $queueSync = static function (Model $model): void {
            app(SheetsSyncService::class)->queueSync();
        };

        static::saved($queueSync);
        static::deleted($queueSync);
    }
}

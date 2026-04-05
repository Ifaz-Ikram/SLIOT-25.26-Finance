<?php

namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function (Model $model) {
            ActivityLog::logChanges('Created', $model, [], $model->getAttributes());
        });

        static::updated(function (Model $model) {
            $dirty = $model->getDirty();
            $original = array_intersect_key($model->getOriginal(), $dirty);

            if (! empty($dirty)) {
                ActivityLog::logChanges('Updated', $model, $original, $dirty);
            }
        });

        static::deleted(function (Model $model) {
            ActivityLog::logChanges('Deleted', $model, $model->getOriginal(), []);
        });
    }
}

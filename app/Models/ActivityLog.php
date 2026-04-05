<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'log_name',
        'description',
        'subject_type',
        'subject_id',
        'causer_type',
        'causer_id',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    /**
     * The subject of the activity.
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The user who caused the activity.
     */
    public function causer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Log an activity.
     */
    public static function log(
        string $description,
        ?Model $subject = null,
        ?array $properties = null,
        string $logName = 'default'
    ): self {
        $user = auth()->user();

        return static::create([
            'log_name' => $logName,
            'description' => $description,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->getKey(),
            'causer_type' => $user ? get_class($user) : null,
            'causer_id' => $user?->getKey(),
            'properties' => $properties,
        ]);
    }

    /**
     * Log with old and new values.
     */
    public static function logChanges(
        string $action,
        Model $subject,
        array $oldValues = [],
        array $newValues = []
    ): self {
        $properties = [];

        if (! empty($oldValues)) {
            $properties['old'] = $oldValues;
        }
        if (! empty($newValues)) {
            $properties['new'] = $newValues;
        }

        $modelName = class_basename($subject);
        $description = "{$action} {$modelName}";

        return static::log($description, $subject, $properties, 'audit');
    }
}

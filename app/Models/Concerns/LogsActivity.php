<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            ActivityLog::record(ActivityLog::ACTION_CREATED, $model);
        });

        static::updated(function ($model) {
            $changes = [];

            foreach ($model->getChanges() as $key => $new) {
                if ($key === 'updated_at') {
                    continue;
                }

                $changes[$key] = [
                    'lama' => $model->getOriginal($key),
                    'baru' => $new,
                ];
            }

            if ($changes !== []) {
                ActivityLog::record(ActivityLog::ACTION_UPDATED, $model, $changes);
            }
        });

        static::deleted(function ($model) {
            ActivityLog::record(ActivityLog::ACTION_DELETED, $model);
        });
    }
}

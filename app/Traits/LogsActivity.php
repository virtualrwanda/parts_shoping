<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait LogsActivity
{
    protected static function bootLogsActivity()
    {
        static::created(function ($model) {
            $model->logActivity('created', 'Created new ' . class_basename($model));
        });

        static::updated(function ($model) {
            $changed = $model->getDirty();
            $original = $model->getOriginal();

            // Filter out timestamps
            unset($changed['updated_at']);
            unset($changed['created_at']);

            if (!empty($changed)) {
                $changes = [];
                foreach ($changed as $key => $value) {
                    $changes[$key] = [
                        'old' => $original[$key] ?? null,
                        'new' => $value
                    ];
                }

                $description = 'Updated ' . class_basename($model) . ': ' . implode(', ', array_keys($changed));
                $model->logActivity('updated', $description, $original, $changed, $changes);
            }
        });

        static::deleted(function ($model) {
            $model->logActivity('deleted', 'Deleted ' . class_basename($model) . ' (ID: ' . $model->id . ')');
        });
    }

    public function logActivity($action, $description = null, $oldValues = null, $newValues = null, $changes = null)
    {
        $userId = Auth::id();
        
        // Don't log if no user (for seeding, etc.)
        if (!$userId) {
            return;
        }

        ActivityLog::create([
            'user_id' => $userId,
            'action' => $action,
            'model_type' => get_class($this),
            'model_id' => $this->id,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'changes' => $changes,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    public function activityLogs()
    {
        return $this->morphMany(ActivityLog::class, 'model');
    }

    public function getLatestActivityAttribute()
    {
        return $this->activityLogs()->latest()->first();
    }

    public function getCreatedByAttribute()
    {
        $log = $this->activityLogs()->where('action', 'created')->first();
        return $log ? $log->user : null;
    }
}
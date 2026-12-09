---
title: Customizing actions
weight: 7
---

The package uses action classes for its core operations. You can extend these to customize behavior.

## Available actions

### LogActivityAction

Called every time an activity is logged. Handles description placeholder replacement, transforming changes, calling `beforeActivityLogged()` on the subject, and saving the activity to the database.

### CleanActivityLogAction

Called by the `activitylog:clean` command. Handles deleting old activity records.

## Overriding an action

Create a class that extends the original action and override the protected methods you want to customize:

```php
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Actions\LogActivityAction;

class CustomLogActivityAction extends LogActivityAction
{
    protected function save(Model $activity): void
    {
        // Example: queue the insert instead of saving synchronously
        if ($activity->usesTimestamps()) {
            $activity->updateTimestamps();
        }

        $model = $activity::class;
        $connection = $activity->getConnectionName();
        $attributes = $activity->getAttributes();

        dispatch(fn () => $model::on($connection)->insert($attributes));
    }
}
```

Don't capture `$activity` itself in the closure. Laravel restores models captured by queued closures from the database using their keys. An unsaved activity has no database row to restore, so Laravel discards the job and the activity is lost. Pass the model class, connection name, and raw attributes instead, as above. `updateTimestamps()` is called first when timestamps are enabled because `insert()` doesn't set them for you.

Use an asynchronous queue connection to move the insert to a worker. This override bypasses the activity buffer and Eloquent's saving and creating events. The activity returned by `log()` remains unsaved and has no generated ID, even after the worker inserts the row.

Then register it in the config:

```php
// config/activitylog.php
'actions' => [
    'log_activity' => \App\Actions\CustomLogActivityAction::class,
    'clean_log' => \Spatie\Activitylog\Actions\CleanActivityLogAction::class,
],
```

## Manipulating changes

To modify the changes array before it's saved (e.g. removing sensitive fields), override `transformChanges()`:

```php
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Spatie\Activitylog\Actions\LogActivityAction;

class RedactPasswordAction extends LogActivityAction
{
    protected function transformChanges(Model $activity): void
    {
        $changes = $activity->attribute_changes?->toArray() ?? [];

        Arr::forget($changes, ['attributes.password', 'old.password']);

        $activity->attribute_changes = collect($changes);
    }
}
```

## Overridable methods

### LogActivityAction

| Method | Description |
|--------|-------------|
| `resolveDescription($activity, $description)` | Resolves placeholders like `:subject.name` in the description |
| `transformChanges($activity)` | Modify the changes array before saving (default: no-op) |
| `beforeActivityLogged($activity)` | Calls `beforeActivityLogged()` on the subject model if it exists |
| `save($activity)` | Saves the activity to the database, or adds it to the buffer when [buffering](/docs/laravel-activitylog/v5/advanced-usage/buffering) is enabled |
| `deferUntilAfterCommit($activity)` | Schedules the save for after the subject's database transaction commits, and returns `true` when it did. Returns `false` when the activity can be saved right away |
| `shouldBuffer()` | Whether activities are buffered (reads `activitylog.buffer.enabled`) |
| `replacePlaceholders($description, $activity)` | Performs the actual placeholder replacement |

### CleanActivityLogAction

| Method | Description |
|--------|-------------|
| `getCutOffDate($maxAgeInDays)` | Calculates the date before which records should be deleted |
| `deleteOldActivities($cutOffDate, $logName)` | Performs the actual deletion query |

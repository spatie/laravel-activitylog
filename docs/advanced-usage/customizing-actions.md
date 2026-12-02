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
        $activity->updateTimestamps();

        $model = $activity::class;
        $attributes = $activity->getAttributes();

        dispatch(fn () => $model::query()->insert($attributes));
    }
}
```

Don't capture `$activity` itself in the closure. It hasn't been saved yet, so it has no key, and Laravel restores models that a queued closure captured by their key. The job is then discarded without an error and the activity is lost. Pass the model class and its attributes instead, as above. `updateTimestamps()` is called first because `insert()` doesn't set the timestamps for you. As with [buffering](/docs/laravel-activitylog/v5/advanced-usage/buffering), the activity has no ID until the queued insert has run.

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

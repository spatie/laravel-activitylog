---
title: Log Options
weight: 10
---

Customization of how your models will be logged is controlled by implementing `getActivitylogOptions()`. This method is optional. If not implemented, the package uses sensible defaults (logs events but no attribute changes).

The most basic example of an Activity logged model is:

```php
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class YourModel extends Model
{
    use LogsActivity;
}
```

To customize what gets logged, override `getActivitylogOptions()`:

```php
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class YourModel extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
        ->logFillable()
        ->logOnlyDirty();
    }
}
```

The call to `LogOptions::defaults()` yields the following default options:

```php
public ?string $logName = null;

public bool $logEmptyChanges = true;

public bool $logFillable = false;

public bool $logOnlyDirty = false;

public bool $logOnlyDirtyTranslations = false;

public bool $logUnguarded = false;

public array $logAttributes = [];

public array $logExceptAttributes = [];

public array $dontLogIfAttributesChangedOnly = [];

public array $attributeRawValues = [];

public ?Closure $descriptionForEvent = null;
```

## Options methods

### defaults

```php
/**
 * Start configuring model with the default options.
 */
public static function defaults(): LogOptions;
```

### logAll

This method is equivalent to `->logOnly(['*'])`.

```php
/**
 * Log all attributes on the model.
 */
public function logAll(): LogOptions;
```

### logUnguarded

```php
/**
 * Log changes to all attributes that are not listed in $guarded.
 */
public function logUnguarded(): LogOptions;
```

This can be combined with `->logFillable()` or `->logOnly()`. The final set of logged attributes is the union of all sources.

### logFillable

```php
/**
 * Log changes to all the $fillable attributes of the model.
 */
public function logFillable(): LogOptions;
```

This can be combined with `->logUnguarded()` or `->logOnly()`. The final set of logged attributes is the union of all sources.

### dontLogFillable

```php
/**
 * Stop logging $fillable attributes of the model.
 */
public function dontLogFillable(): LogOptions;
```

### logOnlyDirty

```php
/**
 * Log changes that have actually changed after the update.
 */
public function logOnlyDirty(): LogOptions;
```

### logOnlyDirtyTranslations

```php
/**
 * Like logOnlyDirty(), but also limits translatable attributes to the locales
 * that changed.
 */
public function logOnlyDirtyTranslations(): LogOptions;
```

This only affects models that use the `LogsTranslatableActivity` trait. See [logging translatable models](/docs/laravel-activitylog/v5/advanced-usage/logging-translatable-models#content-logging-only-the-translations-that-changed).

### logOnly

```php
/**
 * Only log changes to these specific attributes.
 */
public function logOnly(array $attributes): LogOptions;
```

### logExcept

Convenient method for excluding specific attributes from logging.

```php
/**
 * Exclude these attributes from being logged.
 */
public function logExcept(array $attributes): LogOptions;
```

### dontLogIfAttributesChangedOnly

```php
/**
 * Don't trigger an activity if only these attributes changed.
 */
public function dontLogIfAttributesChangedOnly(array $attributes): LogOptions;
```

### dontLogEmptyChanges

```php
/**
 * Don't store empty logs. Empty logs can occur when you're tracking
 * specific attributes but none of them actually changed.
 */
public function dontLogEmptyChanges(): LogOptions;
```

### logEmptyChanges

```php
/**
 * Allow storing empty logs.
 */
public function logEmptyChanges(): LogOptions;
```

### useLogName

```php
/**
 * Customize log name.
 */
public function useLogName(BackedEnum|string|null $logName): LogOptions;
```

### useAttributeRawValues

```php
/**
 * Read these attributes directly from the model's raw attributes, bypassing accessors and casts.
 */
public function useAttributeRawValues(array $attributes): LogOptions;
```

The package still applies its normal date formatting before storing the changes.

### setDescriptionForEvent

```php
/**
 * Customize log description using callback.
 */
public function setDescriptionForEvent(Closure $callback): LogOptions;
```

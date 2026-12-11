<?php

use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\HasTranslatableActivity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Models\Concerns\LogsTranslatableActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Test\Models\Article;
use Spatie\Activitylog\Test\Models\TranslatableArticle;
use Spatie\Translatable\HasTranslations;

beforeEach(function () {
    TranslatableArticle::$logOptions = null;

    $this->assertCount(0, Activity::all());
});

it('logs all translations of a translatable attribute when creating a model', function () {
    TranslatableArticle::create([
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
        'status' => 'draft',
    ]);

    $expectedChanges = [
        'attributes' => [
            'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
            'text' => [],
            'status' => 'draft',
        ],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('logs the old and new translations when updating a model', function () {
    $article = TranslatableArticle::create([
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
        'status' => 'draft',
    ]);

    $article->setTranslation('name', 'nl', 'Nieuwe naam');
    $article->status = 'published';
    $article->save();

    $expectedChanges = [
        'attributes' => [
            'name' => ['en' => 'English name', 'nl' => 'Nieuwe naam'],
            'text' => [],
            'status' => 'published',
        ],
        'old' => [
            'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
            'text' => [],
            'status' => 'draft',
        ],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('logs a translation that changed in another locale than the current one', function () {
    TranslatableArticle::$logOptions = LogOptions::defaults()
        ->logOnly(['name', 'text'])
        ->logOnlyDirty()
        ->dontLogEmptyChanges();

    $article = TranslatableArticle::create([
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
        'text' => ['en' => 'English text'],
    ]);

    app()->setLocale('en');

    $article->setTranslation('name', 'nl', 'Nieuwe naam');
    $article->save();

    $expectedChanges = [
        'attributes' => [
            'name' => ['en' => 'English name', 'nl' => 'Nieuwe naam'],
        ],
        'old' => [
            'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
        ],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('logs an added translation', function () {
    TranslatableArticle::$logOptions = LogOptions::defaults()
        ->logOnly(['name'])
        ->logOnlyDirty();

    $article = TranslatableArticle::create(['name' => ['en' => 'English name']]);

    $article->setTranslation('name', 'nl', 'Nederlandse naam');
    $article->save();

    $expectedChanges = [
        'attributes' => [
            'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
        ],
        'old' => [
            'name' => ['en' => 'English name'],
        ],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('logs all translations when deleting a model', function () {
    $article = TranslatableArticle::create([
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
    ]);

    $article->delete();

    $expectedChanges = [
        'old' => [
            'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
            'text' => [],
            'status' => null,
        ],
    ];

    $this->assertEquals('deleted', $this->getLastActivity()->event);
    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('logs the raw value of a translatable attribute when raw values are requested', function () {
    TranslatableArticle::$logOptions = LogOptions::defaults()
        ->logOnly(['name'])
        ->useAttributeRawValues(['name']);

    TranslatableArticle::create([
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
    ]);

    $expectedChanges = [
        'attributes' => [
            'name' => json_encode(['en' => 'English name', 'nl' => 'Nederlandse naam']),
        ],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('behaves like the regular trait on a model without translations', function () {
    $articleClass = new class extends Article
    {
        use LogsTranslatableActivity;

        public function getActivitylogOptions(): LogOptions
        {
            return LogOptions::defaults()->logOnly(['name', 'text']);
        }
    };

    $articleClass::create(['name' => 'my name']);

    $expectedChanges = [
        'attributes' => [
            'name' => 'my name',
            'text' => null,
        ],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('can both cause and log activity with the has translatable activity trait', function () {
    $modelClass = new class extends Article
    {
        use HasTranslatableActivity;
        use HasTranslations;

        public array $translatable = ['text'];

        public function getActivitylogOptions(): LogOptions
        {
            return LogOptions::defaults()->logOnly(['name', 'text']);
        }
    };

    $model = $modelClass::create([
        'name' => 'my name',
        'text' => ['en' => 'English text', 'nl' => 'Nederlandse tekst'],
    ]);

    $expectedChanges = [
        'attributes' => [
            'name' => 'my name',
            'text' => ['en' => 'English text', 'nl' => 'Nederlandse tekst'],
        ],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
    $this->assertCount(1, $model->activities);
    $this->assertCount(1, $model->activitiesAsSubject);

    activity()->causedBy($model)->log('caused by the model');

    $this->assertCount(1, $model->activitiesAsCauser);
    $this->assertEquals('caused by the model', $model->activitiesAsCauser->first()->description);
});

it('can log only the translations that changed', function () {
    TranslatableArticle::$logOptions = LogOptions::defaults()
        ->logOnly(['name', 'text', 'status'])
        ->logOnlyDirtyTranslations();

    $article = TranslatableArticle::create([
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam', 'fr' => 'Nom français'],
        'text' => ['en' => 'English text'],
        'status' => 'draft',
    ]);

    $article->setTranslation('name', 'nl', 'Nieuwe naam');
    $article->status = 'published';
    $article->save();

    $expectedChanges = [
        'attributes' => [
            'name' => ['nl' => 'Nieuwe naam'],
            'status' => 'published',
        ],
        'old' => [
            'name' => ['nl' => 'Nederlandse naam'],
            'status' => 'draft',
        ],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('logs added and removed translations as null when logging only dirty translations', function () {
    TranslatableArticle::$logOptions = LogOptions::defaults()
        ->logOnly(['name'])
        ->logOnlyDirtyTranslations();

    $article = TranslatableArticle::create([
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
    ]);

    $article->forgetTranslation('name', 'nl');
    $article->setTranslation('name', 'fr', 'Nom français');
    $article->save();

    $expectedChanges = [
        'attributes' => [
            'name' => ['fr' => 'Nom français', 'nl' => null],
        ],
        'old' => [
            'name' => ['fr' => null, 'nl' => 'Nederlandse naam'],
        ],
    ];

    $this->assertSame($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

it('logs all translations on create and delete when logging only dirty translations', function () {
    TranslatableArticle::$logOptions = LogOptions::defaults()
        ->logOnly(['name'])
        ->logOnlyDirtyTranslations();

    $article = TranslatableArticle::create([
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
    ]);

    $this->assertEquals(
        ['attributes' => ['name' => ['en' => 'English name', 'nl' => 'Nederlandse naam']]],
        $this->getLastActivity()->attribute_changes->toArray()
    );

    $article->delete();

    $this->assertEquals(
        ['old' => ['name' => ['en' => 'English name', 'nl' => 'Nederlandse naam']]],
        $this->getLastActivity()->attribute_changes->toArray()
    );
});

it('treats logging only dirty translations as logging only dirty on the regular trait', function () {
    $articleClass = new class extends Article
    {
        use LogsActivity;

        public function getActivitylogOptions(): LogOptions
        {
            return LogOptions::defaults()
                ->logOnly(['name', 'text'])
                ->logOnlyDirtyTranslations();
        }
    };

    $article = $articleClass::create(['name' => 'my name', 'text' => 'my text']);

    $article->update(['name' => 'new name']);

    $expectedChanges = [
        'attributes' => ['name' => 'new name'],
        'old' => ['name' => 'my name'],
    ];

    $this->assertEquals($expectedChanges, $this->getLastActivity()->attribute_changes->toArray());
});

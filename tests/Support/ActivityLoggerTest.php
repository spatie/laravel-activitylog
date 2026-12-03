<?php

use Carbon\Carbon;
use Illuminate\Database\Eloquent\JsonEncodingException;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Actions\LogActivityAction;
use Spatie\Activitylog\Exceptions\CouldNotLogActivity;
use Spatie\Activitylog\Facades\Activity as ActivityFacade;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\CauserResolver;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Test\Enums\IntBackedEnum;
use Spatie\Activitylog\Test\Enums\NonBackedEnum;
use Spatie\Activitylog\Test\Enums\StringBackedEnum;
use Spatie\Activitylog\Test\Models\Article;
use Spatie\Activitylog\Test\Models\User;

beforeEach(function () {
    $this->activityDescription = 'My activity';
});

afterEach(function () {
    LogActivityAction::clearBeforeLoggingCallbacks();
});

it('can log an activity', function () {
    activity()->log($this->activityDescription);

    expect($this->getLastActivity()->description)->toEqual($this->activityDescription);
});

it('can log an activity with facade', function () {
    ActivityFacade::log($this->activityDescription);

    expect($this->getLastActivity()->description)->toEqual($this->activityDescription);
});

it('will return a new instance of PendingActivityLog through the facade', function () {
    $instance1 = ActivityFacade::log($this->activityDescription);
    $instance2 = ActivityFacade::log($this->activityDescription);

    expect($instance1)->not->toBe($instance2);
});

it('can log multiple consecutive activities', function () {
    ActivityFacade::log($this->activityDescription);

    ActivityFacade::causedByAnonymous()
        ->event('created')
        ->log($this->activityDescription);

    expect($this->getLastActivity()->description)->toEqual($this->activityDescription);
    expect($this->getLastActivity()->event)->toEqual('created');
    expect($this->getLastActivity()->causer_id)->toBeNull();
    expect($this->getLastActivity()->causer_type)->toBeNull();
});

it('will not log an activity when the log is not enabled', function () {
    config(['activitylog.enabled' => false]);

    activity()->log($this->activityDescription);

    expect($this->getLastActivity())->toBeNull();
});

it('will log activity with a null log name', function () {
    config(['activitylog.default_log_name' => null]);

    activity()->log($this->activityDescription);

    expect($this->getLastActivity()->log_name)->toBeNull();
});

it('will log an activity when enabled option is null', function () {
    config(['activitylog.enabled' => null]);

    activity()->log($this->activityDescription);

    expect($this->getLastActivity()->description)->toEqual($this->activityDescription);
});

it('will log to the default log by default', function () {
    activity()->log($this->activityDescription);

    expect($this->getLastActivity()->log_name)->toEqual(config('activitylog.default_log_name'));
});

it('can log an activity to a specific log', function () {
    $customLogName = 'secondLog';

    activity($customLogName)->log($this->activityDescription);
    expect($this->getLastActivity()->log_name)->toEqual($customLogName);

    activity()->useLog($customLogName)->log($this->activityDescription);
    expect($this->getLastActivity()->log_name)->toEqual($customLogName);
});

it('can log an activity with a subject', function () {
    $subject = Article::first();

    activity()
        ->performedOn($subject)
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->subject->id)->toEqual($subject->id);
    expect($firstActivity->subject)->toBeInstanceOf(Article::class);
});

it('can log an activity with a causer', function () {
    $user = User::first();

    activity()
        ->causedBy($user)
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->causer->id)->toEqual($user->id);
    expect($firstActivity->causer)->toBeInstanceOf(User::class);
});

it('can log an activity with a causer other than user model', function () {
    $article = Article::first();

    activity()
        ->causedBy($article)
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->causer->id)->toEqual($article->id);
    expect($firstActivity->causer)->toBeInstanceOf(Article::class);
});

it('can log an activity with a causer that has been set from other context', function () {
    $causer = Article::first();
    app(CauserResolver::class)->setCauser($causer);

    $article = Article::first();

    activity()
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->causer->id)->toEqual($article->id);
    expect($firstActivity->causer)->toBeInstanceOf(Article::class);
});

it('can log an activity with a causer when there is no web guard', function () {
    config(['auth.guards.web' => null]);
    config(['auth.guards.foo' => ['driver' => 'session', 'provider' => 'users']]);
    config(['activitylog.default_auth_driver' => 'foo']);

    $user = User::first();

    activity()
        ->causedBy($user)
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->causer->id)->toEqual($user->id);
    expect($firstActivity->causer)->toBeInstanceOf(User::class);
});

it('can log activity with properties', function () {
    $properties = [
        'property' => [
            'subProperty' => 'value',
        ],
    ];

    activity()
        ->withProperties($properties)
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->properties)->toBeInstanceOf(Collection::class);
    expect($firstActivity->getProperty('property.subProperty'))->toEqual('value');
});

it('can log activity with null properties', function () {
    $properties = [
        'property' => null,
    ];

    activity()
        ->withProperties($properties)
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->properties)->toBeInstanceOf(Collection::class);
    expect($firstActivity->getProperty('property'))->toBeNull();
});

it('can log activity with a single properties', function () {
    activity()
        ->withProperty('key', 'value')
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->properties)->toBeInstanceOf(Collection::class);
    expect($firstActivity->getProperty('key'))->toEqual('value');
    expect($firstActivity->getProperty('non_existant', 'default value'))->toEqual('default value');
});

it('can translate a given causer id to an object', function () {
    $userId = User::first()->id;

    activity()
        ->causedBy($userId)
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->causer)->toBeInstanceOf(User::class);
    expect($firstActivity->causer->id)->toEqual($userId);
});

it('will throw an exception if it cannot translate a causer id', function () {
    $this->expectException(CouldNotLogActivity::class);

    activity()->causedBy(999);
});

it('will use the logged in user as the causer by default', function () {
    $userId = 1;

    Auth::login(User::find($userId));

    activity()->log('hello poetsvrouwman');

    expect($this->getLastActivity()->causer)->toBeInstanceOf(User::class);
    expect($this->getLastActivity()->causer->id)->toEqual($userId);
});

it('resolves the default causer when the activity is logged, not when the logger is built', function () {
    $logger = activity();

    Auth::login(User::find(1));

    $logger->log('hello poetsvrouwman');

    expect($this->getLastActivity()->causer)->toBeInstanceOf(User::class);
    expect($this->getLastActivity()->causer->id)->toEqual(1);
});

it('does not resolve the causer when the facade is resolved', function () {
    app(CauserResolver::class)->resolveUsing(fn () => throw new LogicException('The causer was resolved.'));

    expect(fn () => ActivityFacade::beforeLogging(fn (Activity $activity) => null))->not->toThrow(LogicException::class);
});

it('preserves an explicitly resolved anonymous causer', function () {
    $defaultCauser = User::find(1);

    app(CauserResolver::class)->resolveUsing(fn ($subject) => $subject?->getKey() === 2 ? null : $defaultCauser);

    activity()->causedBy(User::find(2))->log('anonymous');

    expect($this->getLastActivity()->causer_id)->toBeNull()
        ->and($this->getLastActivity()->causer_type)->toBeNull();
});

it('preserves an explicit causer without a primary key', function () {
    Auth::login(User::find(1));

    $causer = new User;

    $activity = activity()->causedBy($causer)->log('unsaved causer');

    expect($activity->causer)->toBe($causer)
        ->and($activity->causer_id)->toBeNull();
});

it('resolves a fresh default causer when reusing a logger after anonymous logging', function () {
    $logger = activity()->causedByAnonymous();

    Auth::login(User::find(1));

    expect($logger->log('anonymous')->causer_id)->toBeNull();

    Auth::login(User::find(2));

    expect($logger->log('authenticated')->causer_id)->toEqual(2);
});

it('preserves a causer associated through tap', function () {
    Auth::login(User::find(1));

    activity()
        ->tap(fn (Activity $activity) => $activity->causer()->associate(User::find(2)))
        ->log('explicit causer');

    expect($this->getLastActivity()->causer_id)->toEqual(2);
});

it('makes the default causer available to tap and preserves its changes', function () {
    Auth::login(User::find(1));

    activity()
        ->tap(function (Activity $activity) {
            $activity->properties = collect(['causer_name' => $activity->causer->name]);
            $activity->causer()->dissociate();
        })
        ->log('anonymous after tap');

    expect($this->getLastActivity()->getProperty('causer_name'))->toBe('name 1')
        ->and($this->getLastActivity()->causer_id)->toBeNull()
        ->and($this->getLastActivity()->causer_type)->toBeNull();
});

it('makes the default causer available to description placeholders and beforeLogging callbacks', function () {
    $logger = activity();

    ActivityFacade::beforeLogging(function (Activity $activity) {
        $activity->properties = collect(['causer_name' => $activity->causer->name]);
    });

    Auth::login(User::find(2));

    $logger->log('Logged by :causer.name');

    expect($this->getLastActivity()->description)->toBe('Logged by name 0')
        ->and($this->getLastActivity()->getProperty('causer_name'))->toBe('name 0');
});

it('can log activity using an anonymous causer', function () {
    $activity = activity()
        ->causedBy(User::find(1))
        ->causedByAnonymous()
        ->log('hello poetsvrouwman');

    expect($activity->causer)->toBeNull()
        ->and($this->getLastActivity()->causer_id)->toBeNull()
        ->and($this->getLastActivity()->causer_type)->toBeNull();
});

it('will override the logged in user as the causer when an anonymous causer is specified', function () {
    $userId = 1;

    Auth::login(User::find($userId));

    activity()
        ->byAnonymous()
        ->log('hello poetsvrouwman');

    expect($this->getLastActivity()->causer_id)->toBeNull();
    expect($this->getLastActivity()->causer_type)->toBeNull();
});

it('can replace the placeholders', function () {
    $article = Article::create(['name' => 'article name']);

    $user = Article::create(['name' => 'user name']);

    activity()
        ->performedOn($article)
        ->causedBy($user)
        ->withProperties(['key' => 'value', 'key2' => ['subkey' => 'subvalue']])
        ->log('Subject name is :subject.name, causer name is :causer.name and property key is :properties.key and sub key :properties.key2.subkey');

    $expectedDescription = 'Subject name is article name, causer name is user name and property key is value and sub key subvalue';

    expect($this->getLastActivity()->description)->toEqual($expectedDescription);
});

it('can replace the placeholders with object properties and accessors', function () {
    $article = Article::create([
        'name' => 'article name',
        'user_id' => User::first()->id,
    ]);

    $article->foo = new stdClass;
    $article->foo->bar = new stdClass;
    $article->foo->bar->baz = 'zal';

    activity()
        ->performedOn($article)
        ->withProperties(['key' => 'value', 'key2' => ['subkey' => 'subvalue']])
        ->log('Subject name is :subject.name, deeply nested property is :subject.foo.bar.baz, accessor property is :subject.owner_name');

    $expectedDescription = 'Subject name is article name, deeply nested property is zal, accessor property is name 1';

    expect($this->getLastActivity()->description)->toEqual($expectedDescription);
});

it('can log an activity with event', function () {
    $article = Article::create(['name' => 'article name']);
    activity()
        ->performedOn($article)
        ->event('create')
        ->log('test event');

    expect($this->getLastActivity()->event)->toEqual('create');
});

it('will not replace non placeholders', function () {
    $description = 'hello: :hello';

    activity()->log($description);

    expect($this->getLastActivity()->description)->toEqual($description);
});

it('returns an instance of the activity log after logging when using a custom model', function () {
    $activityClass = new class extends Activity {};

    $activityClassName = get_class($activityClass);

    app()['config']->set('activitylog.activity_model', $activityClassName);

    $activityModel = activity()->log('test');

    expect($activityModel)->toBeInstanceOf($activityClassName);
});

it('will not log an activity when the log is manually disabled', function () {
    activity()->disableLogging();

    activity()->log($this->activityDescription);

    expect($this->getLastActivity())->toBeNull();
});

it('will log an activity when the log is manually enabled', function () {
    config(['activitylog.enabled' => false]);

    activity()->enableLogging();

    activity()->log($this->activityDescription);

    expect($this->getLastActivity()->description)->toEqual($this->activityDescription);
});

it('accepts null parameter for caused by', function () {
    activity()->causedBy(null)->log('nothing');

    $this->markTestAsPassed();
});

it('can log activity when attributes are changed with tap', function () {
    $properties = [
        'property' => [
            'subProperty' => 'value',
        ],
    ];

    activity()
        ->tap(function (Activity $activity) use ($properties) {
            $activity->properties = collect($properties);
            $activity->created_at = Carbon::yesterday()->startOfDay();
        })
        ->log($this->activityDescription);

    $firstActivity = Activity::first();

    expect($firstActivity->properties)->toBeInstanceOf(Collection::class);
    expect($firstActivity->getProperty('property.subProperty'))->toEqual('value');
    expect($firstActivity->created_at->format('Y-m-d H:i:s'))->toEqual(Carbon::yesterday()->startOfDay()->format('Y-m-d H:i:s'));
});

it('will tap a subject', function () {
    $model = new class extends Article
    {
        use LogsActivity;

        public function getActivitylogOptions(): LogOptions
        {
            return LogOptions::defaults();
        }

        public function beforeActivityLogged(Activity $activity, string $eventName)
        {
            $activity->description = 'my custom description';
        }
    };

    activity()
        ->on($model)
        ->log($this->activityDescription);

    $firstActivity = Activity::first();
    $this->assertEquals('my custom description', $firstActivity->description);
});

it('will log a custom created at date time', function () {
    $activityDateTime = now()->subDays(10);

    activity()
        ->createdAt($activityDateTime)
        ->log('created');

    $firstActivity = Activity::first();

    expect($firstActivity->created_at->toAtomString())->toEqual($activityDateTime->toAtomString());
});

it('will disable logs for a callback', function () {
    $result = activity()->withoutLogging(function () {
        activity()->log('created');

        return 'hello';
    });

    expect($this->getLastActivity())->toBeNull();
    expect($result)->toEqual('hello');
});

it('will disable logs for a callback without affecting previous state', function () {
    activity()->withoutLogging(function () {
        activity()->log('created');
    });

    expect($this->getLastActivity())->toBeNull();

    activity()->log('outer');

    expect($this->getLastActivity()->description)->toEqual('outer');
});

it('will disable logs for a callback without affecting previous state even when already disabled', function () {
    activity()->disableLogging();

    activity()->withoutLogging(function () {
        activity()->log('created');
    });

    expect($this->getLastActivity())->toBeNull();

    activity()->log('outer');

    expect($this->getLastActivity())->toBeNull();
});

it('will disable logs for a callback without affecting previous state even with exception', function () {
    activity()->disableLogging();

    try {
        activity()->withoutLogging(function () {
            activity()->log('created');

            throw new Exception('OH NO');
        });
    } catch (Exception $ex) {
        //
    }

    expect($this->getLastActivity())->toBeNull();

    activity()->log('outer');

    expect($this->getLastActivity())->toBeNull();
});

it('logs backed enums in properties', function () {
    activity()
        ->withProperties(['int_backed_enum' => IntBackedEnum::Draft])
        ->withProperty('string_backed_enum', StringBackedEnum::Published)
        ->log($this->activityDescription);

    $this->assertSame(0, $this->getLastActivity()->properties['int_backed_enum']);
    $this->assertSame('published', $this->getLastActivity()->properties['string_backed_enum']);
});

it('does not log non backed enums in properties', function () {
    activity()
        ->withProperty('non_backed_enum', NonBackedEnum::Published)
        ->log($this->activityDescription);
})
    ->throws(JsonEncodingException::class)
    ->skip(version_compare(PHP_VERSION, '8.1', '<'), "PHP < 8.1 doesn't support enum");

it('can modify an activity using beforeLogging', function () {
    LogActivityAction::beforeLogging(function (Activity $activity) {
        $activity->description = 'modified by beforeLogging';
    });

    activity()->log('original description');

    expect($this->getLastActivity()->description)->toEqual('modified by beforeLogging');
});

it('can register multiple beforeLogging callbacks', function () {
    LogActivityAction::beforeLogging(function (Activity $activity) {
        $activity->properties = $activity->properties->put('first', true);
    });

    LogActivityAction::beforeLogging(function (Activity $activity) {
        $activity->properties = $activity->properties->put('second', true);
    });

    activity()->log('test');

    $lastActivity = $this->getLastActivity();
    expect($lastActivity->getProperty('first'))->toBeTrue();
    expect($lastActivity->getProperty('second'))->toBeTrue();
});

it('can use beforeLogging via the facade', function () {
    ActivityFacade::beforeLogging(function (Activity $activity) {
        $activity->properties = $activity->properties->put('from_facade', true);
    });

    activity()->log('test');

    expect($this->getLastActivity()->getProperty('from_facade'))->toBeTrue();
});

it('runs beforeLogging callbacks for model event activities', function () {
    LogActivityAction::beforeLogging(function (Activity $activity) {
        $activity->properties = $activity->properties->put('hook_ran', true);
    });

    $article = new class extends Article
    {
        use LogsActivity;

        public function getActivitylogOptions(): LogOptions
        {
            return LogOptions::defaults();
        }
    };

    $article->name = 'test';
    $article->save();

    expect($this->getLastActivity()->getProperty('hook_ran'))->toBeTrue();
});

it('can use a string backed enum as log name', function () {
    activity(StringBackedEnum::Published)->log('Test');

    expect($this->getLastActivity()->log_name)->toBe(StringBackedEnum::Published->value);
});

it('can use an int backed enum as log name', function () {
    activity()->useLog(IntBackedEnum::Published)->log('Test');

    // log_name is a string column, so an int backed value reads back as a numeric string
    expect($this->getLastActivity()->log_name)->toBe((string) IntBackedEnum::Published->value);
});

it('can use a backed enum as log name in the log options', function () {
    $article = new class extends Article
    {
        use LogsActivity;

        public function getActivitylogOptions(): LogOptions
        {
            return LogOptions::defaults()->useLogName(StringBackedEnum::Published);
        }
    };

    $article->name = 'article';
    $article->save();

    expect($this->getLastActivity()->log_name)->toBe(StringBackedEnum::Published->value);
});

it('can query by log name using a backed enum', function () {
    activity(StringBackedEnum::Published)->log('Published');
    activity(StringBackedEnum::Draft)->log('Draft');

    $activities = Activity::inLog(StringBackedEnum::Published)->get();

    expect($activities)->toHaveCount(1)
        ->and($activities->first()->description)->toBe('Published');
});

it('can query by log name using multiple backed enums', function () {
    activity(StringBackedEnum::Published)->log('Published');
    activity(StringBackedEnum::Draft)->log('Draft');
    activity('other-log')->log('Other');

    expect(Activity::inLog(StringBackedEnum::Published, StringBackedEnum::Draft)->get())->toHaveCount(2)
        ->and(Activity::inLog([StringBackedEnum::Published, 'other-log'])->get())->toHaveCount(2);
});

it('replaces backed enum placeholders with their value', function () {
    $articleClass = new class extends Article
    {
        protected $table = 'articles';

        protected $casts = ['status' => StringBackedEnum::class];
    };

    $article = $articleClass::create(['status' => StringBackedEnum::Draft]);

    $activity = activity()->performedOn($article)->log('Status is :subject.status');

    expect($activity->description)->toBe('Status is draft');
});

it('leaves placeholders that cannot be converted to a string untouched', function () {
    $activity = activity()
        ->withProperties(['tags' => ['a', 'b']])
        ->log('Tags :properties.tags');

    expect($activity->description)->toBe('Tags :properties.tags');
});

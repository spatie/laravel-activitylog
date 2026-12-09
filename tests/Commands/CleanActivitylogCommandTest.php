<?php

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Carbon::setTestNow(Carbon::create(2016, 1, 1, 00, 00, 00));

    app()['config']->set('activitylog.clean_after_days', 31);
});

it('can clean the activity log', function () {
    collect(range(1, 60))->each(function (int $index) {
        Activity::create([
            'description' => "item {$index}",
            'created_at' => Carbon::now()->subDays($index)->startOfDay(),
        ]);
    });

    expect(Activity::all())->toHaveCount(60);

    Artisan::call('activitylog:clean');

    expect(Activity::all())->toHaveCount(31);

    $cutOffDate = Carbon::now()->subDays(31)->format('Y-m-d H:i:s');

    expect(Activity::where('created_at', '<', $cutOffDate)->get())->toHaveCount(0);
});

it('can accept days as option to override config setting', function (int $days) {
    collect(range(1, 60))->each(function (int $index) {
        Activity::create([
            'description' => "item {$index}",
            'created_at' => Carbon::now()->subDays($index)->startOfDay(),
        ]);
    });

    expect(Activity::all())->toHaveCount(60);

    $exitCode = Artisan::call('activitylog:clean', ['--days' => $days]);

    expect($exitCode)->toBe(0);
    expect(Activity::all())->toHaveCount($days);

    $cutOffDate = Carbon::now()->subDays($days)->format('Y-m-d H:i:s');

    expect(Activity::where('created_at', '<', $cutOffDate)->get())->toHaveCount(0);
})->with([1, 7]);

it('does not clean the activity log when days config value is invalid', function (mixed $days) {
    app()['config']->set('activitylog.clean_after_days', $days);

    collect(range(1, 60))->each(function (int $index) {
        Activity::create([
            'description' => "item {$index}",
            'created_at' => Carbon::now()->subDays($index)->startOfDay(),
        ]);
    });

    expect(Activity::all())->toHaveCount(60);

    $exitCode = Artisan::call('activitylog:clean');

    expect($exitCode)->toBe(1);
    expect(Artisan::output())->toContain('The days option must be a positive integer.');
    expect(Activity::all())->toHaveCount(60);
})->with([
    false,
    'abc',
    '7.5',
    '',
    0,
    -1,
]);

it('can clean only a specific log', function () {
    collect(range(1, 60))->each(function (int $index) {
        Activity::create([
            'log_name' => 'my-log',
            'description' => "item {$index}",
            'created_at' => Carbon::now()->subDays($index)->startOfDay(),
        ]);
    });

    collect(range(1, 60))->each(function (int $index) {
        Activity::create([
            'log_name' => 'other-log',
            'description' => "item {$index}",
            'created_at' => Carbon::now()->subDays($index)->startOfDay(),
        ]);
    });

    expect(Activity::all())->toHaveCount(120);

    Artisan::call('activitylog:clean', ['log' => 'my-log']);

    expect(Activity::where('log_name', 'my-log')->count())->toBe(31);
    expect(Activity::where('log_name', 'other-log')->count())->toBe(60);
});

it('does not clean the activity log when days option value is invalid', function (mixed $days) {
    collect(range(1, 60))->each(function (int $index) {
        Activity::create([
            'description' => "item {$index}",
            'created_at' => Carbon::now()->subDays($index)->startOfDay(),
        ]);
    });

    expect(Activity::all())->toHaveCount(60);

    $exitCode = Artisan::call('activitylog:clean', ['--days' => $days]);

    expect($exitCode)->toBe(1);
    expect(Artisan::output())->toContain('The days option must be a positive integer.');
    expect(Activity::all())->toHaveCount(60);
})->with([
    false,
    'abc',
    '7.5',
    '',
    0,
    -1,
]);

it('respects a renamed created at column when logging and cleaning', function () {
    Schema::table('activity_log', function (Blueprint $table) {
        $table->renameColumn('created_at', 'logged_at');
    });

    $activityClass = new class extends Activity
    {
        public const CREATED_AT = 'logged_at';
    };

    config(['activitylog.activity_model' => $activityClass::class]);

    activity()->createdAt(Carbon::now()->subDays(60))->log('old');
    activity()->log('recent');

    expect($activityClass::orderBy('id')->first()->logged_at->toDateString())
        ->toBe(Carbon::now()->subDays(60)->toDateString());

    Artisan::call('activitylog:clean');

    expect($activityClass::pluck('description')->all())->toBe(['recent']);
});

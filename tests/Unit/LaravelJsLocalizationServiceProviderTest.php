<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Mariuzzo\LaravelJsLocalization\Commands\LangJsCommand;
use Mariuzzo\LaravelJsLocalization\Generators\LangJsGenerator;
use Mariuzzo\LaravelJsLocalization\LaravelJsLocalizationServiceProvider;

it('merges configuration correctly', function () {
    expect(Config::get('localization-js'))->toBe([
        'messages' => [],
        'path' => public_path('messages.js'),
        'unescape_unicode' => false,
        'packages' => [],
    ]);
});

it('registers the LangJsGenerator service', function () {
    expect(app()->bound(LangJsGenerator::class))->toBeTrue()
        ->and(app(LangJsGenerator::class))->toBeInstanceOf(LangJsGenerator::class);
});

it('registers the command', function () {
    expect(Artisan::all())->toHaveKey('lang:js')
        ->and(Artisan::all()['lang:js'])->toBeInstanceOf(LangJsCommand::class);
});

it('provides correct services', function () {
    $provider = app()->getProvider(LaravelJsLocalizationServiceProvider::class);

    expect($provider->provides())->toContain(LangJsCommand::class);
});

it('publishes configuration file', function () {
    $paths = LaravelJsLocalizationServiceProvider::pathsToPublish(
        LaravelJsLocalizationServiceProvider::class,
        'localization-js-config'
    );

    expect(array_values($paths))->toBe([config_path('localization-js.php')])
        ->and(array_key_first($paths))->toBeFile();
});

<?php

use Illuminate\Support\Facades\Config;
use Mariuzzo\LaravelJsLocalization\Generators\LangJsGenerator;

beforeEach(function () {
    $this->testPath       = __DIR__ . '/..';
    $this->rootPath       = __DIR__ . '/../..';
    $this->outputFilePath = "$this->testPath/output/lang.js";
    $this->langPath       = "$this->testPath/fixtures/lang";
});

afterEach(function () {
    $this->cleanupOutputDirectory($this->testPath);
});

test('it generates the JS language file successfully', function () {
    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--source' => $this->langPath])
        ->expectsOutputToContain("Created: {$this->outputFilePath}")
        ->assertExitCode(0);

    $contents = file_get_contents($this->outputFilePath);
    $library = file_get_contents("$this->rootPath/lib/lang.min.js");

    expect($contents)->toStartWith($library)
        ->and($contents)->toContain('Lang = new Lang();')
        ->and($contents)->not->toContain("'{ langjs }'")
        ->and($contents)->not->toContain("'{ messages }'")
        ->and($this->getMessages($contents)['en.messages']['home'])->toBe('Home');
});

test('it reports when the file could not be created', function () {
    $this->mock(LangJsGenerator::class)->shouldReceive('generate')->once()->andReturn(false);

    $this->artisan('lang:js', ['target' => $this->outputFilePath])
        ->expectsOutputToContain("Could not create: {$this->outputFilePath}")
        ->doesntExpectOutputToContain('Created:')
        ->assertExitCode(1);
});

test('it creates the target directory when it does not exist', function () {
    $target = "{$this->testPath}/output/nested/directory/lang.js";

    $this->artisan('lang:js', ['target' => $target])
        ->assertExitCode(0);

    $this->assertFileExists($target);
});

test('it fails when the source directory does not exist', function () {
    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--source' => "$this->langPath/missing"]);
})->throws(Exception::class, "doesn't exists!");

test('it fails when a json file is invalid', function () {
    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--source' => "$this->testPath/fixtures/invalid/lang",
    ]);
})->throws(InvalidArgumentException::class, 'Error while decode en.json: Syntax error');

test('it fails and keeps the existing file when a message is not valid UTF-8', function () {
    file_put_contents($this->outputFilePath, 'previous content');

    expect(fn () => $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--source' => "$this->testPath/fixtures/malformed/lang",
    ])->run())->toThrow(InvalidArgumentException::class, 'Error while encode es.messages: Malformed UTF-8');

    expect(file_get_contents($this->outputFilePath))->toBe('previous content');
});

test('all files should be converted', function () {
    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--source' => $this->langPath])
        ->assertExitCode(0);

    $this->assertFileExists($this->outputFilePath);

    $contents = file_get_contents($this->outputFilePath);

    $this->assertStringContainsString('gm8ft2hrrlq1u6m54we9udi', $contents);

    $this->assertStringNotContainsString('vendor.nonameinc.en.messages', $contents);
    $this->assertStringNotContainsString('vendor.nonameinc.es.messages', $contents);
    $this->assertStringNotContainsString('vendor.nonameinc.ht.messages', $contents);

    $this->assertStringContainsString('en.nonameinc::messages', $contents);
    $this->assertStringContainsString('es.nonameinc::messages', $contents);
    $this->assertStringContainsString('ht.nonameinc::messages', $contents);

    $this->assertStringContainsString('en.forum.thread', $contents);
});

test('unicode characters should be escaped by default', function () {
    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--source' => $this->langPath])
        ->assertExitCode(0);

    $contents = file_get_contents($this->outputFilePath);
    $this->assertStringContainsString('"home":"Ak\u00e8y"', $contents);
});

test('unicode characters should not be escaped when enabled in config', function () {
    Config::set('localization-js.unescape_unicode', true);

    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--source' => $this->langPath])
        ->assertExitCode(0);

    $contents = file_get_contents($this->outputFilePath);
    $this->assertStringContainsString('"home":"Akèy"', $contents);
});

test('selected files in config should be converted', function () {
    Config::set('localization-js.messages', ['messages']);

    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--source' => $this->langPath])
        ->assertExitCode(0);

    $this->assertFileExists($this->outputFilePath);

    $contents = file_get_contents($this->outputFilePath);

    $this->assertStringContainsString('en.messages', $contents);
    $this->assertStringNotContainsString('en.validation', $contents);
});

test('json files should not be converted when only other files are selected in config', function () {
    Config::set('localization-js.messages', ['events', 'strings']);

    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--source' => $this->langPath,
    ])->assertExitCode(0);

    expect(array_keys($this->getMessages(file_get_contents($this->outputFilePath))))
        ->toBe(['en.events', 'es.events']);
});

test('json files should be converted when selected in config', function () {
    Config::set('localization-js.messages', ['events', '*.json']);

    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--source' => $this->langPath,
    ])->assertExitCode(0);

    expect(array_keys($this->getMessages(file_get_contents($this->outputFilePath))))
        ->toBe(['en.events', 'es.events', 'es.strings']);
});

test('nested directory files in config should be converted', function () {
    Config::set('localization-js.messages', ['forum/thread']);

    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--source' => $this->langPath])
        ->assertExitCode(0);

    $this->assertFileExists($this->outputFilePath);

    $contents = file_get_contents($this->outputFilePath);

    $this->assertStringContainsString('en.forum.thread', $contents);
});

test('only files from the custom source should be converted', function () {
    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--source' => "$this->testPath/fixtures/theme/lang",
    ])->assertExitCode(0);

    expect($this->getMessages(file_get_contents($this->outputFilePath)))
        ->toBe(['en.page' => ['header' => 'My Site']]);
});

test('json translations should be converted under the strings domain', function () {
    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--source' => $this->langPath,
    ])->assertExitCode(0);

    expect($this->getMessages(file_get_contents($this->outputFilePath))['es.strings'])
        ->toBe(['Welcome to our site' => 'Bienvenido a nuestro sitio']);
});

test('vendor files outside a locale directory should be skipped', function () {
    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--source' => "$this->testPath/fixtures/mixed/lang",
    ])->assertExitCode(0);

    expect($this->getMessages(file_get_contents($this->outputFilePath)))->toBe([
        'en.nonameinc::messages' => ['home' => 'Home'],
        'en.nonameinc::strings' => ['Welcome' => 'Welcome'],
    ]);
});

describe('packages', function () {
    beforeEach(function () {
        app('translator')->addNamespace('acme', "$this->testPath/fixtures/packages/acme/lang");
        app('translator')->addNamespace('other', "$this->testPath/fixtures/packages/other/lang");

        $this->runCommand = function () {
            $this->artisan('lang:js', [
                'target' => $this->outputFilePath,
                '--json' => true,
                '--source' => "$this->testPath/fixtures/packages/app/lang",
            ])->assertExitCode(0);

            return $this->getMessages(file_get_contents($this->outputFilePath));
        };
    });

    test('their messages should not be converted by default', function () {
        expect(($this->runCommand)())->toBe([
            'en.acme::messages' => ['buttons' => ['save' => 'Save changes']],
            'en.home' => ['title' => 'Home'],
        ]);
    });

    test('only the ones selected in config should be converted', function () {
        Config::set('localization-js.packages', ['acme']);

        expect(($this->runCommand)())->toBe([
            'en.acme::messages' => [
                'buttons' => ['cancel' => 'Cancel', 'save' => 'Save changes'],
                'title' => 'Acme',
            ],
            'en.home' => ['title' => 'Home'],
            'es.acme::messages' => ['title' => 'Acme en español'],
        ]);
    });

    test('they should be converted when only other files are selected in config', function () {
        Config::set('localization-js.packages', ['acme']);
        Config::set('localization-js.messages', ['home']);

        $messages = ($this->runCommand)();

        expect(array_keys($messages))->toBe(['en.acme::messages', 'en.home', 'es.acme::messages'])
            ->and($messages['en.acme::messages']['buttons']['save'])->toBe('Save changes');
    });

    test('it fails when a package has no translations registered', function () {
        Config::set('localization-js.packages', ['unknown']);

        ($this->runCommand)();
    })->throws(InvalidArgumentException::class, 'The package unknown has no translations registered!');
});

test('files with other extensions should be skipped', function () {
    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--source' => $this->langPath,
    ])->assertExitCode(0);

    expect($this->getMessages(file_get_contents($this->outputFilePath)))
        ->toHaveKeys(['en.events', 'en.validation'])
        ->not->toHaveKey('en.about');
});

test('messages should be sorted by default', function () {
    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--source' => $this->langPath,
    ])->assertExitCode(0);

    $messages = $this->getMessages(file_get_contents($this->outputFilePath));

    expect(array_keys($messages['en.pagination']))->toBe(['next', 'previous'])
        ->and(array_keys($messages['en.messages']['family']))->toBe(['children', 'father', 'mother']);
});

test('messages should keep their order with the no-sort option', function () {
    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--no-sort' => true,
        '--source' => $this->langPath,
    ])->assertExitCode(0);

    $messages = $this->getMessages(file_get_contents($this->outputFilePath));

    expect(array_keys($messages['en.pagination']))->toBe(['previous', 'next'])
        ->and(array_keys($messages['en.messages']['family']))->toBe(['father', 'mother', 'children']);
});

test('output should be minified with the compress option', function () {
    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--source' => $this->langPath])
        ->assertExitCode(0);
    $contents = file_get_contents($this->outputFilePath);

    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--compress' => true,
        '--source' => $this->langPath,
    ])->assertExitCode(0);
    $compressed = file_get_contents($this->outputFilePath);

    expect(strlen($compressed))->toBeLessThan(strlen($contents))
        ->and($compressed)->toContain('Lang=new Lang();')
        ->and($this->getMessages($compressed))->toBe($this->getMessages($contents));
});

test('should use default output path from config', function () {
    $customOutputFilePath = "{$this->testPath}/output/lang-with-custom-path.js";
    Config::set('localization-js.path', $customOutputFilePath);

    $this->artisan('lang:js')
        ->expectsOutputToContain("Created: {$customOutputFilePath}")
        ->assertExitCode(0);

    $this->assertFileExists($customOutputFilePath);
});

test('should ignore default output path from config if target argument exists', function () {
    $customOutputFilePath = "{$this->testPath}/output/lang-with-custom-path.js";
    Config::set('localization-js.path', $customOutputFilePath);

    $this->artisan('lang:js', ['target' => $this->outputFilePath])
        ->expectsOutputToContain("Created: {$this->outputFilePath}")
        ->assertExitCode(0);

    $this->assertFileExists($this->outputFilePath);
    $this->assertFileDoesNotExist($customOutputFilePath);
});

test('only messages should export', function () {
    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--no-lib' => true, '--source' => $this->langPath])
        ->assertExitCode(0);

    $contents = file_get_contents($this->outputFilePath);

    expect($contents)->toStartWith('module.exports = {')
        ->and($this->getMessages($contents)['en.messages']['home'])->toBe('Home');
});

test('indirect translations use the file locale instead of the app locale', function () {
    app()->useLangPath($this->langPath);
    app()->setLocale('es');

    $this->artisan('lang:js', [
        'target' => $this->outputFilePath,
        '--json' => true,
        '--source' => $this->langPath,
    ])->assertExitCode(0);

    $messages = json_decode(file_get_contents($this->outputFilePath), true);

    expect($messages['en.general']['event'])->toBe('Event')
        ->and($messages['es.general']['event'])->toBe('Evento')
        ->and($messages['en.nonameinc::general']['event'])->toBe('Event')
        ->and($messages['es.nonameinc::general']['event'])->toBe('Evento')
        ->and(app()->getLocale())->toBe('es');
});

test('should not export an ES module by default', function (array $options) {
    $this->artisan('lang:js', ['target' => $this->outputFilePath] + $options)
        ->assertExitCode(0);

    $contents = file_get_contents($this->outputFilePath);
    $this->assertStringNotContainsString('export default', $contents);
})->with([
    'no options' => [[]],
    'no-lib' => [['--no-lib' => true]],
    'json' => [['--json' => true]],
]);

test('only messages should export as an ES module', function () {
    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--module' => true, '--source' => $this->langPath])
        ->assertExitCode(0);

    $contents = file_get_contents($this->outputFilePath);

    expect($contents)->toStartWith('export default {')
        ->and($this->getMessages($contents)['en.messages']['home'])->toBe('Home');
});

test('only messages json should export', function () {
    $this->artisan('lang:js', ['target' => $this->outputFilePath, '--json' => true, '--source' => $this->langPath])
        ->assertExitCode(0);

    $contents = file_get_contents($this->outputFilePath);

    expect($contents)->toStartWith('{')
        ->and($this->getMessages($contents)['en.messages']['home'])->toBe('Home');
});

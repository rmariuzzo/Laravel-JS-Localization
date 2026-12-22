<?php

namespace Mariuzzo\LaravelJsLocalization\Tests;

use Illuminate\Support\Facades\File;
use Mariuzzo\LaravelJsLocalization\LaravelJsLocalizationServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra {

    protected function getPackageProviders($app) {
        return [
            LaravelJsLocalizationServiceProvider::class,
        ];
    }

    /**
     * Get the messages from the contents of a generated file.
     *
     * @param string $contents
     * @return array
     */
    protected function getMessages($contents) {
        if (preg_match('/Lang\.setMessages\((\{.*\})\);/', $contents, $matches)) {
            $contents = $matches[1];
        }

        $json = preg_replace('/^(module\.exports = |export default )|;\s*$/', '', $contents);

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Cleanup output directory after tests.
     */
    protected function cleanupOutputDirectory($testpath) {
        $files = File::files("{$testpath}/output");
        foreach ($files as $file) {
            File::delete($file);
        }

        File::deleteDirectories("{$testpath}/output");
    }
}

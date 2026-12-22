<?php

namespace Mariuzzo\LaravelJsLocalization\Commands;

use Illuminate\Support\Facades\Config;
use Illuminate\Console\Command;
use Mariuzzo\LaravelJsLocalization\Generators\LangJsGenerator;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

/**
 * The LangJsCommand class.
 *
 * @author  Rubens Mariuzzo <rubens@mariuzzo.com>
 */
class LangJsCommand extends Command {
    /**
     * The command name.
     *
     * @var string
     */
    protected $name = 'lang:js';

    /**
     * The command description.
     *
     * @var string
     */
    protected $description = 'Generate JS lang files.';

    /**
     * Handle the command.
     *
     * @return int
     */
    public function handle(LangJsGenerator $generator) {
        $target = $this->argument('target');
        $options = [
            'compress' => $this->option('compress'),
            'json' => $this->option('json'),
            'no-lib' => $this->option('no-lib'),
            'module' => $this->option('module'),
            'source' => $this->option('source'),
            'no-sort' => $this->option('no-sort'),
            'split' => $this->option('split'),
        ];

        $created = $generator->generate($target, $options);

        if ($options['split']) {
            $target = LangJsGenerator::getLocaleTarget($target, '{locale}');
        }

        if ($created) {
            $this->info("Created: {$target}");

            return self::SUCCESS;
        }

        $this->error("Could not create: {$target}");

        return self::FAILURE;
    }

    /**
     * Return all command arguments.
     *
     * @return array
     */
    protected function getArguments() {
        return [
            ['target', InputArgument::OPTIONAL, 'Target path.', $this->getDefaultPath()],
        ];
    }

    /**
     * Return the path to use when no path is specified.
     *
     * @return string
     */
    protected function getDefaultPath() {
        return Config::get('localization-js.path', public_path('messages.js'));
    }

    /**
     * Return all command options.
     *
     * @return array
     */
    protected function getOptions() {
        return [
            ['compress', 'c', InputOption::VALUE_NONE, 'Compress the JavaScript file.', null],
            ['no-lib', 'nl', InputOption::VALUE_NONE, 'Do not include the lang.js library.', null],
            ['module', 'm', InputOption::VALUE_NONE, 'Output the messages as an ES module, without the lang.js library.', null],
            ['json', 'j', InputOption::VALUE_NONE, 'Only output the messages json.', null],
            ['source', 's', InputOption::VALUE_REQUIRED, 'Specifying a custom source folder', null],
            ['no-sort', 'ns', InputOption::VALUE_NONE, 'Do not sort the messages', null],
            ['split', null, InputOption::VALUE_NONE, 'Create one file per locale (e.g. messages.en.js).', null],
        ];
    }
}

<?php

namespace Mariuzzo\LaravelJsLocalization\Generators;

use InvalidArgumentException;
use Illuminate\Filesystem\Filesystem as File;
use Illuminate\Support\Str;
use JShrink\Minifier;

/**
 * The LangJsGenerator class.
 *
 * @author  Rubens Mariuzzo <rubens@mariuzzo.com>
 */
class LangJsGenerator {
    /**
     * The file service.
     *
     * @var File
     */
    protected $file;

    /**
     * The source path of the language files.
     *
     * @var string
     */
    protected $sourcePath;

    /**
     * List of messages should be included in build.
     *
     * @var array
     */
    protected $messagesIncluded = [];

    /**
     * Whether unicode characters should be kept unescaped.
     *
     * @var bool
     */
    protected $unescapeUnicode = false;

    /**
     * The packages whose messages should be included in build, as name => path of the language files.
     *
     * @var array
     */
    protected $packages = [];

    /**
     * Name of the domain in which all string-translation should be stored under.
     * More about string-translation: https://laravel.com/docs/master/localization#retrieving-translation-strings
     *
     * @var string
     */
    protected $stringsDomain = 'strings';

    /**
     * Construct a new LangJsGenerator instance.
     *
     * @param File   $file             The file service instance.
     * @param string $sourcePath       The source path of the language files.
     * @param array  $messagesIncluded The messages to include in the build.
     * @param bool   $unescapeUnicode  Whether to keep unicode characters unescaped.
     * @param array  $packages         The packages to include in the build (name => path).
     */
    public function __construct(File $file, $sourcePath, $messagesIncluded = [], $unescapeUnicode = false, $packages = []) {
        $this->file = $file;
        $this->sourcePath = $sourcePath;
        $this->messagesIncluded = $messagesIncluded;
        $this->unescapeUnicode = $unescapeUnicode;
        $this->packages = $packages;
    }

    /**
     * Generate a JS lang file from all language files.
     *
     * @param string $target  The target directory.
     * @param array  $options Array of options.
     *
     * @return int
     */
    public function generate($target, $options) {
        if ($options['source']) {
            $this->sourcePath = $options['source'];
        }

        $messages = $this->getMessages($options['no-sort']);
        $this->prepareTarget($target);

        if (empty($options['split'])) {
            return $this->file->put($target, $this->render($messages, $options));
        }

        $files = [];
        foreach ($this->groupByLocale($messages) as $locale => $localeMessages) {
            $files[static::getLocaleTarget($target, $locale)] = $this->render($localeMessages, $options);
        }

        foreach ($files as $path => $contents) {
            if (!$this->file->put($path, $contents)) {
                return 0;
            }
        }

        return count($files);
    }

    /**
     * Get the target path of a locale (e.g. messages.en.js for messages.js).
     *
     * @param string $target
     * @param string $locale
     * @return string
     */
    public static function getLocaleTarget($target, $locale) {
        $extension = pathinfo($target, PATHINFO_EXTENSION);

        if ($extension === '') {
            return "{$target}.{$locale}";
        }

        return substr($target, 0, -strlen($extension)) . "{$locale}.{$extension}";
    }

    /**
     * Group the messages by locale.
     *
     * @param array $messages
     * @return array
     */
    protected function groupByLocale($messages) {
        $locales = [];

        foreach ($messages as $key => $value) {
            $locales[Str::before($key, '.')][$key] = $value;
        }

        return $locales;
    }

    /**
     * Render the contents of a file with the given messages.
     *
     * @param array $messages
     * @param array $options
     * @return string
     */
    protected function render($messages, $options) {
        if (!empty($options['module'])) {
            $template = $this->file->get(__DIR__ . '/Templates/messages.mjs');
        } else if ($options['no-lib']) {
            $template = $this->file->get(__DIR__ . '/Templates/messages.js');
        } else if ($options['json']) {
            $template = $this->file->get(__DIR__ . '/Templates/messages.json');
        } else {
            $template = $this->file->get(__DIR__ . '/Templates/langjs_with_messages.js');
            $langjs = $this->file->get(__DIR__ . '/../../lib/lang.min.js');
            $template = str_replace('\'{ langjs }\';', $langjs, $template);
        }

        $template = str_replace('\'{ messages }\'', $this->encodeMessages($messages), $template);

        if ($options['compress']) {
            $template = Minifier::minify($template);
        }

        return $template;
    }

    /**
     * Encode the messages as JSON.
     *
     * @param array $messages The messages to encode.
     * @return string
     *
     * @throws \InvalidArgumentException
     */
    protected function encodeMessages($messages) {
        $flags = $this->unescapeUnicode ? JSON_UNESCAPED_UNICODE : 0;
        $json = json_encode($messages, $flags);

        if ($json !== false) {
            return $json;
        }

        $error = json_last_error_msg();
        $invalid = array_filter($messages, function ($value) use ($flags) {
            return json_encode($value, $flags) === false;
        });

        throw new InvalidArgumentException('Error while encode ' . implode(', ', array_keys($invalid)) . ': ' . $error);
    }

    /**
     * Recursively sorts all messages by key.
     *
     * @param array $messages The messages to sort by key.
     */
    protected function sortMessages(&$messages) {
        if (is_array($messages)) {
            ksort($messages);

            foreach ($messages as $key => &$value) {
                $this->sortMessages($value);
            }
        }
    }

    /**
     * Return all language messages.
     *
     * @param bool $noSort Whether sorting of the messages should be skipped.
     * @return array
     *
     * @throws \Exception
     */
    protected function getMessages($noSort) {
        $messages = $this->getMessagesFromPath($this->sourcePath);

        foreach ($this->packages as $package => $path) {
            foreach ($this->getMessagesFromPath($path, "vendor/{$package}/") as $key => $lines) {
                // Same as Laravel: the app can override the messages of a package.
                $messages[$key] = array_replace_recursive($lines, $messages[$key] ?? []);
            }
        }

        if (!$noSort) {
            $this->sortMessages($messages);
        }

        return $messages;
    }

    /**
     * Return the messages of all language files found in a path.
     *
     * @param string $path   The path of the language files.
     * @param string $prefix The prefix to add to the relative path of each file.
     * @return array
     *
     * @throws \Exception
     */
    protected function getMessagesFromPath($path, $prefix = '') {
        $messages = [];

        if (!$this->file->exists($path)) {
            throw new \Exception("{$path} doesn't exists!");
        }

        foreach ($this->file->allFiles($path) as $file) {
            $pathName = $prefix . $file->getRelativePathName();
            $extension = $this->file->extension($pathName);
            if ($extension != 'php' && $extension != 'json') {
                continue;
            }

            if ($this->isMessagesExcluded($pathName)) {
                continue;
            }

            $key = substr($pathName, 0, -4);
            $key = str_replace('\\', '.', $key);
            $key = str_replace('/', '.', $key);

            if (Str::startsWith($key, 'vendor')) {
                $key = $this->getVendorKey($key);

                if (is_null($key)) {
                    continue;
                }
            }

            $fullPath = $path . DIRECTORY_SEPARATOR . $file->getRelativePathName();
            if ($extension == 'php') {
                $previousLocale = app()->getLocale();
                app()->setLocale($this->getLocaleFromPathName($pathName));

                try {
                    $messages[$key] = include $fullPath;
                } finally {
                    app()->setLocale($previousLocale);
                }
            } else {
                $key = $key . $this->stringsDomain;
                $fileContent = file_get_contents($fullPath);
                $messages[$key] = json_decode($fileContent, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new InvalidArgumentException('Error while decode ' . basename($fullPath) . ': ' . json_last_error_msg());
                }
            }
        }

        return $messages;
    }

    /**
     * Prepare the target directory.
     *
     * @param string $target The target directory.
     */
    protected function prepareTarget($target) {
        $dirname = dirname($target);

        if (!$this->file->exists($dirname)) {
            $this->file->makeDirectory($dirname, 0755, true);
        }
    }

    /**
     * If messages should be excluded from build.
     *
     * @param string $filePath
     *
     * @return bool
     */
    protected function isMessagesExcluded($filePath) {
        if (empty($this->messagesIncluded)) {
            return false;
        }

        if (Str::endsWith($filePath, '.json') && in_array('*.json', $this->messagesIncluded)) {
            return false;
        }

        $filePath = str_replace(DIRECTORY_SEPARATOR, '/', $filePath);

        foreach (array_keys($this->packages) as $package) {
            if (Str::startsWith($filePath, "vendor/{$package}/")) {
                return false;
            }
        }

        $localeDirSeparatorPosition = strpos($filePath, '/');
        $filePath = substr($filePath, $localeDirSeparatorPosition);
        $filePath = ltrim($filePath, '/');
        $filePath = substr($filePath, 0, -4);

        if (in_array($filePath, $this->messagesIncluded)) {
            return false;
        }

        return true;
    }

    /**
     * Convert a vendor file key into a namespaced key (e.g. en.package::messages).
     *
     * @param string $key
     * @return string|null Null when the file is not inside a locale directory, as Laravel doesn't load those.
     */
    private function getVendorKey($key) {
        $keyParts = explode('.', $key, 4);

        if (count($keyParts) < 4) {
            return null;
        }

        return $keyParts[2] . '.' . $keyParts[1] . '::' . $keyParts[3];
    }

    /**
     * Resolve the locale from a language file path relative to the lang root.
     *
     * @param string $pathName
     * @return string
     */
    private function getLocaleFromPathName($pathName) {
        $normalized = str_replace('\\', '/', $pathName);
        $segments = explode('/', $normalized);

        if ($segments[0] === 'vendor' && isset($segments[2])) {
            return $segments[2];
        }

        return pathinfo($segments[0], PATHINFO_FILENAME);
    }
}

# ![Laravel JS Localization - Convert your Laravel messages and use them in the front-end!](.github/assets/banner.svg)

[![Latest Stable Version](https://poser.pugx.org/mariuzzo/laravel-js-localization/v/stable.svg)](https://packagist.org/packages/mariuzzo/laravel-js-localization)
[![Total Downloads](https://poser.pugx.org/mariuzzo/laravel-js-localization/downloads.svg)](https://packagist.org/packages/mariuzzo/laravel-js-localization)
[![License](https://poser.pugx.org/mariuzzo/laravel-js-localization/license.svg)](https://packagist.org/packages/mariuzzo/laravel-js-localization)

This package converts all the localization messages of your Laravel app to JavaScript, with a small library to interact with those messages using a syntax you are already familiar with.

## Features

 - Supports Laravel 11.x, 12.x and 13.x! (Older Laravel versions are supported by the 1.x releases.)
 - Includes [Lang.js](https://github.com/rmariuzzo/lang.js)
 - Lang.js API is based on Laravel's [`Translator`](https://api.laravel.com/docs/master/Illuminate/Translation/Translator.html) class. No need to learn a whole API.
 - Allows you to choose which lang files are converted to JS.

<table><tbody><tr><td>

:star: **Webpack user?** Try the new and shiny [**Laravel localization loader**](https://github.com/rmariuzzo/laravel-localization-loader) for Webpack!

</td></tr></tbody></table>


## Installation

```shell
composer require mariuzzo/laravel-js-localization
```

## Usage

The `Laravel-JS-Localization` package provides a command that generates the JavaScript version of all the messages found in your `lang` directory. The resulting JavaScript file will contain all your messages plus [Lang.js](https://github.com/rmariuzzo/lang.js) (a thin library highly inspired by Laravel's [`Translator`](https://api.laravel.com/docs/master/Illuminate/Translation/Translator.html) class).

### Generating JS messages

```shell
php artisan lang:js
```

### Specifying a custom target

```shell
php artisan lang:js public/assets/dist/lang.dist.js
```

### Compressing the JS file

```shell
php artisan lang:js -c
```

### Specifying a custom source folder

```shell
php artisan lang:js public/assets/dist/lang.dist.js -s themes/default/lang
```

### Output a JSON file instead.

```shell
php artisan lang:js --json
```

### Output an ES module

```shell
php artisan lang:js --module resources/js/messages.js
```

This only includes your messages, without the [Lang.js](https://github.com/rmariuzzo/lang.js) library.

### Create one file per language

```shell
php artisan lang:js public/js/messages.js --split
```

This creates `public/js/messages.en.js`, `public/js/messages.es.js`, etc. It can be combined with the other options. To load only the current language in a Blade view:

```blade
<script src="{{ asset('js/messages.' . app()->getLocale() . '.js') }}"></script>
```

> **Note:** Each file only has the messages of its language, so messages missing in that language can't be taken from another one.

### Using [Vite](https://laravel.com/docs/vite)

Install [Lang.js](https://github.com/rmariuzzo/lang.js):

```shell
npm install lang.js
```

Generate the messages before each build by updating the `scripts` in your `package.json`:

```json
"build": "php artisan lang:js --module resources/js/messages.js && vite build"
```

Then import them in your code:

```js
import Lang from 'lang.js';
import messages from './messages';

const lang = new Lang({ messages });

lang.get('messages.home');
```

With `--split`, you can load only the language you need:

```js
const locale = document.documentElement.lang; // Must match the name of the lang folder.
const { default: messages } = await import(`./messages.${locale}.js`);

const lang = new Lang({ messages, locale });
```

> **Note:** The import fails if there is no file for that language, so make sure to only use the languages your app supports.

## Configuration

First, publish the default package's configuration file running:

```shell
php artisan vendor:publish --provider="Mariuzzo\LaravelJsLocalization\LaravelJsLocalizationServiceProvider"
```

The configuration will be published to `config/localization-js.php`.

You may edit this file to define the messages you need in your Javascript code. Just edit the `messages` array in the config file. **Empty messages array will include all the language files in build**.

To include only the `pagination.php` and `validation.php` files:

```php
<?php

return [
    'messages' => [
        'pagination',
        'validation',
    ],
];
```

When the `messages` array is not empty, JSON files (e.g. `lang/es.json`) are left out. Add `*.json` to include them:

```php
'messages' => [
    'pagination',
    '*.json',
],
```

> **Note:** If your changes to this file have no effect, your configuration is probably cached. Run `php artisan config:clear` and generate the messages again.

### Including translations from packages

By default, only the messages found in your `lang` directory are converted. To include the ones from a package, add its name to `packages` in `config/localization-js.php`. For example, for [`spatie/laravel-backup`](https://github.com/spatie/laravel-backup):

```php
'packages' => ['backup'],
```

If you have overridden any of those messages in `lang/vendor/backup`, yours are used.

> **Note:** All the messages of the package, in all its languages, will be publicly available in the generated file.

You can also publish the messages instead, to include only the ones you keep:

```shell
php artisan vendor:publish --tag=backup-translations
```

They are copied to `lang/vendor/backup`. In both cases, the messages are available with the same key used in PHP:

```js
Lang.get('backup::notifications.backup_failed_subject', { application_name: 'My App' });
```

### Keeping unicode characters unescaped

By default, unicode characters are escaped (e.g. `\u4f60\u597d`). To keep them as they are (e.g. `你好`) and reduce the size of the generated file, enable this option in `config/localization-js.php`:

```php
'unescape_unicode' => true,
```

## Documentation

This is a quick guide to [Lang.js](https://github.com/rmariuzzo/lang.js), the JavaScript library included by `Laravel-JS-Localization` (a thin library highly inspired by Laravel's [`Translator`](https://api.laravel.com/docs/master/Illuminate/Translation/Translator.html) class).

 > 💁 Go to [Lang.js documentation](https://github.com/rmariuzzo/lang.js) to see all available methods.

### Getting a message

```js
Lang.get('messages.home');
```

### Getting a message from a JSON file

Messages from [JSON files](https://laravel.com/docs/localization#using-translation-strings-as-keys) (e.g. `lang/es.json`) are available with `__()`, like in Laravel:

```js
Lang.__('Welcome to our site');
```

You can also use the `strings` prefix with any other method, e.g. `Lang.get('strings.Welcome to our site')`.

### Getting a message with replacements

```js
Lang.get('messages.welcome', { name: 'Joe' });
```

### Changing the locale

By default, the locale is taken from the `lang` attribute of the `<html>` tag. To change it:

```js
Lang.setLocale('es');
```

### Checking if a message key exists

```js
Lang.has('messages.foo');
```

### Support for singular and plural message based on a count

```js
Lang.choice('messages.apples', 10);
```

### Calling the `choice` method with replacements

```js
Lang.choice('messages.apples', 10, { name: 'Joe' });
```

> 💁 Go to [Lang.js documentation](https://github.com/rmariuzzo/lang.js) to see all available methods.

## Want to contribute?

 1. Fork this repository and clone it.
 2. Create a [feature branch](https://docs.github.com/en/get-started/using-github/github-flow) from `master`: `git checkout -b feature-foo master`.
 3. Push your commits and create a pull request to `master`.

### Development setup

You will need PHP 8.2+ and Composer. Install the dependencies with:

```shell
composer install
```

### Testing

This project uses [Pest](https://pestphp.com). All tests are stored in the `tests` directory. To run them:

```shell
vendor/bin/pest
```

<div align=center>

Made with :heart: by [Rubens Mariuzzo](https://github.com/rmariuzzo).

[MIT license](LICENSE)

</div>

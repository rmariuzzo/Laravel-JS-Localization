<?php

return [

    /*
     * Set the names of files you want to add to generated javascript.
     * Otherwise all the files will be included.
     *
     * 'messages' => [
     *     'validation',
     *     'forum/thread',
     * ],
     *
     * Add '*.json' to also include the JSON files (e.g. lang/en.json).
     */
    'messages' => [],

    /*
     * The default path to use for the generated javascript.
     */
    'path' => public_path('messages.js'),

    /*
     * Set to true to keep unicode characters unescaped (e.g. "你好" instead of
     * "\u4f60\u597d"). This reduces the file size for non-latin languages.
     */
    'unescape_unicode' => false,

    /*
     * Set the names of the packages whose translations you want to include, as
     * used in PHP (e.g. 'backup' for __('backup::notifications.exception_title')).
     */
    'packages' => [],
];

<?php

/*
|--------------------------------------------------------------------------
| Attachments of the sequences
|--------------------------------------------------------------------------
|
| The files the trainer may attach to a sequence (editor, folder import),
| by extension. A refused extension wins over an accepted one.
|
| On a server, without changing this file (it comes with each release):
|   ATTACHMENTS_ACCEPTED="html,r"     adds accepted extensions; one that is
|                                     refused below by default is let through
|                                     (web pages open in a sandbox, the rest
|                                     is downloaded)
|   ATTACHMENTS_REFUSED="zip"         adds refused extensions (wins over all)
| in the .env file, then: php artisan config:cache
|
*/

$list = fn (string $key): array => array_values(array_filter(array_map(
    fn (string $extension) => strtolower(trim($extension, " .\t")),
    explode(',', (string) env($key, '')),
)));

return [

    /*
    | Accepted: extension => type announced to the browser. Extensions added
    | from the .env are announced as plain files (downloaded).
    */
    'accepted' => [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'odt' => 'application/vnd.oasis.opendocument.text',
        'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        'odp' => 'application/vnd.oasis.opendocument.presentation',
        'txt' => 'text/plain',
        'csv' => 'text/csv',
        'zip' => 'application/zip',
        'mp3' => 'audio/mpeg',
        'mp4' => 'video/mp4',
        // Python lessons: scripts and notebooks, downloaded.
        'py' => 'text/x-python',
        'ipynb' => 'application/x-ipynb+json',
        ...array_fill_keys($list('ATTACHMENTS_ACCEPTED'), 'application/octet-stream'),
    ],

    /*
    | Refused, even if accepted above: what a browser or a computer would
    | run when opened.
    */
    'refused' => [
        // The server's own choice (ATTACHMENTS_ACCEPTED) lifts a default refusal.
        ...array_values(array_diff([
            'php', 'phtml', 'phar', 'html', 'htm', 'xhtml', 'svg', 'js', 'mjs',
            'exe', 'msi', 'bat', 'cmd', 'com', 'scr', 'ps1', 'vbs', 'sh', 'jar', 'apk', 'dll',
        ], $list('ATTACHMENTS_ACCEPTED'))),
        ...$list('ATTACHMENTS_REFUSED'),
    ],

    /*
    | Opened in the browser; every other file is downloaded. Web pages
    | (html, htm) always open, in a sandbox (SequenceAttachment::PAGES);
    | SVG and scripts never do (NEVER_INLINE), whatever this says.
    */
    'inline' => ['pdf', 'txt', 'mp3', 'mp4'],

];

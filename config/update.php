<?php

return [

    'github' => [
        'owner' => env('GITHUB_REPO_OWNER', 'sainisoftravi'),
        'repo'  => env('GITHUB_REPO_NAME', 'helpdesk-System-oominieye'),
        'token' => env('GITHUB_ACCESS_TOKEN'),
    ],

    'temp_directory' => 'UPDATES',

    // Never overwritten by an update. A trailing "/" excludes a whole directory;
    // a bare file name (no "/") matches that name in any directory.
    'excluded_paths' => [
        '.env',
        'storage/app/private.key',
        'storage/app/public.key',
        'storage/backups/',
        'storage/logs/',
        'storage/framework/',
        'UPDATES/',
    ],

];

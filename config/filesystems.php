<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'throw' => false,
            'report' => false,
        ],

        /*
         * Disk publik untuk media katalog, hero, dan logo.
         *
         * Media publik harus disajikan web server/CDN, bukan PHP. `serve`
         * dimatikan secara bawaan; deployment membuat symlink
         * `public/storage -> storage/app/public` (atau memasang volume
         * bersama). Hanya bila symlink benar-benar tidak mungkin — misalnya
         * volume exFAT — nyalakan FILESYSTEM_STORAGE_SERVE=true sebagai
         * kompromi, dengan biaya satu worker PHP per gambar.
         *
         * 'url' sengaja berupa jalur relatif, bukan APP_URL absolut. APP_URL di
         * mesin ini masih menunjuk port 8000 sementara aplikasi dilayani di
         * 8090 dan lewat terowongan; URL absolut akan menghasilkan aset dari
         * asal yang berbeda dan diblokir CSP.
         */
        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => '/storage',
            'visibility' => 'public',
            // Produksi: biarkan web server/CDN menyajikan /storage langsung.
            // Aktifkan hanya bila symlink public/storage tidak mungkin dibuat
            // dan seluruh gambar harus melewati PHP.
            'serve' => (bool) env('FILESYSTEM_STORAGE_SERVE', false),
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];

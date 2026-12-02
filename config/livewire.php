<?php

/**
 * Only the settings we change from Livewire's defaults.
 * Temporary uploads allow up to 30 MB (the home page video is limited to 25 MB by the settings form itself).
 * Your PHP "upload_max_filesize" and "post_max_size" must also be at least 32M (see README).
 */
return [
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:30720'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['png', 'gif', 'bmp', 'svg', 'wav', 'mp4', 'mov', 'avi', 'wmv', 'mp3', 'm4a', 'jpg', 'jpeg', 'mpga', 'webp', 'wma'],
        'max_upload_time' => 10,
        'cleanup' => true,
    ],
];
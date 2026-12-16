<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Profile photos
    |--------------------------------------------------------------------------
    |
    | Photos are public files so the web server (and Cloudflare) can send them
    | without running PHP. Each upload gets a new file name, so browsers may keep
    | a photo for a year. Set AVATARS_DISK=s3 to keep them on S3 instead.
    |
    */

    'disk' => env('AVATARS_DISK', 'public'),

    'directory' => 'avatars',

    // Largest photo a user may upload, in kilobytes.
    'max_kb' => (int) env('ATTACHMENTS_MAX_KB', 2048),

    // Photos are cropped to a square this many pixels wide (4x the largest avatar on screen)...
    'size' => 256,

    // ...and saved as WebP at this quality (0-100). The result is usually 10–20 KB.
    'quality' => 80,

    // Photo types users may upload. No SVG: it can carry scripts. No GIF: avatars do not move.
    'extensions' => ['jpg', 'jpeg', 'png', 'webp'],

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Task attachments
    |--------------------------------------------------------------------------
    |
    | Files are stored privately and only served to users who can see the task.
    | Set ATTACHMENTS_DISK=s3 to keep them on S3 (or any S3-compatible storage).
    |
    */

    'disk' => env('ATTACHMENTS_DISK', 'local'),

    // Largest file a user may upload, in kilobytes. Bigger files are refused before they are stored.
    'max_kb' => (int) env('ATTACHMENTS_MAX_KB', 2048),

    // Most files on one task.
    'max_per_task' => (int) env('ATTACHMENTS_MAX_PER_TASK', 20),

    // File types users may upload. No SVG or HTML: they can carry scripts.
    'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip'],

    'images' => [
        // Photos and screenshots are shrunk to this many pixels on the longest side...
        'max_dimension' => (int) env('ATTACHMENTS_IMAGE_MAX_DIMENSION', 1920),

        // ...and saved as WebP at this quality (0-100).
        'quality' => (int) env('ATTACHMENTS_IMAGE_QUALITY', 75),

        // Images with more pixels than this are refused, to keep server memory safe.
        'max_pixels' => 25_000_000,
    ],

];

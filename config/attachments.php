<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Attachment Limit
    |--------------------------------------------------------------------------
    |
    | Maximum attachment size in kilobytes. The application validation, Inertia
    | shared props, and frontend labels all read this value so the advertised
    | limit stays consistent. PHP's upload_max_filesize/post_max_size and the
    | web server request-body limit must be configured to accept this size.
    |
    */

    'max_size_kb' => (int) env('ATTACHMENT_MAX_SIZE_KB', 5120),

    /*
    |--------------------------------------------------------------------------
    | Allowed Attachment Extensions
    |--------------------------------------------------------------------------
    |
    | These extensions are also reflected in the frontend file picker and
    | enforced by server-side mime validation.
    |
    */

    'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],

];

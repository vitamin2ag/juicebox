<?php

declare(strict_types=1);

return [

    /*
    |----------------------------------------------------------------------
    | Enable Email Encryption
    |----------------------------------------------------------------------
    |
    | Master switch for the `encrypt_email` modifier and the
    | {{ juicebox::email_encryption }} tag. When disabled, the modifier
    | returns the email address unchanged and the tag renders nothing.
    |
    | Accepted values: true, false
    |
    */

    'enabled' => env('JUICEBOX_EMAIL_ENCRYPTION_ENABLED', true),

];

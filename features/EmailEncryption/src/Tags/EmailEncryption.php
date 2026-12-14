<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\EmailEncryption\Tags;

use Statamic\Tags\Tags;

class EmailEncryption extends Tags
{
    public function index(): string
    {
        if (! config('juicebox.email_encryption.enabled')) {
            return '';
        }

        $nonce = $this->params->get('nonce');

        return view('email-encryption::script', ['nonce' => is_string($nonce) ? $nonce : ''])->render();
    }
}

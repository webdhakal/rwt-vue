<?php

namespace App\Services;

use Illuminate\Support\Str;

class EncryptionService
{
    private string $secretKey;
    private string $cipher = 'AES-256-CBC';
    private int $ivLength;

    public function __construct()
    {
        // Use your application key as the basis for the secret key.
        $this->secretKey = hash('sha256', config('app.key'));
        $this->ivLength  = openssl_cipher_iv_length($this->cipher);
    }

    public function encrypt(string $data): string
    {
        $iv        = random_bytes($this->ivLength);
        $encrypted = openssl_encrypt($data, $this->cipher, $this->secretKey, 0, $iv);
        $encoded   = base64_encode($iv . $encrypted);

        return $this->sanitizeFilename($encoded);
    }

    private function sanitizeFilename(string $encoded): string
    {
        return Str::of($encoded)
            ->replace(['+', '/', '=', '-', '_'], '')           // Remove specific symbols
            ->replaceMatches('/[^\pL\pN\s]/u', '')             // Remove emojis and other symbols
            ->__toString();
    }
}

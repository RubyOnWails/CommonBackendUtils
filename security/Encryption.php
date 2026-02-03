<?php

namespace CommonBackendUtils\security;

class Encryption
{
    private string $key;
    private string $cipher = 'aes-256-gcm';

    public function __construct(string $key)
    {
        // Ensure key is 32 bytes for aes-256
        $this->key = substr(hash('sha256', $key, true), 0, 32);
    }

    public function encrypt(string $plaintext): string
    {
        $iv = random_bytes(openssl_cipher_iv_length($this->cipher));
        $tag = "";
        $ciphertext = openssl_encrypt($plaintext, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        
        return base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $payload): ?string
    {
        $data = base64_decode($payload);
        $ivLen = openssl_cipher_iv_length($this->cipher);
        $tagLen = 16; // GCM tag length

        if (strlen($data) < $ivLen + $tagLen) {
            return null;
        }

        $iv = substr($data, 0, $ivLen);
        $tag = substr($data, $ivLen, $tagLen);
        $ciphertext = substr($data, $ivLen + $tagLen);

        $plaintext = openssl_decrypt($ciphertext, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        return $plaintext !== false ? $plaintext : null;
    }
}

<?php

use Aws\Kms\KmsClient;

// AWS KMS client using the EC2 IAM role.
function kms_client(): KmsClient
{
    static $client = null;

    if ($client === null) {
        $client = new KmsClient([
            'version' => 'latest',
            'region' => config('AWS_REGION', 'eu-central-1'),
        ]);
    }

    return $client;
}

// KMS key identifier from environment configuration.
function kms_key_arn(): string
{
    $arn = config('KMS_KEY_ARN', '');

    if ($arn === '') {
        throw new RuntimeException('KMS key is not configured.');
    }

    return $arn;
}

// Encrypt a capsule message using envelope encryption.
function encrypt_message(string $message): array
{
    $result = kms_client()->generateDataKey([
        'KeyId' => kms_key_arn(),
        'KeySpec' => 'AES_256',
    ]);

    $dataKey = $result['Plaintext'];
    $iv = random_bytes(12);
    $tag = '';

    try {
        $ciphertext = openssl_encrypt(
            $message,
            'aes-256-gcm',
            $dataKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Message encryption failed.');
        }

        return [
            'ciphertext' => base64_encode($ciphertext),
            'encrypted_key' => base64_encode($result['CiphertextBlob']),
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
        ];
    } finally {
        unset($dataKey, $result);
    }
}

// Decrypt a capsule message using AWS KMS.
function decrypt_message(
    string $ciphertext,
    string $encryptedKey,
    string $iv,
    string $tag
): string {
    $ciphertext = base64_decode($ciphertext, true);
    $encryptedKey = base64_decode($encryptedKey, true);
    $iv = base64_decode($iv, true);
    $tag = base64_decode($tag, true);

    if ($ciphertext === false || $encryptedKey === false ||
        $iv === false || $tag === false ||
        strlen($iv) !== 12 || strlen($tag) !== 16) {
        throw new RuntimeException('Invalid encrypted message.');
    }

    $result = kms_client()->decrypt([
        'KeyId' => kms_key_arn(),
        'CiphertextBlob' => $encryptedKey,
    ]);

    $dataKey = $result['Plaintext'];

    try {
        $message = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $dataKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($message === false) {
            throw new RuntimeException('Message decryption failed.');
        }

        return $message;
    } finally {
        unset($dataKey, $result);
    }
}

<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../src/bootstrap.php';

$pdo = db();
$pdo->beginTransaction();

try {
    $pdo->exec('LOCK TABLE capsules IN SHARE ROW EXCLUSIVE MODE');

    $capsules = db_query(
        'SELECT id, message FROM capsules
         WHERE message_ciphertext IS NULL
           AND message_encrypted_key IS NULL
           AND message_iv IS NULL
           AND message_tag IS NULL
         ORDER BY id FOR UPDATE'
    )->fetchAll();

    $count = 0;

    foreach ($capsules as $capsule) {
        $encrypted = encrypt_message($capsule['message']);

        $decrypted = decrypt_message(
            $encrypted['ciphertext'],
            $encrypted['encrypted_key'],
            $encrypted['iv'],
            $encrypted['tag']
        );

        if ($decrypted !== $capsule['message']) {
            throw new RuntimeException('Verification failed.');
        }

        db_query(
            "UPDATE capsules SET
                message_ciphertext = ?,
                message_encrypted_key = ?,
                message_iv = ?,
                message_tag = ?,
                message = ''
             WHERE id = ?",
            [
                $encrypted['ciphertext'],
                $encrypted['encrypted_key'],
                $encrypted['iv'],
                $encrypted['tag'],
                $capsule['id'],
            ]
        );

        $count++;
        echo "Capsule " . $capsule['id'] . ": verified\n";
    }

    $pdo->commit();

    echo "\nMigrated capsules: $count\n";
    echo "Migration: SUCCESS\n";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Migration: FAILED\n";
    echo "Transaction rolled back.\n";
    echo "Error type: " . get_class($e) . "\n";
    exit(1);
}

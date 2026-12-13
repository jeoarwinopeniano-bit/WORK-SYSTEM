<?php
declare(strict_types=1);

require_once __DIR__ . '/mail.php';

function ensure_email_verification_schema(): void
{
    static $schema_ready = false;
    if ($schema_ready) {
        return;
    }

    db()->exec('ALTER TABLE users
        ADD COLUMN IF NOT EXISTS email_verified_at DATETIME NULL DEFAULT NULL,
        ADD COLUMN IF NOT EXISTS email_verification_code_hash VARCHAR(255) NULL DEFAULT NULL,
        ADD COLUMN IF NOT EXISTS email_verification_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN IF NOT EXISTS email_verification_expires_at DATETIME NULL DEFAULT NULL');

    $schema_ready = true;
}

function issue_verification_code(array $user): void
{
    ensure_email_verification_schema();
    $code = (string) random_int(100000, 999999);
    $code_hash = password_hash($code, PASSWORD_DEFAULT);
    $connection = db();
    $query = $connection->prepare('SELECT email_verification_code_hash, email_verification_attempts, email_verification_expires_at FROM users WHERE id = ?');
    $query->execute([$user['id']]);
    $previous = $query->fetch();

    if (!$previous) {
        throw new RuntimeException('The account could not be found.');
    }

    $query = $connection->prepare('UPDATE users
        SET email_verification_code_hash = ?,
            email_verification_attempts = 0,
            email_verification_expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 MINUTE)
        WHERE id = ?');
    $query->execute([$code_hash, $user['id']]);

    try {
        send_verification_code($user['email'], $user['name'], $code);
    } catch (Throwable $exception) {
        // If delivery fails, keep the previous working code instead of stranding the user.
        $restore = $connection->prepare('UPDATE users
            SET email_verification_code_hash = ?,
                email_verification_attempts = ?,
                email_verification_expires_at = ?
            WHERE id = ? AND email_verification_code_hash = ?');
        $restore->execute([
            $previous['email_verification_code_hash'],
            $previous['email_verification_attempts'],
            $previous['email_verification_expires_at'],
            $user['id'],
            $code_hash,
        ]);
        throw $exception;
    }
}

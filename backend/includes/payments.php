<?php
declare(strict_types=1);

function down_payment_copies(): int
{
    return (int) (db()->query("SELECT value FROM settings WHERE name = 'down_payment_copies'")->fetchColumn() ?: 20);
}

function needs_payment(int $userId): bool
{
    $stmt = db()->prepare("SELECT COALESCE(SUM(copies), 0) FROM print_jobs WHERE user_id = ? AND status IN ('queued','printing')");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn() >= down_payment_copies();
}

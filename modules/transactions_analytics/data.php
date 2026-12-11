<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('admin');
function m7money($value): string { return 'RM ' . number_format((float)$value, 2); }
function m7stats(PDO $pdo): array {
    return $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN status='completed' THEN total_amount ELSE 0 END),0) AS revenue, COUNT(CASE WHEN status='completed' THEN 1 END) AS completed, COUNT(CASE WHEN status='pending' THEN 1 END) AS pending, COUNT(CASE WHEN status='failed' THEN 1 END) AS failed FROM transactions")->fetch();
}

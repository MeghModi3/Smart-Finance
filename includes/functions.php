<?php
declare(strict_types=1);

/**
 * Prevent XSS attacks by sanitizing string outputs
 */
function sanitize(?string $data): string {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format numerical amounts to regional currency
 */
function format_currency(float $amount, string $symbol = APP_CURRENCY): string {
    return $symbol . ' ' . number_format($amount, 2);
}

/**
 * Format SQL dates into human-friendly dates
 */
function format_date(string $dateStr): string {
    return date('d M, Y', strtotime($dateStr));
}

/**
 * Clean JSON API response helper
 */
function json_response(bool $status, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}
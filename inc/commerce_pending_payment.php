<?php
declare(strict_types=1);

const PENDING_PAYMENT_COOKIE = 'inos_pending_payment';
const PENDING_PAYMENT_COOKIE_DAYS = 400;

function pending_payment_encode(int $paymentId, string $accessToken): string
{
    if ($paymentId < 1 || !preg_match('/^[a-f0-9]{64}$/', $accessToken)) {
        throw new InvalidArgumentException('Kredensial pembayaran tidak valid.');
    }
    return $paymentId . '.' . $accessToken;
}

function pending_payment_decode(?string $value): ?array
{
    if (!is_string($value) || !preg_match('/^([1-9][0-9]*)\.([a-f0-9]{64})$/', $value, $matches)) return null;
    $paymentId = filter_var($matches[1], FILTER_VALIDATE_INT);
    if (!$paymentId || $paymentId < 1) return null;
    return ['payment_id' => (int) $paymentId, 'access_token' => $matches[2]];
}

function pending_payment_is_recoverable(array $payment): bool
{
    return ($payment['order_status'] ?? '') === 'pending'
        && ($payment['payment_status'] ?? '') === 'pending'
        && ($payment['review_status'] ?? '') === 'awaiting_upload';
}

function pending_payment_is_secure_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') return true;
    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function pending_payment_remember(int $paymentId, string $accessToken): void
{
    $value = pending_payment_encode($paymentId, $accessToken);
    setcookie(PENDING_PAYMENT_COOKIE, $value, [
        'expires' => time() + PENDING_PAYMENT_COOKIE_DAYS * 86400,
        'path' => '/',
        'secure' => pending_payment_is_secure_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[PENDING_PAYMENT_COOKIE] = $value;
}

function pending_payment_forget(): void
{
    setcookie(PENDING_PAYMENT_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => pending_payment_is_secure_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[PENDING_PAYMENT_COOKIE]);
}

function pending_payment_current(): ?array
{
    return pending_payment_decode(is_string($_COOKIE[PENDING_PAYMENT_COOKIE] ?? null) ? $_COOKIE[PENDING_PAYMENT_COOKIE] : null);
}

function pending_payment_url(string $basePath, array $credentials): string
{
    return rtrim($basePath, '/') . '/pages/products/qris-payment?payment=' . (int) $credentials['payment_id']
        . '&token=' . rawurlencode((string) $credentials['access_token']);
}

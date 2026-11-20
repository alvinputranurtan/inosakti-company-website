<?php
declare(strict_types=1);

function qris_is_valid_unique_code(int $code): bool
{
    return $code >= 100 && $code <= 999;
}

function qris_total_with_unique_code(int $baseAmount, int $code): int
{
    if ($baseAmount < 0 || !qris_is_valid_unique_code($code)) {
        throw new InvalidArgumentException('Nominal atau kode QRIS tidak valid.');
    }
    return $baseAmount + $code;
}

function qris_generate_access_token(): string
{
    return bin2hex(random_bytes(32));
}

function qris_payment_proof_upload_dir(): string
{
    return dirname(__DIR__) . '/assets/uploads/payment-proofs';
}

function qris_asset_version(string $path): string
{
    $modifiedAt = @filemtime($path);
    return $modifiedAt === false ? '1' : (string) $modifiedAt;
}

function qris_proof_extension(int $uploadError, int $size, string $mime): ?string
{
    if ($uploadError !== UPLOAD_ERR_OK || $size < 1 || $size > 5 * 1024 * 1024) return null;
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ][$mime] ?? null;
}

function qris_find_available_code(mysqli $db): int
{
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $code = random_int(100, 999);
        $stmt = $db->prepare("SELECT id FROM qris_payment_proofs WHERE unique_code = ? AND review_status IN ('awaiting_upload', 'submitted') LIMIT 1");
        if (!$stmt) {
            throw new RuntimeException('QRIS belum siap digunakan.');
        }
        $stmt->bind_param('i', $code);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if (!$exists) {
            return $code;
        }
    }
    throw new RuntimeException('Kode pembayaran sedang penuh, silakan coba lagi.');
}

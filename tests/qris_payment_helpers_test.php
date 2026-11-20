<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/commerce_qris.php';

if (qris_total_with_unique_code(500000, 724) !== 500724) {
    fwrite(STDERR, "Unique QRIS total calculation failed.\n");
    exit(1);
}

if (!qris_is_valid_unique_code(724) || qris_is_valid_unique_code(99) || qris_is_valid_unique_code(1000)) {
    fwrite(STDERR, "Unique QRIS code validation failed.\n");
    exit(1);
}

if (qris_proof_extension(UPLOAD_ERR_OK, 1024, 'image/png') !== 'png'
    || qris_proof_extension(UPLOAD_ERR_OK, 1024, 'image/jpeg') !== 'jpg'
    || qris_proof_extension(UPLOAD_ERR_OK, 1024, 'image/webp') !== 'webp'
    || qris_proof_extension(UPLOAD_ERR_OK, 6 * 1024 * 1024, 'image/png') !== null
    || qris_proof_extension(UPLOAD_ERR_OK, 1024, 'application/pdf') !== null
    || qris_proof_extension(UPLOAD_ERR_NO_FILE, 0, '') !== null) {
    fwrite(STDERR, "QRIS proof validation failed.\n");
    exit(1);
}

$qrisPath = __DIR__ . '/../assets/img/qris.png';
if (qris_asset_version($qrisPath) !== (string) filemtime($qrisPath)) {
    fwrite(STDERR, "QRIS asset version validation failed.\n");
    exit(1);
}

echo "QRIS payment helper validation passed.\n";

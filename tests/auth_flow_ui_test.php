<?php
declare(strict_types=1);
$source = file_get_contents(__DIR__ . '/../login.php') ?: '';
$required = [
    "require_once __DIR__ . '/inc/account_ui.php'",
    'account_ui_mask_email(',
    'role="alert"',
    'aria-live="polite"',
    'Tampilkan password',
    'Kembali ubah data',
];
foreach ($required as $needle) {
    if (!str_contains($source, $needle)) { fwrite(STDERR, "Missing auth UX contract: $needle\n"); exit(1); }
}
if (str_contains($source, 'Show password') || str_contains($source, 'Remember me')) {
    fwrite(STDERR, "Authentication UI still contains inconsistent English copy.\n"); exit(1);
}
echo "Authentication flow UI validation passed.\n";

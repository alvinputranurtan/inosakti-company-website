<?php
declare(strict_types=1);
$source = file_get_contents(__DIR__ . '/../admin/inc/bootstrap/mail_otp.php') ?: '';
foreach (['hash(\'sha256\', $otp)', 'hash_equals', 'ADMIN_OTP_MAX_ATTEMPTS', 'ADMIN_OTP_TTL_SECONDS', 'admin_is_local_env()'] as $needle) {
    if (!str_contains($source, $needle)) { fwrite(STDERR, "OTP security guard missing: $needle\n"); exit(1); }
}
if (preg_match('/admin_log_otp_event\([^;]*\$otp\s*[,)]/s', $source)) {
    fwrite(STDERR, "Raw OTP must not be sent to event logging.\n"); exit(1);
}
echo "OTP security regression validation passed.\n";

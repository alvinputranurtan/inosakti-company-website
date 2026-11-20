<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/account_ui.php';

if (account_ui_mask_email('alvin@example.com') !== 'a***n@example.com') {
    fwrite(STDERR, "Email masking failed.\n"); exit(1);
}
if (account_ui_mask_email('a@example.com') !== 'a***@example.com') {
    fwrite(STDERR, "Short email masking failed.\n"); exit(1);
}
$state = account_ui_flow_state(['flow' => 'unknown', 'register_request_id' => 3, 'forgot_request_id' => 0]);
if ($state['flow'] !== 'login' || $state['has_register_otp'] !== true || $state['has_forgot_otp'] !== false) {
    fwrite(STDERR, "Account flow normalization failed.\n"); exit(1);
}
$otp = account_ui_flow_state(['flow' => 'register_otp', 'register_request_id' => 3, 'otp_expires_at' => '2026-07-12 12:00:00']);
if ($otp['flow'] !== 'register_otp' || $otp['otp_expires_at'] === '') {
    fwrite(STDERR, "OTP flow metadata failed.\n"); exit(1);
}
echo "Account UI domain validation passed.\n";

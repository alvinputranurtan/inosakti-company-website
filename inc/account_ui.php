<?php
declare(strict_types=1);

function account_ui_mask_email(string $email): string
{
    $email = trim(strtolower($email));
    if (!str_contains($email, '@')) return '***';
    [$local, $domain] = explode('@', $email, 2);
    if ($local === '' || $domain === '') return '***';
    $visible = mb_strlen($local) > 1 ? mb_substr($local, 0, 1) . '***' . mb_substr($local, -1) : $local . '***';
    return $visible . '@' . $domain;
}

function account_ui_flow_state(array $input): array
{
    $allowed = ['login', 'register', 'register_otp', 'forgot', 'forgot_otp', 'success'];
    $flow = in_array(($input['flow'] ?? ''), $allowed, true) ? (string)$input['flow'] : 'login';
    return [
        'flow' => $flow,
        'has_register_otp' => (int)($input['register_request_id'] ?? 0) > 0,
        'has_forgot_otp' => (int)($input['forgot_request_id'] ?? 0) > 0,
        'otp_expires_at' => trim((string)($input['otp_expires_at'] ?? '')),
    ];
}

function account_ui_flow_label(string $flow): string
{
    return [
        'login'=>'Masuk ke akun','register'=>'Buat akun baru','register_otp'=>'Verifikasi pendaftaran',
        'forgot'=>'Pulihkan akun','forgot_otp'=>'Verifikasi pemulihan','success'=>'Berhasil',
    ][$flow] ?? 'Masuk ke akun';
}

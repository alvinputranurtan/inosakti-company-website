<?php
declare(strict_types=1);

require_once __DIR__ . '/../../inc/config.php';
require_once __DIR__ . '/../../inc/commerce_cart.php';
require_once __DIR__ . '/../../inc/commerce_checkout.php';
require_once __DIR__ . '/../../inc/commerce_pending_payment.php';

$db = new mysqli((string) $dbConfig['host'], (string) $dbConfig['user'], (string) $dbConfig['pass'], (string) $dbConfig['name'], (int) $dbConfig['port']);
inosakti_init_db_connection($db);
checkout_expire_pending_orders($db);
$error = '';
$input = ['order_number' => '', 'email' => '', 'phone' => ''];

$remembered = pending_payment_current();
if ($remembered) {
    $pending = checkout_find_pending_payment_by_token($db, $remembered['payment_id'], $remembered['access_token']);
    if ($pending) {
        header('Location: ' . pending_payment_url($basePath, $remembered));
        exit;
    }
    pending_payment_forget();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = checkout_normalize_recovery_input(
        (string) ($_POST['order_number'] ?? ''),
        (string) ($_POST['email'] ?? ''),
        (string) ($_POST['phone'] ?? '')
    );
    if (!cart_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $pending = checkout_find_pending_payment($db, $input['order_number'], $input['email'], $input['phone']);
        if ($pending) {
            pending_payment_remember((int) $pending['payment_id'], (string) $pending['access_token']);
            header('Location: ' . pending_payment_url($basePath, $pending));
            exit;
        }
        $error = 'Pesanan pending tidak ditemukan. Periksa kembali nomor pesanan, email, dan nomor telepon.';
    }
}

$pageTitle = 'Lanjutkan Pembayaran | InoSakti';
include __DIR__ . '/../../inc/header.php';
?>
<div class="h-16"></div>
<main class="bg-slate-50 min-h-screen py-8 sm:py-12">
  <div class="container mx-auto max-w-xl px-3 sm:px-6">
    <section class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 shadow-sm">
      <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary flex items-center justify-center mb-4"><span class="material-symbols-outlined text-3xl">receipt_long</span></div>
      <h1 class="text-xl sm:text-2xl font-extrabold">Lanjutkan pembayaran</h1>
      <p class="text-sm text-slate-500 mt-2">Pesanan tanpa bukti tetap tersimpan. Masukkan data yang sama seperti saat checkout untuk membuka kembali pembayaran QRIS.</p>
      <?php if ($error !== ''): ?><div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="post" class="mt-6 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(cart_csrf_token()) ?>">
        <label class="block text-xs font-bold text-slate-600">Nomor pesanan<input class="form-input mt-1 uppercase" name="order_number" value="<?= htmlspecialchars($input['order_number']) ?>" placeholder="INO-20260711-ABC123" required></label>
        <label class="block text-xs font-bold text-slate-600">Email checkout<input class="form-input mt-1" type="email" name="email" value="<?= htmlspecialchars($input['email']) ?>" required></label>
        <label class="block text-xs font-bold text-slate-600">Nomor telepon checkout<input class="form-input mt-1" name="phone" value="<?= htmlspecialchars($input['phone']) ?>" required></label>
        <button class="w-full rounded-xl bg-primary text-white py-3 font-bold">Buka pembayaran QRIS</button>
      </form>
      <p class="text-xs text-slate-500 mt-5">Pemulihan hanya tersedia sebelum bukti pembayaran dikirim atau pesanan dibatalkan.</p>
    </section>
  </div>
</main>
<?php include __DIR__ . '/../../inc/footer.php'; ?>

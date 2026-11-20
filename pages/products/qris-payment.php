<?php
declare(strict_types=1);

require_once __DIR__ . '/../../inc/config.php';
require_once __DIR__ . '/../../inc/commerce_qris.php';
require_once __DIR__ . '/../../inc/commerce_cart.php';
require_once __DIR__ . '/../../inc/commerce_pending_payment.php';
require_once __DIR__ . '/../../inc/commerce_checkout.php';

$db = new mysqli((string)$dbConfig['host'], (string)$dbConfig['user'], (string)$dbConfig['pass'], (string)$dbConfig['name'], (int)$dbConfig['port']);
inosakti_init_db_connection($db);
checkout_expire_pending_orders($db);
$paymentId = (int)($_GET['payment'] ?? 0);
$token = (string)($_GET['token'] ?? '');
$payment = null;
$items = [];
$error = '';

if ($paymentId > 0 && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $db->prepare("SELECT q.*,p.payment_status,p.amount,o.id order_id,o.order_number,o.subtotal,o.shipping_cost,o.grand_total,o.status order_status,o.payment_expires_at,c.full_name,c.email,c.phone,a.address_line,a.city,a.province,a.postal_code,s.courier,s.service FROM qris_payment_proofs q JOIN payments p ON p.id=q.payment_id JOIN orders o ON o.id=p.order_id JOIN customers c ON c.id=o.customer_id LEFT JOIN customer_addresses a ON a.order_id=o.id LEFT JOIN shipments s ON s.order_id=o.id WHERE q.payment_id=? AND q.access_token=? LIMIT 1");
    $stmt->bind_param('is', $paymentId, $token);
    $stmt->execute();
    $payment = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($payment) {
        $stmt = $db->prepare('SELECT product_name,qty,unit_price,line_total FROM order_items WHERE order_id=? ORDER BY id');
        $stmt->bind_param('i', $payment['order_id']);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

$isRecoverable = $payment ? pending_payment_is_recoverable($payment) : false;
$remembered = pending_payment_current();
if ($isRecoverable) {
    pending_payment_remember($paymentId, $token);
} elseif ($remembered && $remembered['payment_id'] === $paymentId && hash_equals($remembered['access_token'], $token)) {
    pending_payment_forget();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $payment && $isRecoverable && ($_POST['action'] ?? '') === 'cancel') {
    if (!cart_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (checkout_cancel_pending_payment($db, $paymentId, $token, 'cancelled', 'Dibatalkan oleh customer.')) {
        pending_payment_forget();
        header('Location: ' . $basePath . '/pages/products/qris-payment?payment=' . $paymentId . '&token=' . rawurlencode($token));
        exit;
    } else {
        $error = 'Pembayaran tidak lagi dapat dibatalkan.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $payment && $isRecoverable) {
    $bank = trim((string)($_POST['sender_bank'] ?? ''));
    $sender = trim((string)($_POST['sender_name'] ?? ''));
    $file = $_FILES['proof'] ?? null;
    $mime = $file && is_uploaded_file($file['tmp_name']) ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
    $extension = $file ? qris_proof_extension((int)$file['error'], (int)$file['size'], (string)$mime) : null;
    if (!cart_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($bank === '' || $sender === '' || !$file || !is_uploaded_file($file['tmp_name']) || $extension === null) {
        $error = 'Isi bank dan nama pengirim, lalu unggah JPG, PNG, atau WebP maksimal 5 MB.';
    } else {
        $dir = qris_payment_proof_upload_dir();
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $filename = 'qris-' . $paymentId . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
        if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            $path = 'assets/uploads/payment-proofs/' . $filename;
            $oldPath = (string)($payment['proof_path'] ?? '');
            $stmt = $db->prepare("UPDATE qris_payment_proofs SET sender_bank=?,sender_name=?,proof_path=?,review_status='submitted',review_note=NULL WHERE payment_id=? AND access_token=? AND review_status='awaiting_upload'");
            $stmt->bind_param('sssis', $bank, $sender, $path, $paymentId, $token);
            $stmt->execute();
            $changed = $stmt->affected_rows;
            $stmt->close();
            if ($changed === 1) {
                if ($oldPath !== '' && basename($oldPath) !== $filename) {
                    $oldFile = $dir . '/' . basename($oldPath);
                    if (is_file($oldFile)) unlink($oldFile);
                }
                pending_payment_forget();
                header('Location: ' . $basePath . '/pages/products/qris-payment?payment=' . $paymentId . '&token=' . rawurlencode($token));
                exit;
            }
            unlink($dir . '/' . $filename);
            $error = 'Bukti pembayaran tidak lagi dapat diperbarui.';
        } else {
            $error = 'Bukti pembayaran gagal disimpan.';
        }
    }
}

$pageTitle = 'Pembayaran QRIS | InoSakti';
include __DIR__ . '/../../inc/header.php';
$statusLabels = [
    'awaiting_upload' => 'Belum valid — bukti belum dikirim',
    'submitted' => 'Menunggu verifikasi admin',
    'approved' => 'Pembayaran disetujui',
    'rejected' => 'Bukti ditolak',
    'cancelled' => 'Dibatalkan oleh customer',
    'expired' => 'Waktu pembayaran habis',
];
$statusLabel = $payment ? ($statusLabels[$payment['review_status']] ?? $payment['review_status']) : '';
if ($payment && $payment['order_status'] === 'cancelled' && !in_array($payment['review_status'], ['cancelled','expired'], true)) $statusLabel = 'Pesanan dibatalkan';
$qrisImageVersion = qris_asset_version(__DIR__ . '/../../assets/img/qris.png');
?>
<div class="h-16"></div>
<main class="bg-slate-50 min-h-screen py-6 sm:py-10"><div class="container mx-auto max-w-5xl px-3 sm:px-6">
<?php if (!$payment): ?>
  <div class="bg-white border rounded-xl p-12 text-center"><span class="material-symbols-outlined text-5xl text-slate-300">lock</span><h1 class="font-bold text-xl mt-3">Pembayaran tidak ditemukan</h1><p class="text-sm text-slate-500 mt-2">Pastikan tautan pembayaran lengkap atau pulihkan pesanan menggunakan data checkout.</p><a class="inline-block mt-4 text-primary font-bold" href="<?= $basePath ?>/pages/products/order-payment">Cari pesanan pending</a></div>
<?php else: ?>
  <div class="mb-5"><h1 class="text-xl sm:text-2xl font-extrabold">Pembayaran QRIS</h1><p class="text-sm text-slate-500">Pesanan <?= htmlspecialchars((string)$payment['order_number']) ?></p></div>
  <?php if ($error): ?><div class="mb-4 bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl text-sm"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($isRecoverable): ?><div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 flex items-center justify-between gap-4"><div><b class="text-red-800">Batas pembayaran</b><p class="text-xs text-red-600 mt-1">Pesanan otomatis dibatalkan jika bukti belum dikirim.</p></div><div id="paymentCountdown" data-expires="<?= htmlspecialchars(date(DATE_ATOM, strtotime((string)$payment['payment_expires_at']))) ?>" class="font-black text-xl text-red-700 tabular-nums">30:00</div></div><?php endif; ?>
  <?php if ($isRecoverable): ?><div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 p-4 rounded-xl text-sm"><b>Pesanan belum valid.</b> Data dan stok sudah disimpan, tetapi pesanan baru dapat diverifikasi setelah bukti pembayaran dikirim. Simpan nomor pesanan <b><?= htmlspecialchars((string)$payment['order_number']) ?></b>; pembayaran dapat dibuka kembali melalui <a class="underline font-bold" href="<?= $basePath ?>/pages/products/order-payment">Cari Pesanan</a>.</div><?php endif; ?>
  <div class="grid lg:grid-cols-[1fr_360px] gap-5 items-start">
    <div class="space-y-4">
      <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5"><h2 class="font-bold mb-3">Produk Dipesan</h2><?php foreach ($items as $item): ?><div class="flex justify-between gap-3 py-3 border-t border-slate-100 text-sm"><span><?= htmlspecialchars((string)$item['product_name']) ?><small class="block text-slate-500"><?= (int)$item['qty'] ?> × Rp<?= number_format((float)$item['unit_price'], 0, ',', '.') ?></small></span><b>Rp<?= number_format((float)$item['line_total'], 0, ',', '.') ?></b></div><?php endforeach; ?></section>
      <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5"><h2 class="font-bold mb-3">Pengiriman</h2><p class="text-sm"><b><?= htmlspecialchars((string)$payment['full_name']) ?> · <?= htmlspecialchars((string)$payment['phone']) ?></b><br><?= htmlspecialchars(trim(implode(', ', array_filter([$payment['address_line'], $payment['city'], $payment['province'], $payment['postal_code']])))) ?></p><p class="text-xs text-slate-500 mt-3"><?= htmlspecialchars((string)$payment['courier']) ?> · <?= htmlspecialchars((string)$payment['service']) ?></p></section>
      <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5">
        <div class="flex justify-between gap-3 items-center"><h2 class="font-bold">Status pembayaran</h2><span class="px-3 py-1 rounded-full text-xs font-bold <?= $payment['review_status'] === 'approved' ? 'bg-emerald-100 text-emerald-700' : (($payment['review_status'] === 'rejected' || $payment['order_status'] === 'cancelled') ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?>"><?= htmlspecialchars($statusLabel) ?></span></div>
        <?php if ($payment['review_note']): ?><p class="mt-3 text-sm text-red-600">Catatan admin: <?= htmlspecialchars((string)$payment['review_note']) ?></p><?php endif; ?>
        <?php if ($isRecoverable): ?>
          <form method="post" enctype="multipart/form-data" class="mt-5 grid sm:grid-cols-2 gap-3"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(cart_csrf_token()) ?>"><label class="text-xs font-bold">Bank / e-wallet pengirim<input class="form-input mt-1" name="sender_bank" required value="<?= htmlspecialchars((string)$payment['sender_bank']) ?>"></label><label class="text-xs font-bold">Nama pemilik rekening / akun<input class="form-input mt-1" name="sender_name" required value="<?= htmlspecialchars((string)$payment['sender_name']) ?>"></label><label class="sm:col-span-2 text-xs font-bold">Bukti transfer<input class="form-input mt-1" type="file" name="proof" accept="image/jpeg,image/png,image/webp" required></label><button class="sm:col-span-2 bg-primary text-white py-3 rounded-lg font-bold">Kirim bukti pembayaran</button></form>
          <form method="post" class="mt-3" onsubmit="return confirm('Batalkan pesanan ini dan kembalikan stok?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(cart_csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><button class="w-full border border-red-300 text-red-700 py-3 rounded-lg font-bold">Batalkan pembayaran</button></form>
        <?php elseif ($payment['review_status'] === 'submitted'): ?><p class="text-amber-700 text-sm mt-4">Bukti sudah diterima dan sedang menunggu verifikasi admin.</p>
        <?php elseif ($payment['review_status'] === 'approved'): ?><p class="text-emerald-700 text-sm mt-4">Pembayaran telah disetujui. Pesanan akan diproses.</p>
        <?php else: ?><p class="text-red-700 text-sm mt-4">Pembayaran ini sudah tidak dapat dilanjutkan.</p><?php endif; ?>
      </section>
    </div>
    <aside class="bg-white border border-slate-200 rounded-xl p-5 lg:sticky lg:top-24 text-center"><img src="<?= $basePath ?>/assets/img/qris.png?v=<?= htmlspecialchars($qrisImageVersion) ?>" alt="QRIS InoSakti" class="w-56 max-w-full mx-auto border rounded-xl"><p class="text-xs text-slate-500 mt-4">Scan QRIS lalu transfer dengan nominal tepat.</p><div class="text-left mt-5 space-y-2 text-sm"><div class="flex justify-between"><span>Subtotal</span><b>Rp<?= number_format((float)$payment['subtotal'], 0, ',', '.') ?></b></div><div class="flex justify-between"><span>Pengiriman</span><b>Rp<?= number_format((float)$payment['shipping_cost'], 0, ',', '.') ?></b></div><div class="flex justify-between"><span>Kode unik</span><b><?= (int)$payment['unique_code'] ?></b></div><div class="border-t pt-3 flex justify-between items-end"><b>Total bayar</b><b class="text-xl text-primary">Rp<?= number_format((float)$payment['nominal_due'], 0, ',', '.') ?></b></div></div></aside>
  </div>
<?php endif; ?>
</div></main>
<?php if ($isRecoverable): ?><script>(function(){const el=document.getElementById('paymentCountdown');if(!el)return;const deadline=new Date(el.dataset.expires).getTime();const tick=()=>{const left=Math.max(0,deadline-Date.now());const total=Math.ceil(left/1000);el.textContent=String(Math.floor(total/60)).padStart(2,'0')+':'+String(total%60).padStart(2,'0');if(left<=0)location.reload();};tick();setInterval(tick,1000);})();</script><?php endif; ?>
<?php include __DIR__ . '/../../inc/footer.php'; ?>

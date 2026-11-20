<?php
declare(strict_types=1);

require_once __DIR__ . '/../../inc/config.php';
require_once __DIR__ . '/../../inc/commerce_cart.php';
require_once __DIR__ . '/../../inc/commerce_checkout.php';
require_once __DIR__ . '/../../inc/commerce_pending_payment.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

$db = new mysqli((string) $dbConfig['host'], (string) $dbConfig['user'], (string) $dbConfig['pass'], (string) $dbConfig['name'], (int) $dbConfig['port']); inosakti_init_db_connection($db);
checkout_expire_pending_orders($db);
$cart = cart_repository_get($db); $lines = array_values(array_filter(cart_resolve($db, $cart), fn(array $line): bool => !empty($line['selected']) && !empty($line['available'])));
$guest = array_merge(['full_name'=>'','email'=>'','phone'=>'','address_line'=>'','city'=>'','province'=>'','postal_code'=>'','courier'=>'jne_regular'], is_array($_SESSION['checkout_guest'] ?? null) ? $_SESSION['checkout_guest'] : [], $_POST);
$errors = [];
$blockingPayment = null;
$rememberedPayment = pending_payment_current();
if ($rememberedPayment) {
    $blockingPayment = checkout_find_pending_payment_by_token($db, (int)$rememberedPayment['payment_id'], (string)$rememberedPayment['access_token']);
    if (!$blockingPayment) pending_payment_forget();
}
if (empty($_SESSION['checkout_idempotency'])) $_SESSION['checkout_idempotency'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cart_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) $errors[] = 'Token keamanan tidak valid.';
    if (!$lines) $errors[] = 'Pilih minimal satu produk yang masih tersedia.';
    foreach (['full_name'=>'Nama lengkap','email'=>'Email','phone'=>'Nomor telepon','address_line'=>'Alamat lengkap','city'=>'Kota/Kabupaten','province'=>'Provinsi','postal_code'=>'Kode pos'] as $field=>$label) if (trim((string)($guest[$field]??''))==='') $errors[] = $label . ' wajib diisi.';
    if (($guest['email'] ?? '') !== '' && !filter_var($guest['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (!isset(checkout_couriers()[(string)($guest['courier']??'')])) $errors[] = 'Pilih kurir yang valid.';
    if (!$blockingPayment && !$errors) $blockingPayment = checkout_find_blocking_payment($db, (string)$guest['email'], (string)$guest['phone']);
    if ($blockingPayment) {
        pending_payment_remember((int)$blockingPayment['payment_id'], (string)$blockingPayment['access_token']);
        $errors[] = 'Selesaikan atau batalkan pesanan sebelumnya sebelum membuat pesanan baru.';
    }
    if (!$errors) {
        try {
            $result = checkout_create_order($db, $guest, $guest, $lines, (string)$guest['courier'], (string)$_SESSION['checkout_idempotency']);
            $_SESSION['checkout_guest'] = array_intersect_key($guest, array_flip(['full_name','email','phone','address_line','city','province','postal_code','courier']));
            foreach ($lines as $line) unset($cart[(int)$line['product_id']]); cart_repository_save($db, $cart); unset($_SESSION['checkout_idempotency']);
            pending_payment_remember((int)$result['payment_id'], (string)$result['access_token']);
            header('Location: '.$basePath.'/pages/products/qris-payment?payment='.(int)$result['payment_id'].'&token='.urlencode((string)$result['access_token'])); exit;
        } catch (Throwable $e) { $errors[] = $e instanceof InvalidArgumentException || $e instanceof RuntimeException ? $e->getMessage() : 'Checkout belum dapat diproses.'; }
    }
}

$couriers = checkout_couriers(); $selectedCourier = isset($couriers[$guest['courier']]) ? $guest['courier'] : 'jne_regular'; $preview = checkout_calculate_totals($lines, $selectedCourier, 100); $pageTitle='Checkout | InoSakti'; include __DIR__ . '/../../inc/header.php';
?>
<div class="h-16"></div>
<main class="bg-slate-50 min-h-screen pb-10"><div class="container mx-auto px-3 sm:px-6 py-5 sm:py-8 max-w-6xl">
  <div class="flex items-center gap-3 mb-5"><a href="<?= $basePath ?>/pages/products/cart" class="p-2 rounded-lg hover:bg-white"><span class="material-symbols-outlined">arrow_back</span></a><div><h1 class="text-xl sm:text-2xl font-extrabold">Checkout</h1><p class="text-xs text-slate-500">Periksa alamat, pengiriman, dan pesanan sebelum membuat pembayaran.</p></div></div>
  <?php if ($blockingPayment): ?><div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"><b>Masih ada pesanan yang belum dibayar.</b><p class="mt-1">Pesanan <?= htmlspecialchars((string)$blockingPayment['order_number']) ?> harus diselesaikan atau dibatalkan terlebih dahulu dari keranjang.</p><a class="inline-flex mt-3 px-4 py-2 rounded-lg bg-amber-600 text-white font-bold" href="<?= $basePath ?>/pages/products/cart">Buka keranjang</a></div><?php endif; ?>
  <?php if ($errors): ?><div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"><ul class="list-disc pl-5 space-y-1"><?php foreach($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if (!$lines): ?><div class="bg-white border rounded-xl p-10 text-center"><h2 class="font-bold">Belum ada produk yang dipilih</h2><a class="inline-block mt-4 text-primary font-bold" href="<?= $basePath ?>/pages/products/cart">Kembali ke keranjang</a></div><?php else: ?>
  <form method="post" class="space-y-4" id="checkoutForm"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(cart_csrf_token()) ?>">
    <section class="bg-white border-t-4 border-primary border-x border-b border-slate-200 rounded-xl p-4 sm:p-5">
      <div class="flex items-center gap-2 mb-4"><span class="material-symbols-outlined text-primary">location_on</span><h2 class="font-bold">Alamat Pengiriman</h2></div>
      <div class="grid sm:grid-cols-2 gap-3">
        <?php foreach(['full_name'=>'Nama lengkap','email'=>'Email','phone'=>'Nomor telepon','city'=>'Kota/Kabupaten','province'=>'Provinsi','postal_code'=>'Kode pos'] as $field=>$label): ?><label class="text-xs font-bold text-slate-600"><?= $label ?><input class="form-input mt-1" name="<?= $field ?>" value="<?= htmlspecialchars((string)$guest[$field]) ?>" <?= $field==='email'?'type="email"':'' ?> required></label><?php endforeach; ?>
        <label class="sm:col-span-2 text-xs font-bold text-slate-600">Alamat lengkap<textarea class="form-input mt-1 resize-none" rows="3" name="address_line" required><?= htmlspecialchars((string)$guest['address_line']) ?></textarea></label>
      </div>
    </section>
    <section class="bg-white border border-slate-200 rounded-xl overflow-hidden">
      <h2 class="font-bold px-4 sm:px-5 py-4 border-b">Produk Dipesan</h2>
      <?php foreach($lines as $line): ?><div class="grid grid-cols-[52px_1fr_auto] gap-3 items-center px-4 sm:px-5 py-3 border-b border-slate-100"><img class="w-14 h-14 object-contain border rounded-lg" src="<?= $basePath ?>/<?= htmlspecialchars(ltrim($line['image'] ?: 'assets/content/shop/images/inventory-placeholder.svg','/')) ?>"><div><div class="text-xs sm:text-sm font-bold"><?= htmlspecialchars((string)$line['name']) ?></div><div class="text-[10px] text-slate-500 mt-1"><?= $line['note']!==''?'Catatan: '.htmlspecialchars((string)$line['note']):'Tanpa catatan' ?></div></div><div class="text-right text-xs"><span><?= (int)$line['qty'] ?> × Rp<?= number_format((float)$line['price'],0,',','.') ?></span><div class="font-extrabold mt-1">Rp<?= number_format((float)$line['price']*(int)$line['qty'],0,',','.') ?></div></div></div><?php endforeach; ?>
    </section>
    <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5"><h2 class="font-bold mb-3">Opsi Pengiriman</h2><div class="grid sm:grid-cols-3 gap-3"><?php foreach($couriers as $code=>$courier): ?><label class="courier-option border-2 rounded-xl p-3 cursor-pointer <?= $selectedCourier===$code?'border-primary bg-blue-50':'border-slate-200' ?>"><input class="sr-only" type="radio" name="courier" value="<?= $code ?>" data-cost="<?= $courier['cost'] ?>" <?= $selectedCourier===$code?'checked':'' ?>><b class="text-sm"><?= htmlspecialchars($courier['name']) ?></b><div class="text-[10px] text-slate-500 mt-1"><?= htmlspecialchars($courier['service']) ?></div><div class="text-sm font-bold text-primary mt-2">Rp<?= number_format($courier['cost'],0,',','.') ?></div></label><?php endforeach; ?></div></section>
    <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 grid lg:grid-cols-[1fr_320px] gap-5"><div><h2 class="font-bold">Metode Pembayaran</h2><div class="inline-flex mt-3 border-2 border-primary bg-blue-50 rounded-lg px-4 py-3 items-center gap-2"><span class="material-symbols-outlined text-primary">qr_code_2</span><b class="text-sm">QRIS InoSakti</b></div><p class="text-xs text-slate-500 mt-3">Kode unik 3 digit akan ditambahkan setelah pesanan dibuat. Batas pembayaran 30 menit.</p></div><div class="space-y-2 text-sm"><div class="flex justify-between"><span>Subtotal</span><b id="checkoutSubtotal" data-value="<?= $preview['subtotal'] ?>">Rp<?= number_format($preview['subtotal'],0,',','.') ?></b></div><div class="flex justify-between"><span>Pengiriman</span><b id="checkoutShipping">Rp<?= number_format($preview['shipping_cost'],0,',','.') ?></b></div><div class="flex justify-between border-t pt-3 mt-3"><b>Total sementara</b><b id="checkoutBaseTotal" class="text-lg text-primary">Rp<?= number_format($preview['base_total'],0,',','.') ?></b></div><button <?= $blockingPayment ? 'disabled' : '' ?> class="w-full mt-3 <?= $blockingPayment ? 'bg-slate-300 cursor-not-allowed' : 'bg-primary' ?> text-white py-3 rounded-lg font-bold">Buat Pesanan</button></div></section>
  </form><?php endif; ?>
</div></main>
<?php
$extraScripts=<<<HTML
<script>document.querySelectorAll('input[name="courier"]').forEach(r=>r.addEventListener('change',()=>{document.querySelectorAll('.courier-option').forEach(x=>x.classList.remove('border-primary','bg-blue-50'));r.closest('.courier-option').classList.add('border-primary','bg-blue-50');const subtotal=Number(document.getElementById('checkoutSubtotal').dataset.value);const cost=Number(r.dataset.cost);const format=v=>'Rp'+new Intl.NumberFormat('id-ID').format(v);document.getElementById('checkoutShipping').textContent=format(cost);document.getElementById('checkoutBaseTotal').textContent=format(subtotal+cost)}));</script>
HTML;
include __DIR__ . '/../../inc/footer.php';
?>

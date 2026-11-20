<?php
declare(strict_types=1);

$pageTitle = 'Keranjang Belanja | InoSakti';
include __DIR__ . '/../../inc/header.php';

require_once __DIR__ . '/../../inc/commerce_cart.php';
require_once __DIR__ . '/../../inc/commerce_checkout.php';
require_once __DIR__ . '/../../inc/commerce_pending_payment.php';

$db = new mysqli((string) $dbConfig['host'], (string) $dbConfig['user'], (string) $dbConfig['pass'], (string) $dbConfig['name'], (int) $dbConfig['port']);
inosakti_init_db_connection($db);
checkout_expire_pending_orders($db);
$cart = cart_repository_get($db);
$lines = cart_resolve($db, $cart);
$totals = cart_totals($lines);
$allSelected = $lines && count(array_filter($lines, fn(array $line): bool => !empty($line['selected']) && !empty($line['available']))) === count(array_filter($lines, fn(array $line): bool => !empty($line['available'])));
$pendingPayment = null;
$pendingCredentials = pending_payment_current();
if ($pendingCredentials) {
    $pendingPayment = checkout_find_pending_payment_by_token($db, (int)$pendingCredentials['payment_id'], (string)$pendingCredentials['access_token']);
    if (!$pendingPayment) pending_payment_forget();
}
?>

<div class="h-16"></div>
<main class="bg-slate-50 min-h-screen pb-28 lg:pb-12">
  <div class="container mx-auto px-3 sm:px-6 py-5 sm:py-8">
    <div class="flex items-center justify-between mb-5">
      <div><h1 class="text-xl sm:text-2xl font-extrabold">Keranjang Saya</h1><p class="text-xs sm:text-sm text-slate-500 mt-1"><span id="cartLineCount"><?= count($lines) ?></span> jenis produk dalam keranjang</p></div>
      <?php if ($lines): ?><button data-cart-action="clear" class="text-xs font-bold text-red-600 hover:underline">Kosongkan</button><?php endif; ?>
    </div>

    <?php if ($pendingPayment): ?>
      <section class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center gap-4 justify-between"><div><div class="font-extrabold text-amber-900">Pesanan <?= htmlspecialchars((string)$pendingPayment['order_number']) ?> menunggu pembayaran</div><p class="text-xs text-amber-700 mt-1">Selesaikan atau batalkan pesanan ini sebelum membuat pesanan baru.</p></div><a class="shrink-0 text-center px-5 py-3 rounded-lg bg-amber-600 text-white font-bold text-sm" href="<?= htmlspecialchars(pending_payment_url($basePath, $pendingPayment)) ?>">Lanjutkan pembayaran</a></section>
    <?php else: ?>
      <div class="mb-4 text-right"><a href="<?= $basePath ?>/pages/products/order-payment" class="text-xs font-bold text-primary hover:underline">Cari pesanan sebelumnya</a></div>
    <?php endif; ?>

    <?php if (!$lines): ?>
      <section class="bg-white border border-slate-200 rounded-xl p-10 sm:p-16 text-center">
        <span class="material-symbols-outlined text-6xl text-slate-300">remove_shopping_cart</span>
        <h2 class="font-bold text-lg mt-4">Keranjang masih kosong</h2>
        <p class="text-sm text-slate-500 mt-2">Tambahkan produk dari katalog untuk mulai berbelanja.</p>
        <a href="<?= $basePath ?>/pages/products/shop?category=all" class="inline-flex mt-6 bg-primary text-white px-6 py-3 rounded-lg font-bold text-sm">Belanja sekarang</a>
      </section>
    <?php else: ?>
      <div class="grid lg:grid-cols-[1fr_320px] gap-4 lg:gap-6 items-start">
        <section>
          <div class="hidden md:grid grid-cols-[28px_1fr_110px_130px_40px] gap-3 bg-white border border-slate-200 rounded-lg px-4 py-3 mb-3 text-xs font-bold text-slate-500">
            <input id="toggleAllDesktop" type="checkbox" <?= $allSelected ? 'checked' : '' ?> class="rounded border-slate-300"><span>Produk</span><span>Harga</span><span>Jumlah</span><span></span>
          </div>
          <div id="cartLines" class="space-y-3">
            <?php foreach ($lines as $line):
              $image = $line['image'] !== '' ? ($basePath . '/' . ltrim($line['image'], '/')) : ($basePath . '/assets/content/shop/images/inventory-placeholder.svg');
            ?>
              <article class="cart-line bg-white border <?= $line['available'] ? 'border-slate-200' : 'border-red-200' ?> rounded-xl overflow-hidden" data-product-id="<?= (int) $line['product_id'] ?>" data-price="<?= (float) $line['price'] ?>">
                <div class="p-3 sm:p-4 grid grid-cols-[22px_72px_1fr] md:grid-cols-[28px_72px_1fr_110px_130px_40px] gap-2 sm:gap-3 items-center">
                  <input type="checkbox" class="cart-select rounded border-slate-300" <?= $line['selected'] && $line['available'] ? 'checked' : '' ?> <?= $line['available'] ? '' : 'disabled' ?>>
                  <img src="<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars((string) $line['name']) ?>" class="w-[72px] h-[72px] object-contain bg-white border border-slate-100 rounded-lg">
                  <div class="min-w-0">
                    <h2 class="font-bold text-xs sm:text-sm line-clamp-2"><?= htmlspecialchars((string) $line['name']) ?></h2>
                    <p class="text-[10px] text-slate-400 mt-1">SKU <?= htmlspecialchars((string) $line['sku']) ?> · Stok <?= (int) $line['stock'] ?></p>
                    <p class="md:hidden font-extrabold text-primary mt-2">Rp<?= number_format((float) $line['price'], 0, ',', '.') ?></p>
                    <?php if (!$line['available']): ?><p class="text-[10px] text-red-600 font-bold mt-1">Produk belum tersedia atau belum memiliki harga.</p><?php endif; ?>
                  </div>
                  <div class="hidden md:block font-extrabold text-primary">Rp<?= number_format((float) $line['price'], 0, ',', '.') ?></div>
                  <div class="col-start-2 md:col-start-auto flex items-center border border-slate-200 rounded-lg h-8 w-fit overflow-hidden">
                    <button class="cart-qty-minus w-8 h-full hover:bg-slate-50" aria-label="Kurangi jumlah">−</button>
                    <input class="cart-qty w-9 h-full text-center text-xs font-bold border-0 p-0 focus:ring-0" type="number" min="1" max="<?= max(1, (int) $line['stock']) ?>" value="<?= (int) $line['qty'] ?>">
                    <button class="cart-qty-plus w-8 h-full hover:bg-slate-50" aria-label="Tambah jumlah">+</button>
                  </div>
                  <button class="cart-remove col-start-3 md:col-start-auto justify-self-end text-slate-400 hover:text-red-600" aria-label="Hapus produk"><span class="material-symbols-outlined text-xl">delete</span></button>
                </div>
                <div class="px-3 sm:px-4 py-2.5 border-t border-slate-100 bg-slate-50/60 flex items-center gap-2">
                  <span class="material-symbols-outlined text-sm text-slate-400">edit_note</span>
                  <input class="cart-note flex-1 bg-transparent border-0 p-0 text-xs focus:ring-0" maxlength="500" value="<?= htmlspecialchars((string) $line['note']) ?>" placeholder="Pesan untuk produk ini (opsional)">
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>

        <aside class="hidden lg:block bg-white border border-slate-200 rounded-xl p-5 sticky top-24">
          <h2 class="font-bold text-lg">Ringkasan belanja</h2>
          <div class="flex justify-between text-sm text-slate-500 mt-5"><span>Produk dipilih</span><b id="selectedCountDesktop" class="text-slate-800"><?= (int) $totals['selected_count'] ?></b></div>
          <div class="flex justify-between items-end border-t border-slate-100 mt-5 pt-4"><span class="font-bold">Total</span><b id="subtotalDesktop" class="text-xl text-primary">Rp<?= number_format((float) $totals['subtotal'], 0, ',', '.') ?></b></div>
          <a id="checkoutDesktop" href="<?= $basePath ?>/pages/products/checkout" class="mt-5 w-full py-3 rounded-lg text-center font-bold text-sm block <?= $totals['selected_count'] > 0 ? 'bg-primary text-white' : 'bg-slate-200 text-slate-400 pointer-events-none' ?>">Checkout (<span><?= (int) $totals['selected_count'] ?></span>)</a>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php if ($lines): ?>
<div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200 px-3 py-2.5 shadow-[0_-6px_20px_rgba(15,23,42,.08)] flex items-center gap-3">
  <label class="flex items-center gap-1 text-xs shrink-0"><input id="toggleAllMobile" type="checkbox" <?= $allSelected ? 'checked' : '' ?> class="rounded border-slate-300"> Semua</label>
  <div class="ml-auto text-right"><div class="text-[10px] text-slate-500">Total (<span id="selectedCountMobile"><?= (int) $totals['selected_count'] ?></span>)</div><b id="subtotalMobile" class="text-sm text-primary">Rp<?= number_format((float) $totals['subtotal'], 0, ',', '.') ?></b></div>
  <a id="checkoutMobile" href="<?= $basePath ?>/pages/products/checkout" class="px-4 py-3 rounded-lg font-bold text-xs <?= $totals['selected_count'] > 0 ? 'bg-primary text-white' : 'bg-slate-200 text-slate-400 pointer-events-none' ?>">Checkout</a>
</div>
<?php endif; ?>

<?php
$csrf = json_encode(cart_csrf_token());
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const csrf = $csrf;
  const formatRupiah = (value) => 'Rp' + new Intl.NumberFormat('id-ID').format(value || 0);
  async function mutate(params) {
    const response = await fetch('{$basePath}/pages/products/cart-action', {method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json','Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({...params,csrf_token:csrf})});
    const data = await response.json(); if (!response.ok || !data.ok) throw new Error(data.message || 'Gagal memperbarui keranjang.');
    ['Desktop','Mobile'].forEach(s => { const c=document.getElementById('selectedCount'+s); const t=document.getElementById('subtotal'+s); if(c)c.textContent=data.selected_count;if(t)t.textContent=formatRupiah(data.subtotal); });
    const badge=document.getElementById('headerCartCount');if(badge){badge.textContent=data.cart_count;badge.classList.toggle('hidden',data.cart_count<1)}
    const desktop=document.getElementById('checkoutDesktop');const mobile=document.getElementById('checkoutMobile');[desktop,mobile].forEach(el=>{if(!el)return;el.classList.toggle('pointer-events-none',data.selected_count<1);el.classList.toggle('bg-slate-200',data.selected_count<1);el.classList.toggle('text-slate-400',data.selected_count<1);el.classList.toggle('bg-primary',data.selected_count>0);el.classList.toggle('text-white',data.selected_count>0)});if(desktop)desktop.querySelector('span').textContent=data.selected_count;
    return data;
  }
  document.querySelectorAll('.cart-line').forEach(line => {
    const id=line.dataset.productId,qty=line.querySelector('.cart-qty');
    line.querySelector('.cart-select')?.addEventListener('change',e=>mutate({action:'toggle',product_id:id,selected:e.target.checked?'1':''}));
    const updateQty=async value=>{qty.value=Math.max(1,Math.min(Number(qty.max)||99,value));await mutate({action:'update',product_id:id,qty:qty.value});};
    line.querySelector('.cart-qty-minus')?.addEventListener('click',()=>updateQty(Number(qty.value)-1));
    line.querySelector('.cart-qty-plus')?.addEventListener('click',()=>updateQty(Number(qty.value)+1));
    qty?.addEventListener('change',()=>updateQty(Number(qty.value)));
    line.querySelector('.cart-remove')?.addEventListener('click',async()=>{await mutate({action:'remove',product_id:id});line.remove();if(!document.querySelector('.cart-line'))location.reload();});
    line.querySelector('.cart-note')?.addEventListener('change',e=>mutate({action:'note',product_id:id,note:e.target.value}));
  });
  [document.getElementById('toggleAllDesktop'),document.getElementById('toggleAllMobile')].forEach(toggle=>toggle?.addEventListener('change',async e=>{await mutate({action:'toggle_all',selected:e.target.checked?'1':''});document.querySelectorAll('.cart-select:not(:disabled)').forEach(c=>c.checked=e.target.checked);document.querySelectorAll('#toggleAllDesktop,#toggleAllMobile').forEach(c=>c.checked=e.target.checked)}));
  document.querySelector('[data-cart-action="clear"]')?.addEventListener('click',async()=>{if(confirm('Kosongkan seluruh keranjang?')){await mutate({action:'clear'});location.reload();}});
});
</script>
HTML;
include __DIR__ . '/../../inc/footer.php';
?>

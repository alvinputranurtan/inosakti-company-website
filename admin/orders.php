<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/order_filters.php';
require_once dirname(__DIR__) . '/inc/commerce_checkout.php';
admin_require_login();
admin_require_admin_panel_access();
if (!admin_table_exists('orders')) {
    admin_set_flash('error', 'Tabel orders belum tersedia.');
    header('Location: ' . admin_url('/admin/'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        admin_set_flash('error', 'Token keamanan tidak valid.');
        header('Location: ' . admin_url('/admin/orders'));
        exit;
    }
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? 'status');
    $transactionStarted = false;
    try {
        if ($action === 'approve_qris' && $id > 0) {
            $adminId = (int)(admin_current_user()['id'] ?? 0);
            admin_db()->begin_transaction();
            $transactionStarted = true;
            $stmt = admin_db()->prepare("UPDATE qris_payment_proofs SET review_status='approved',reviewed_by=?,reviewed_at=NOW(),review_note=NULL WHERE payment_id=? AND review_status='submitted'");
            $stmt->bind_param('ii', $adminId, $id); $stmt->execute(); $changed = $stmt->affected_rows; $stmt->close();
            if ($changed !== 1) throw new RuntimeException('Bukti tidak lagi berstatus submitted.');
            $stmt = admin_db()->prepare("UPDATE payments SET payment_status='paid',paid_at=NOW() WHERE id=? AND payment_status='pending'");
            $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
            $stmt = admin_db()->prepare("UPDATE orders o JOIN payments p ON p.order_id=o.id SET o.status='paid' WHERE p.id=? AND o.status='pending'");
            $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
            admin_db()->commit();
            $transactionStarted = false;
            admin_set_flash('success', 'Bukti QRIS disetujui. Pesanan sekarang valid.');
        } elseif ($action === 'reject_qris' && $id > 0) {
            $adminId = (int)(admin_current_user()['id'] ?? 0);
            $note = trim((string)($_POST['review_note'] ?? 'Bukti pembayaran tidak sesuai.'));
            admin_db()->begin_transaction();
            $transactionStarted = true;
            $stmt = admin_db()->prepare("SELECT p.order_id FROM payments p JOIN qris_payment_proofs q ON q.payment_id=p.id JOIN orders o ON o.id=p.order_id WHERE p.id=? AND q.review_status='submitted' AND o.status='pending' FOR UPDATE");
            $stmt->bind_param('i', $id); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$row) throw new RuntimeException('Bukti tidak lagi dapat ditolak.');
            $orderId = (int)$row['order_id'];
            $stmt = admin_db()->prepare("UPDATE qris_payment_proofs SET review_status='rejected',reviewed_by=?,reviewed_at=NOW(),review_note=? WHERE payment_id=?");
            $stmt->bind_param('isi', $adminId, $note, $id); $stmt->execute(); $stmt->close();
            $stmt = admin_db()->prepare("UPDATE payments SET payment_status='failed' WHERE id=?");
            $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
            $stmt = admin_db()->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND status='pending'");
            $stmt->bind_param('i', $orderId); $stmt->execute(); $stmt->close();
            checkout_release_stock(admin_db(), $orderId, false);
            admin_db()->commit();
            $transactionStarted = false;
            admin_set_flash('success', 'Bukti ditolak, order dibatalkan, dan stok dikembalikan.');
        } else {
            $status = (string)($_POST['status'] ?? '');
            $allowed = ['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled'];
            if ($id < 1 || !in_array($status, $allowed, true)) throw new RuntimeException('Status order tidak valid.');
            admin_db()->begin_transaction();
            $transactionStarted = true;
            $stmt = admin_db()->prepare("SELECT o.status,COALESCE(q.review_status,'') review_status FROM orders o LEFT JOIN payments p ON p.order_id=o.id AND p.payment_method='qris' LEFT JOIN qris_payment_proofs q ON q.payment_id=p.id WHERE o.id=? FOR UPDATE");
            $stmt->bind_param('i', $id); $stmt->execute(); $order = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$order) throw new RuntimeException('Order tidak ditemukan.');
            if (!checkout_order_status_allowed((string)$order['review_status'], (string)$order['status'], $status)) {
                throw new RuntimeException('Pesanan belum valid atau sudah final; perubahan status ini tidak diizinkan.');
            }
            $stmt = admin_db()->prepare('UPDATE orders SET status=? WHERE id=?');
            $stmt->bind_param('si', $status, $id); $stmt->execute(); $stmt->close();
            if ($status === 'cancelled') {
                if ((string)$order['review_status'] === 'awaiting_upload') {
                    $stmt = admin_db()->prepare("UPDATE payments SET payment_status='failed' WHERE order_id=? AND payment_status='pending'");
                    $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
                }
                checkout_release_stock(admin_db(), $id, false);
            }
            admin_db()->commit();
            $transactionStarted = false;
            admin_set_flash('success', $status === 'cancelled' ? 'Order dibatalkan dan stok dikembalikan.' : 'Status order diperbarui.');
        }
    } catch (Throwable $e) {
        if ($transactionStarted) {
            try { admin_db()->rollback(); } catch (Throwable) {}
        }
        admin_set_flash('error', $e->getMessage());
    }
    header('Location: ' . admin_url('/admin/orders'));
    exit;
}

$orderFilters = admin_order_filters($_GET);
$orderFilterSql = admin_order_filter_sql($orderFilters);
$sql = "SELECT o.id,o.order_number,o.status,o.grand_total,o.placed_at,c.full_name customer_name,p.id payment_id,p.payment_status,q.review_status,q.proof_path,q.sender_bank,q.sender_name,q.nominal_due,a.address_line,a.city,a.province,a.postal_code,s.courier,s.service,GROUP_CONCAT(CONCAT(oi.product_name,' × ',oi.qty) ORDER BY oi.id SEPARATOR ' • ') item_summary FROM orders o JOIN customers c ON c.id=o.customer_id LEFT JOIN payments p ON p.order_id=o.id AND p.payment_method='qris' LEFT JOIN qris_payment_proofs q ON q.payment_id=p.id LEFT JOIN customer_addresses a ON a.order_id=o.id LEFT JOIN shipments s ON s.order_id=o.id LEFT JOIN order_items oi ON oi.order_id=o.id WHERE {$orderFilterSql['where']} GROUP BY o.id,o.order_number,o.status,o.grand_total,o.placed_at,c.full_name,p.id,p.payment_status,q.review_status,q.proof_path,q.sender_bank,q.sender_name,q.nominal_due,a.address_line,a.city,a.province,a.postal_code,s.courier,s.service ORDER BY (q.review_status='submitted') DESC,o.placed_at DESC";
$stmt = admin_db()->prepare($sql);
$rows = [];
if ($stmt) {
    if ($orderFilterSql['types'] !== '') $stmt->bind_param($orderFilterSql['types'], ...$orderFilterSql['params']);
    $stmt->execute(); $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
}
admin_render_start('Manajemen Order', 'orders');
?>
<div class="space-y-4">
  <?php admin_ui_page_header(['eyebrow'=>'Penjualan','title'=>'Pesanan','description'=>'Periksa pembayaran dan proses pesanan secara aman. ' . count($rows) . ' pesanan ditemukan.']); ?>
  <form method="get" class="admin-card grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-6" aria-label="Filter pesanan">
    <label class="xl:col-span-2"><span class="sr-only">Cari pesanan</span><input name="q" value="<?= admin_e($orderFilters['q']) ?>" class="admin-field" placeholder="Nomor pesanan atau pelanggan…"></label>
    <label><span class="sr-only">Status pesanan</span><select name="status" class="admin-field"><option value="">Semua status</option><?php foreach (['pending'=>'Menunggu','paid'=>'Dibayar','processing'=>'Diproses','shipped'=>'Dikirim','completed'=>'Selesai','cancelled'=>'Dibatalkan'] as $value=>$label): ?><option value="<?= $value ?>" <?= $orderFilters['status']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
    <label><span class="sr-only">Status bukti</span><select name="proof" class="admin-field"><option value="">Semua bukti</option><option value="submitted" <?= $orderFilters['proof']==='submitted'?'selected':'' ?>>Perlu diperiksa</option><option value="awaiting_upload" <?= $orderFilters['proof']==='awaiting_upload'?'selected':'' ?>>Belum diunggah</option><option value="approved" <?= $orderFilters['proof']==='approved'?'selected':'' ?>>Disetujui</option><option value="rejected" <?= $orderFilters['proof']==='rejected'?'selected':'' ?>>Ditolak</option></select></label>
    <label><span class="text-xs font-semibold text-slate-500">Dari</span><input type="date" name="date_from" value="<?= admin_e($orderFilters['date_from']) ?>" class="admin-field"></label>
    <label><span class="text-xs font-semibold text-slate-500">Sampai</span><input type="date" name="date_to" value="<?= admin_e($orderFilters['date_to']) ?>" class="admin-field"></label>
    <div class="flex gap-2 sm:col-span-2 xl:col-span-6"><button class="admin-button-primary">Terapkan Filter</button><a class="admin-button-secondary" href="<?= admin_e(admin_url('/admin/orders')) ?>">Reset</a></div>
  </form>
  <?php foreach ($rows as $r):
    $review = (string)($r['review_status'] ?? '');
    $status = (string)$r['status'];
    $terminal = in_array($status, ['cancelled', 'completed'], true) || $review === 'rejected';
  ?>
  <article class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5">
    <div class="flex flex-col lg:flex-row gap-4 justify-between">
      <div class="space-y-1">
        <div class="flex flex-wrap items-center gap-2"><div class="font-bold text-blue-800"><?= admin_e((string)$r['order_number']) ?></div><button type="button" class="order-detail-trigger text-xs font-bold text-brand underline-offset-2 hover:underline" data-drawer="orderDrawer<?= (int)$r['id'] ?>" aria-controls="orderDrawer<?= (int)$r['id'] ?>">Lihat detail</button></div>
        <div class="text-sm font-semibold"><?= admin_e((string)$r['customer_name']) ?> · Rp<?= number_format((float)$r['grand_total'], 0, ',', '.') ?></div>
        <div class="text-xs text-slate-500"><?= admin_e((string)$r['item_summary']) ?></div>
        <div class="text-xs text-slate-500"><?= admin_e(trim(implode(', ', array_filter([$r['address_line'], $r['city'], $r['province'], $r['postal_code']])))) ?></div>
        <div class="text-xs text-slate-500"><?= admin_e((string)$r['courier']) ?> <?= admin_e((string)$r['service']) ?></div>
        <span class="inline-block mt-1 px-2 py-1 bg-slate-100 rounded text-xs font-bold"><?= admin_e($status) ?></span>
        <?php if ($review === 'awaiting_upload' && $status === 'pending'): ?><span class="inline-block mt-1 px-2 py-1 bg-amber-100 text-amber-800 rounded text-xs font-bold">Belum valid — bukti belum dikirim</span><?php endif; ?>
        <?php if ($review === 'submitted'): ?><span class="inline-block mt-1 px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-bold">Bukti menunggu review</span><?php endif; ?>
        <?php if ($review === 'approved'): ?><span class="inline-block mt-1 px-2 py-1 bg-emerald-100 text-emerald-800 rounded text-xs font-bold">Pesanan valid</span><?php endif; ?>
      </div>
      <div class="lg:w-[340px]">
        <?php if ($review === 'awaiting_upload' && $status === 'pending'): ?>
          <p class="text-xs text-amber-700 mb-3">Customer belum mengirim bukti. Order tidak dapat diproses.</p>
          <form method="post" data-confirm="Batalkan pesanan ini dan kembalikan stok?"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="status" value="cancelled"><button class="w-full px-3 py-2 bg-red-700 text-white rounded-lg font-bold text-xs">Batalkan order & kembalikan stok</button></form>
        <?php elseif ($review === 'submitted' && $status === 'pending'): ?>
          <div class="text-xs mb-2"><a target="_blank" class="text-blue-700 underline" href="<?= admin_e(admin_url('/' . ltrim((string)$r['proof_path'], '/'))) ?>">Lihat bukti</a> · <?= admin_e((string)$r['sender_bank']) ?> · <?= admin_e((string)$r['sender_name']) ?><br>Nominal Rp<?= number_format((float)$r['nominal_due'], 0, ',', '.') ?></div>
          <div class="grid grid-cols-2 gap-2"><form method="post" data-confirm="Setujui bukti QRIS dan nyatakan pesanan valid?"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['payment_id'] ?>"><input type="hidden" name="action" value="approve_qris"><button class="w-full px-3 py-2 bg-emerald-700 text-white rounded-lg font-bold text-xs">Setujui QRIS</button></form><form method="post" data-confirm="Tolak bukti dan batalkan pesanan ini?"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['payment_id'] ?>"><input type="hidden" name="action" value="reject_qris"><input type="hidden" name="review_note" value="Bukti pembayaran tidak sesuai."><button class="w-full px-3 py-2 bg-red-700 text-white rounded-lg font-bold text-xs">Tolak</button></form></div>
        <?php elseif ($review === 'approved' && !$terminal): ?>
          <form method="post" class="flex gap-2"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><select name="status" class="rounded-lg border-slate-300 text-sm flex-1"><?php foreach (['paid', 'processing', 'shipped', 'completed', 'cancelled'] as $next): ?><option value="<?= $next ?>" <?= $next === $status ? 'selected' : '' ?>><?= $next ?></option><?php endforeach; ?></select><button class="px-3 py-2 bg-blue-800 text-white rounded-lg font-bold text-xs">Simpan</button></form>
        <?php elseif ($terminal): ?><p class="text-xs text-slate-500">Order sudah final dan tidak dapat diaktifkan kembali.</p>
        <?php else: ?><p class="text-xs text-slate-500">Tidak ada tindakan yang tersedia.</p><?php endif; ?>
      </div>
    </div>
    <div id="orderDrawer<?= (int)$r['id'] ?>Backdrop" class="order-drawer-backdrop fixed inset-0 z-40 hidden bg-slate-950/50" data-close-drawer="orderDrawer<?= (int)$r['id'] ?>"></div>
    <aside id="orderDrawer<?= (int)$r['id'] ?>" role="dialog" aria-modal="true" aria-labelledby="orderDrawer<?= (int)$r['id'] ?>Title" tabindex="-1" class="order-drawer fixed inset-y-0 right-0 z-50 hidden w-full max-w-lg overflow-y-auto bg-white shadow-2xl">
      <div class="sticky top-0 flex items-center justify-between border-b border-slate-200 bg-white/95 px-5 py-4 backdrop-blur"><div><p class="text-xs font-bold uppercase tracking-wider text-brand">Detail pesanan</p><h2 id="orderDrawer<?= (int)$r['id'] ?>Title" class="font-extrabold text-slate-950"><?= admin_e((string)$r['order_number']) ?></h2></div><button type="button" class="order-drawer-close inline-flex h-11 w-11 items-center justify-center rounded-xl hover:bg-slate-100" data-close-drawer="orderDrawer<?= (int)$r['id'] ?>" aria-label="Tutup detail pesanan"><span class="material-symbols-outlined">close</span></button></div>
      <div class="space-y-5 p-5 text-sm">
        <section><h3 class="font-extrabold text-slate-900">Pelanggan</h3><p class="mt-1 text-slate-600"><?= admin_e((string)$r['customer_name']) ?></p><p class="text-slate-500"><?= admin_e(trim(implode(', ', array_filter([$r['address_line'], $r['city'], $r['province'], $r['postal_code']])))) ?></p></section>
        <section><h3 class="font-extrabold text-slate-900">Item</h3><p class="mt-1 leading-6 text-slate-600"><?= admin_e((string)$r['item_summary']) ?></p></section>
        <section class="rounded-xl bg-slate-50 p-4"><div class="flex justify-between gap-4"><span class="text-slate-500">Total pembayaran</span><strong>Rp<?= number_format((float)$r['grand_total'],0,',','.') ?></strong></div><div class="mt-2 flex justify-between gap-4"><span class="text-slate-500">Dibuat</span><span><?= admin_e((string)$r['placed_at']) ?></span></div></section>
        <section><h3 class="font-extrabold text-slate-900">Pengiriman</h3><p class="mt-1 text-slate-600"><?= admin_e(trim((string)$r['courier'].' '.(string)$r['service'])) ?: 'Belum ditentukan' ?></p></section>
        <section><h3 class="font-extrabold text-slate-900">Pembayaran QRIS</h3><div class="mt-2 flex flex-wrap gap-2"><?php admin_ui_status_badge($review !== '' ? $review : ((string)($r['payment_status'] ?? 'pending'))); ?></div><?php if ($review==='submitted'): ?><p class="mt-3 text-slate-600"><?= admin_e((string)$r['sender_bank']) ?> · <?= admin_e((string)$r['sender_name']) ?> · Rp<?= number_format((float)$r['nominal_due'],0,',','.') ?></p><a target="_blank" class="mt-2 inline-flex min-h-11 items-center font-bold text-brand underline" href="<?= admin_e(admin_url('/'.ltrim((string)$r['proof_path'],'/'))) ?>">Buka bukti pembayaran</a><?php endif; ?></section>
      </div>
    </aside>
  </article>
  <?php endforeach; ?>
  <?php if (!$rows): ?><div class="bg-white border rounded-xl p-10 text-center text-slate-500">Belum ada order.</div><?php endif; ?>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  let lastOrderTrigger = null;
  function closeOrderDrawer(id) {
    document.getElementById(id)?.classList.add('hidden');
    document.getElementById(id + 'Backdrop')?.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
    lastOrderTrigger?.focus();
  }
  document.querySelectorAll('.order-detail-trigger').forEach((trigger) => trigger.addEventListener('click', function () {
    const id = this.dataset.drawer; if (!id) return; lastOrderTrigger = this;
    document.getElementById(id)?.classList.remove('hidden');
    document.getElementById(id + 'Backdrop')?.classList.remove('hidden');
    document.body.classList.add('overflow-hidden'); document.getElementById(id)?.focus();
  }));
  document.querySelectorAll('[data-close-drawer]').forEach((control) => control.addEventListener('click', function () { closeOrderDrawer(this.dataset.closeDrawer); }));
  document.addEventListener('keydown', function (event) {
    const open = document.querySelector('.order-drawer:not(.hidden)'); if (!open) return;
    if (event.key === 'Escape') { closeOrderDrawer(open.id); return; }
    if (event.key === 'Tab') {
      const items = [...open.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),[tabindex]:not([tabindex="-1"])')];
      if (!items.length) { event.preventDefault(); open.focus(); return; }
      const first = items[0], last = items[items.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }
  });
});
</script>
<?php admin_render_end(); ?>

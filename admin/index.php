<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/dashboard.php';
admin_require_login();
admin_require_admin_panel_access();

$stats = [
    'posts_published' => 0,
    'courses_published' => 0,
    'orders_pending' => 0,
    'users_active' => 0,
    'employees_active' => 0,
    'enrollments_active' => 0,
];
$attention = admin_dashboard_attention_counts(admin_db());

if (admin_table_exists('posts')) {
    $stats['posts_published'] = admin_count_or_zero("SELECT COUNT(*) FROM posts WHERE status='published' AND deleted_at IS NULL");
}
if (admin_table_exists('courses')) {
    $stats['courses_published'] = admin_count_or_zero("SELECT COUNT(*) FROM courses WHERE status='published' AND deleted_at IS NULL");
}
if (admin_table_exists('orders')) {
    $stats['orders_pending'] = admin_count_or_zero("SELECT COUNT(*) FROM orders WHERE status IN ('pending','paid','processing')");
}
if (admin_table_exists('users')) {
    $stats['users_active'] = admin_count_or_zero("SELECT COUNT(*) FROM users WHERE is_active=1 AND deleted_at IS NULL");
}
if (admin_table_exists('employees')) {
    $stats['employees_active'] = admin_count_or_zero("SELECT COUNT(*) FROM employees WHERE employment_status='active' AND deleted_at IS NULL");
}
if (admin_table_exists('enrollments')) {
    $stats['enrollments_active'] = admin_count_or_zero("SELECT COUNT(*) FROM enrollments WHERE status='active'");
}

$latestLogs = [];
if (admin_table_exists('audit_logs') && admin_table_exists('users')) {
    $sql = "SELECT a.action, a.entity_type, a.created_at, u.name
            FROM audit_logs a
            LEFT JOIN users u ON u.id = a.user_id
            ORDER BY a.created_at DESC
            LIMIT 8";
    $result = admin_db()->query($sql);
    if ($result) {
        $latestLogs = $result->fetch_all(MYSQLI_ASSOC);
    }
}

admin_render_start('Dashboard', 'dashboard');
?>
<?php admin_ui_page_header(['eyebrow'=>'Ringkasan hari ini','title'=>'Apa yang perlu dikerjakan?','description'=>'Mulai dari pekerjaan yang membutuhkan perhatian, lalu pantau kondisi operasional InoSakti.']); ?>
<section aria-labelledby="attentionTitle" class="mb-8"><div class="mb-4 flex items-center justify-between"><div><h3 id="attentionTitle" class="text-lg font-extrabold text-slate-900">Perlu perhatian</h3><p class="text-sm text-slate-500">Klik kartu untuk langsung membuka daftar yang sudah difilter.</p></div></div><div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
<?php
admin_ui_attention_card(['count'=>$attention['proof_submitted'],'title'=>'Verifikasi pembayaran','description'=>'Bukti QRIS sudah dikirim dan menunggu keputusan.','href'=>admin_ui_query_url('/admin/orders',['proof_status'=>'submitted']),'icon'=>'verified','tone'=>'red']);
admin_ui_attention_card(['count'=>$attention['awaiting_upload'],'title'=>'Menunggu bukti','description'=>'Pesanan dibuat, tetapi bukti belum dikirim.','href'=>admin_ui_query_url('/admin/orders',['proof_status'=>'awaiting_upload']),'icon'=>'hourglass_top','tone'=>'amber']);
admin_ui_attention_card(['count'=>$attention['low_stock'],'title'=>'Stok rendah','description'=>'Produk aktif memiliki stok dua atau kurang.','href'=>admin_ui_query_url('/admin/products',['stock_state'=>'low']),'icon'=>'inventory','tone'=>'amber']);
admin_ui_attention_card(['count'=>$attention['unpriced'],'title'=>'Belum ada harga','description'=>'Produk aktif belum dapat dibeli di website.','href'=>admin_ui_query_url('/admin/products',['price_state'=>'missing']),'icon'=>'sell','tone'=>'cyan']);
admin_ui_attention_card(['count'=>$attention['draft_posts'],'title'=>'Artikel draft','description'=>'Konten tersimpan tetapi belum diterbitkan.','href'=>admin_ui_query_url('/admin/posts',['status'=>'draft']),'icon'=>'edit_note','tone'=>'blue']);
?></div></section>

<section class="mb-8"><h3 class="mb-4 text-lg font-extrabold text-slate-900">Kondisi operasional</h3><div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
<?php foreach ([['Produk aktif',$attention['active_products'],'inventory_2'],['Pesanan aktif',$attention['active_orders'],'orders'],['Artikel terbit',$attention['published_posts'],'article'],['Pengguna aktif',$attention['active_users'],'group']] as [$label,$count,$icon]): ?><div class="admin-card p-4 sm:p-5"><div class="flex items-center justify-between"><span class="material-symbols-outlined text-brand" aria-hidden="true"><?= $icon ?></span><b class="text-2xl text-slate-950"><?= (int)$count ?></b></div><p class="mt-3 text-xs font-bold uppercase tracking-wider text-slate-500"><?= admin_e($label) ?></p></div><?php endforeach; ?>
</div></section>

<div class="grid gap-6 lg:grid-cols-[.8fr_1.2fr]">
  <div class="admin-card p-6"><h3 class="font-extrabold text-slate-900">Aksi cepat</h3><p class="mt-1 text-sm text-slate-500">Jalan pintas untuk pekerjaan yang sering dilakukan.</p><div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
    <a class="admin-button-primary" href="<?= admin_e(admin_url('/admin/products?form=open')) ?>"><span class="material-symbols-outlined" aria-hidden="true">add_box</span>Tambah produk</a>
    <a class="admin-button-secondary" href="<?= admin_e(admin_url('/admin/orders?proof_status=submitted')) ?>"><span class="material-symbols-outlined" aria-hidden="true">verified</span>Periksa pembayaran</a>
    <a class="admin-button-secondary" href="<?= admin_e(admin_url('/admin/posts?form=open')) ?>"><span class="material-symbols-outlined" aria-hidden="true">post_add</span>Tulis artikel</a>
  </div></div>

  <div class="admin-card p-6">
    <h3 class="font-extrabold text-slate-900">Aktivitas terbaru</h3>
    <?php if (!$latestLogs): ?>
      <p class="mt-3 text-sm text-slate-500">Belum ada aktivitas yang tercatat.</p>
    <?php else: ?>
      <ul class="mt-3 space-y-3 text-sm">
        <?php foreach ($latestLogs as $log): ?>
          <li class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-3 border-b border-slate-100 pb-2">
            <div>
              <span class="font-semibold"><?= admin_e((string) ($log['name'] ?? 'System')) ?></span>
              <span class="text-slate-500">- <?= admin_e((string) ($log['action'] ?? '')) ?> <?= admin_e((string) ($log['entity_type'] ?? '')) ?></span>
            </div>
            <div class="text-slate-400 whitespace-nowrap"><?= admin_e((string) ($log['created_at'] ?? '')) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<?php admin_render_end(); ?>

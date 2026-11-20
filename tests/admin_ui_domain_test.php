<?php
declare(strict_types=1);

function admin_e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function admin_url(string $path): string { return $path; }
require_once __DIR__ . '/../admin/inc/ui.php';

function admin_ui_assert(bool $condition, string $message): void
{
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}

admin_ui_assert(admin_ui_query_url('/admin/products', ['q'=>'esp32 cam','status'=>'active','empty'=>'']) === '/admin/products?q=esp32%20cam&status=active', 'Query URL mismatch.');
admin_ui_assert(admin_ui_status_label('awaiting_upload') === 'Menunggu bukti', 'Proof status label mismatch.');
admin_ui_assert(admin_ui_status_label('published') === 'Terbit', 'Post status label mismatch.');

ob_start();
admin_ui_page_header(['eyebrow'=>'Penjualan','title'=>'Produk <QA>','description'=>'Kelola produk','action_label'=>'Tambah Produk','action_href'=>'/admin/products?form=open']);
$header = ob_get_clean();
admin_ui_assert(str_contains($header, 'Produk &lt;QA&gt;'), 'Page header must escape its title.');
admin_ui_assert(str_contains($header, 'Tambah Produk'), 'Page header action is missing.');

ob_start();
admin_ui_empty_state(['icon'=>'inventory_2','title'=>'Belum ada produk','description'=>'Tambahkan produk pertama.','action_label'=>'Tambah','action_href'=>'/admin/products?form=open']);
$empty = ob_get_clean();
admin_ui_assert(str_contains($empty, 'aria-hidden="true"'), 'Decorative empty-state icon must be hidden from assistive technology.');

echo "Admin UI domain validation passed.\n";

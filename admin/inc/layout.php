<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/ui.php';

function admin_nav_items(): array
{
    $items = [
        'dashboard' => ['label' => 'Ringkasan', 'icon' => 'dashboard', 'href' => admin_url('/admin/')],
        'posts' => ['label' => 'Blog', 'icon' => 'article', 'href' => admin_url('/admin/posts')],
        'courses' => ['label' => 'Kursus', 'icon' => 'menu_book', 'href' => admin_url('/admin/courses')],
        'products' => ['label' => 'Produk', 'icon' => 'inventory_2', 'href' => admin_url('/admin/products')],
        'orders' => ['label' => 'Pesanan', 'icon' => 'storefront', 'href' => admin_url('/admin/orders')],
        'users' => ['label' => 'Pengguna', 'icon' => 'group', 'href' => admin_url('/admin/users')],
    ];

    if (admin_can_access_admin_panel()) {
        return $items;
    }
    if (admin_can_manage_courses()) {
        return ['courses' => $items['courses']];
    }
    return [];
}

function admin_render_start(string $title, string $active): void
{
    $user = admin_current_user();
    $navItems = admin_nav_items();
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= admin_e($title) ?> | InoSakti Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@200..700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= admin_e(admin_url('/assets/css/tailwind.css?v=' . rawurlencode((string) filemtime(dirname(__DIR__, 2) . '/assets/css/tailwind.css')))) ?>">
  <style>
    .material-symbols-outlined { font-variation-settings: "FILL" 0, "wght" 300, "GRAD" 0, "opsz" 24; }
    @media (prefers-reduced-motion: reduce) { *,*::before,*::after { scroll-behavior:auto!important;transition-duration:.01ms!important;animation-duration:.01ms!important;animation-iteration-count:1!important; } }
  </style>
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased">
<div class="min-h-screen flex">
  <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full bg-panel text-white flex flex-col transition-transform duration-200 lg:translate-x-0">
    <div class="px-5 py-5 border-b border-white/10">
      <a href="<?= admin_e(admin_url('/admin/')) ?>" class="flex items-center gap-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-cyan">
        <img src="<?= admin_e(admin_url('/assets/img/logo_inosakti.png')) ?>" alt="InoSakti" class="h-11 w-28 object-contain object-left">
        <div><div class="text-sm font-extrabold tracking-tight">PANEL ADMIN</div><div class="text-[10px] text-blue-100/70">Kelola operasional</div></div>
      </a>
    </div>
    <nav class="flex-1 overflow-y-auto px-4 py-4" aria-label="Navigasi admin">
      <?php foreach ($navItems as $key => $item): ?>
        <?php $isActive = ($key === $active); ?>
        <?php if ($key === 'dashboard'): ?><div class="px-4 pb-2 pt-1 text-[10px] font-bold uppercase tracking-[.18em] text-blue-200/60">Ringkasan</div><?php endif; ?>
        <?php if ($key === 'posts'): ?><div class="px-4 pb-2 pt-5 text-[10px] font-bold uppercase tracking-[.18em] text-blue-200/60">Konten</div><?php endif; ?>
        <?php if ($key === 'products'): ?><div class="px-4 pb-2 pt-5 text-[10px] font-bold uppercase tracking-[.18em] text-blue-200/60">Penjualan</div><?php endif; ?>
        <?php if ($key === 'users'): ?><div class="px-4 pb-2 pt-5 text-[10px] font-bold uppercase tracking-[.18em] text-blue-200/60">Administrasi</div><?php endif; ?>
        <a href="<?= admin_e($item['href']) ?>"
           <?= $isActive ? 'aria-current="page"' : '' ?> class="mb-1 flex min-h-11 items-center gap-3 rounded-xl px-4 py-2.5 transition focus:outline-none focus:ring-2 focus:ring-cyan <?= $isActive ? 'bg-brand font-bold text-white shadow-lg shadow-blue-950/20' : 'text-blue-100 hover:bg-white/10 hover:text-white' ?>">
          <span class="material-symbols-outlined"><?= admin_e($item['icon']) ?></span>
          <span><?= admin_e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="p-5 border-t border-white/10">
      <div class="text-sm font-semibold"><?= admin_e((string) ($user['name'] ?? 'Admin')) ?></div>
      <div class="text-xs text-blue-100/80 truncate"><?= admin_e((string) ($user['email'] ?? '')) ?></div>
      <a href="<?= admin_e(admin_url('/admin/logout')) ?>" class="mt-3 inline-flex items-center gap-2 text-sm text-blue-100 hover:text-white">
        <span class="material-symbols-outlined text-base">logout</span> Logout
      </a>
    </div>
  </aside>

  <div id="adminSidebarBackdrop" class="fixed inset-0 z-30 bg-slate-900/50 hidden lg:hidden"></div>

  <main class="flex-1 min-w-0 w-full lg:ml-72">
    <header class="min-h-16 bg-white/95 backdrop-blur border-b border-slate-200 flex items-center justify-between gap-3 px-4 sm:px-5 lg:px-8 sticky top-0 z-20">
      <div class="flex items-center gap-3">
        <button id="adminSidebarToggle" type="button" class="inline-flex lg:hidden items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-700">
          <span class="material-symbols-outlined">menu</span>
        </button>
        <div><h1 class="font-extrabold text-slate-900"><?= admin_e($title) ?></h1><p class="hidden text-xs text-slate-500 sm:block">Kelola data dan pekerjaan InoSakti</p></div>
      </div>
      <a href="<?= admin_e(admin_url('/')) ?>" class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-bold text-brand hover:bg-blue-50 focus:outline-none focus:ring-4 focus:ring-cyan/20"><span class="material-symbols-outlined text-lg" aria-hidden="true">open_in_new</span><span class="hidden sm:inline">Lihat Website</span></a>
    </header>
    <div class="p-4 sm:p-5 lg:p-8">
      <?php $flash = admin_get_flash(); ?>
      <?php if ($flash): ?>
        <div role="status" class="mb-6 rounded-xl border px-4 py-3 text-sm font-semibold <?= $flash['type'] === 'error' ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' ?>">
          <?= admin_e((string) $flash['message']) ?>
        </div>
      <?php endif; ?>
<?php
}

function admin_render_end(): void
{
    ?>
    </div>
  </main>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const sidebar = document.getElementById('adminSidebar');
  const toggle = document.getElementById('adminSidebarToggle');
  const backdrop = document.getElementById('adminSidebarBackdrop');

  function openSidebar() {
    if (!sidebar || !backdrop) return;
    sidebar.classList.remove('-translate-x-full');
    backdrop.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
  }

  function closeSidebar() {
    if (!sidebar || !backdrop) return;
    sidebar.classList.add('-translate-x-full');
    backdrop.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  }

  toggle?.addEventListener('click', function () {
    if (sidebar?.classList.contains('-translate-x-full')) {
      openSidebar();
    } else {
      closeSidebar();
    }
  });

  backdrop?.addEventListener('click', closeSidebar);
  document.querySelectorAll('#adminSidebar a').forEach((link) => {
    link.addEventListener('click', function () {
      if (window.innerWidth < 1024) closeSidebar();
    });
  });
  window.addEventListener('resize', function () {
    if (window.innerWidth >= 1024) {
      document.body.classList.remove('overflow-hidden');
      backdrop?.classList.add('hidden');
      sidebar?.classList.remove('-translate-x-full');
      return;
    }
    sidebar?.classList.add('-translate-x-full');
    backdrop?.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  });
  document.querySelectorAll('form[data-confirm]').forEach((form) => form.addEventListener('submit', function (event) {
    if (!window.confirm(this.dataset.confirm || 'Lanjutkan tindakan ini?')) event.preventDefault();
  }));
  document.querySelectorAll('form').forEach((form) => form.addEventListener('submit', function () {
    const button = this.querySelector('button[type="submit"],button:not([type])');
    if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); }
  }));
});
</script>
</body>
</html>
<?php
}


<?php
declare(strict_types=1);

function admin_ui_query_url(string $path, array $query): string
{
    $query = array_filter($query, static fn(mixed $value): bool => $value !== '' && $value !== null);
    return admin_url($path) . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}

function admin_ui_status_label(string $status): string
{
    return [
        'active'=>'Aktif','inactive'=>'Nonaktif','pending'=>'Menunggu','paid'=>'Dibayar','processing'=>'Diproses',
        'shipped'=>'Dikirim','completed'=>'Selesai','cancelled'=>'Dibatalkan','failed'=>'Gagal','expired'=>'Kedaluwarsa',
        'awaiting_upload'=>'Menunggu bukti','submitted'=>'Perlu verifikasi','approved'=>'Disetujui','rejected'=>'Ditolak',
        'draft'=>'Draft','published'=>'Terbit','archived'=>'Diarsipkan','scheduled'=>'Dijadwalkan',
    ][$status] ?? ucwords(str_replace('_', ' ', $status));
}

function admin_ui_status_badge(string $status, ?string $label = null): void
{
    $tone = match ($status) {
        'active','paid','completed','approved','published' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'pending','processing','awaiting_upload','submitted','draft','scheduled' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'cancelled','failed','expired','rejected','inactive' => 'bg-red-50 text-red-700 ring-red-600/20',
        'shipped' => 'bg-cyan-50 text-cyan-700 ring-cyan-600/20',
        default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    };
    echo '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset ' . $tone . '">' . admin_e($label ?? admin_ui_status_label($status)) . '</span>';
}

function admin_ui_page_header(array $data): void
{
    $eyebrow = (string)($data['eyebrow'] ?? 'Administrasi');
    $title = (string)($data['title'] ?? '');
    $description = (string)($data['description'] ?? '');
    $actionLabel = trim((string)($data['action_label'] ?? ''));
    $actionHref = (string)($data['action_href'] ?? '#');
    $actionId = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($data['action_id'] ?? ''));
    ?>
    <section class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div class="min-w-0"><p class="text-[11px] font-extrabold uppercase tracking-[.18em] text-brand"><?= admin_e($eyebrow) ?></p><h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl"><?= admin_e($title) ?></h2><?php if ($description !== ''): ?><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500"><?= admin_e($description) ?></p><?php endif; ?></div>
      <?php if ($actionLabel !== ''): ?><?php if ($actionId !== ''): ?><button id="<?= admin_e($actionId) ?>" type="button" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-blue-900/10 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-cyan-200"><span class="material-symbols-outlined text-xl" aria-hidden="true">add</span><span data-action-label><?= admin_e($actionLabel) ?></span></button><?php else: ?><a href="<?= admin_e($actionHref) ?>" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-blue-900/10 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-cyan-200"><span class="material-symbols-outlined text-xl" aria-hidden="true">add</span><span><?= admin_e($actionLabel) ?></span></a><?php endif; ?><?php endif; ?>
    </section>
    <?php
}

function admin_ui_empty_state(array $data): void
{
    $icon = (string)($data['icon'] ?? 'inbox'); $title = (string)($data['title'] ?? 'Belum ada data'); $description = (string)($data['description'] ?? '');
    $actionLabel = trim((string)($data['action_label'] ?? '')); $actionHref = (string)($data['action_href'] ?? '#');
    ?><div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center"><span aria-hidden="true" class="material-symbols-outlined text-5xl text-slate-300"><?= admin_e($icon) ?></span><h3 class="mt-3 font-extrabold text-slate-900"><?= admin_e($title) ?></h3><?php if ($description !== ''): ?><p class="mx-auto mt-2 max-w-md text-sm text-slate-500"><?= admin_e($description) ?></p><?php endif; ?><?php if ($actionLabel !== ''): ?><a href="<?= admin_e($actionHref) ?>" class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-brand px-4 py-2 text-sm font-bold text-white"><?= admin_e($actionLabel) ?></a><?php endif; ?></div><?php
}

function admin_ui_attention_card(array $data): void
{
    $count = (int)($data['count'] ?? 0); $title = (string)($data['title'] ?? ''); $description = (string)($data['description'] ?? ''); $href = (string)($data['href'] ?? '#');
    $icon = (string)($data['icon'] ?? 'notifications'); $tone = (string)($data['tone'] ?? 'blue');
    $colors = ['blue'=>'bg-blue-50 text-blue-700','cyan'=>'bg-cyan-50 text-cyan-700','amber'=>'bg-amber-50 text-amber-800','red'=>'bg-red-50 text-red-700'];
    ?><a href="<?= admin_e($href) ?>" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-cyan-100"><div class="flex items-start justify-between gap-4"><span class="inline-flex h-11 w-11 items-center justify-center rounded-xl <?= $colors[$tone] ?? $colors['blue'] ?>"><span aria-hidden="true" class="material-symbols-outlined"><?= admin_e($icon) ?></span></span><span class="text-3xl font-black text-slate-950"><?= $count ?></span></div><h3 class="mt-4 font-extrabold text-slate-900"><?= admin_e($title) ?></h3><p class="mt-1 text-sm leading-5 text-slate-500"><?= admin_e($description) ?></p><span class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-brand">Buka daftar <span aria-hidden="true" class="material-symbols-outlined text-base transition group-hover:translate-x-0.5">arrow_forward</span></span></a><?php
}

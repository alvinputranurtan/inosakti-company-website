  <?php if(!$editingCourse&&!$isCreateMode): admin_ui_page_header(['eyebrow'=>'Konten','title'=>'Kursus','description'=>'Kelola struktur, materi, evaluasi, dan publikasi kursus dari satu tempat.','action_label'=>'Buat Kursus','action_href'=>admin_url('/admin/courses?mode=create')]); endif; ?>
  <form method="get" class="admin-card grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Filter kursus">
    <label class="xl:col-span-2"><span class="sr-only">Cari kursus</span><input name="q" value="<?= admin_e($courseFilters['q']) ?>" class="admin-field" placeholder="Cari judul atau slug…"></label>
    <label><span class="sr-only">Status</span><select name="status" class="admin-field"><option value="">Semua status</option><?php foreach(['draft'=>'Draft','published'=>'Terbit','archived'=>'Arsip'] as $value=>$label): ?><option value="<?= $value ?>" <?= $courseFilters['status']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
    <?php if($courseCategories): ?><label><span class="sr-only">Kategori</span><select name="category" class="admin-field"><option value="0">Semua kategori</option><?php foreach($courseCategories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $courseFilters['category']===(int)$category['id']?'selected':'' ?>><?= admin_e($category['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <?php if($courseGroups): ?><label><span class="sr-only">Kelompok</span><select name="group" class="admin-field"><option value="">Semua kelompok</option><?php foreach($courseGroups as $group): ?><option value="<?= admin_e($group) ?>" <?= $courseFilters['group']===$group?'selected':'' ?>><?= admin_e($group) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <div class="flex gap-2 sm:col-span-2 xl:col-span-5"><button class="admin-button-primary">Terapkan Filter</button><a class="admin-button-secondary" href="<?= admin_e(admin_url('/admin/courses')) ?>">Reset</a><span class="ml-auto self-center text-sm font-bold text-slate-500"><?= count($rows) ?> kursus</span></div>
  </form>
  <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
    <div class="p-5 border-b border-slate-200"><h2 class="font-bold text-lg">Daftar Kursus</h2><p class="text-sm text-slate-500 mt-1">Kelengkapan membantu menentukan apa yang perlu dikerjakan berikutnya.</p></div>

    <div class="md:hidden p-4 space-y-3">
      <?php foreach ($rows as $idx => $r): ?>
        <div class="rounded-xl border border-slate-200 p-4">
          <div class="font-semibold text-slate-800"><?= ($idx + 1) ?>. <?= admin_e((string) $r['title']) ?></div>
          <div class="mt-1 text-xs text-slate-500">URL: <?= admin_e((string) (($r['slug'] ?? '') !== '' ? '/learning/' . (string) $r['slug'] : '-')) ?></div>
          <div class="text-xs text-slate-500">Kategori: <?= admin_e((string) ($r['category_name'] ?? '-')) ?></div>
          <div class="text-xs text-slate-500">Author: <?= admin_e((string) ($r['author_name'] ?? '-')) ?></div>
          <div class="text-xs text-slate-500">Student: <?= (int) ($r['student_count'] ?? 0) ?></div>
          <div class="mt-2 text-xs text-slate-500">Harga: Rp <?= number_format((float) $r['price'], 0, ',', '.') ?></div>
          <div class="mt-3"><div class="flex justify-between text-xs font-bold"><span>Kelengkapan</span><span><?= (int)$r['completeness']['percent'] ?>%</span></div><div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand" style="width:<?= (int)$r['completeness']['percent'] ?>%"></div></div></div>
          <div class="text-xs text-slate-500">Published: <?= admin_e((string) ($r['published_at'] ?? '-')) ?></div>
          <div class="mt-2">
            <span class="px-2 py-1 rounded-full text-xs font-bold <?= $r['status'] === 'published' ? 'bg-emerald-100 text-emerald-700' : ($r['status'] === 'draft' ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-700') ?>">
              <?= admin_e(admin_ui_status_label((string) $r['status'])) ?>
            </span>
          </div>
          <form method="post" class="mt-3 flex flex-col gap-2" data-confirm="Ubah status publikasi kursus <?= admin_e((string)$r['title']) ?>?">
            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
            <input type="hidden" name="action" value="status_update">
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <select name="status" class="rounded-lg border-slate-300 text-sm w-full">
              <?php foreach (['draft', 'published', 'archived'] as $s): ?>
                <option value="<?= $s ?>" <?= $s === $r['status'] ? 'selected' : '' ?>><?= $s ?></option>
              <?php endforeach; ?>
            </select>
            <button class="px-3 py-2 bg-blue-800 text-white rounded-lg font-semibold w-full">Simpan</button>
          </form>
          <a href="<?= admin_e(admin_url('/admin/courses?course_id=' . (int) $r['id'])) ?>" class="mt-2 block text-center px-3 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
        </div>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <div class="text-center text-sm text-slate-500 py-4">Belum ada data courses.</div>
      <?php endif; ?>
    </div>

    <div class="hidden md:block overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] tracking-wider">
        <tr>
          <th class="px-4 py-3 text-left">Urutan</th>
          <th class="px-4 py-3 text-left">Judul</th>
          <th class="px-4 py-3 text-left">URL</th>
          <th class="px-4 py-3 text-left">Kategori</th>
          <th class="px-4 py-3 text-left">Author</th>
          <th class="px-4 py-3 text-left">Student</th>
          <th class="px-4 py-3 text-left">Kelengkapan</th>
          <th class="px-4 py-3 text-left">Harga</th>
          <th class="px-4 py-3 text-left">Published</th>
          <th class="px-4 py-3 text-left">Status</th>
          <th class="px-4 py-3 text-right">Aksi</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        <?php foreach ($rows as $idx => $r): ?>
          <tr>
            <td class="px-4 py-3"><?= ($idx + 1) ?></td>
            <td class="px-4 py-3 font-semibold text-slate-800"><?= admin_e((string) $r['title']) ?></td>
            <td class="px-4 py-3 text-slate-500"><?= admin_e((string) (($r['slug'] ?? '') !== '' ? '/learning/' . (string) $r['slug'] : '-')) ?></td>
            <td class="px-4 py-3"><?= admin_e((string) ($r['category_name'] ?? '-')) ?></td>
            <td class="px-4 py-3"><?= admin_e((string) ($r['author_name'] ?? '-')) ?></td>
            <td class="px-4 py-3"><?= (int) ($r['student_count'] ?? 0) ?></td>
            <td class="px-4 py-3"><div class="font-bold"><?= (int)$r['completeness']['percent'] ?>%</div><div class="mt-1 h-1.5 w-20 rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand" style="width:<?= (int)$r['completeness']['percent'] ?>%"></div></div></td>
            <td class="px-4 py-3">Rp <?= number_format((float) $r['price'], 0, ',', '.') ?></td>
            <td class="px-4 py-3 text-slate-500"><?= admin_e((string) ($r['published_at'] ?? '-')) ?></td>
            <td class="px-4 py-3">
              <span class="px-2 py-1 rounded-full text-xs font-bold <?= $r['status'] === 'published' ? 'bg-emerald-100 text-emerald-700' : ($r['status'] === 'draft' ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-700') ?>">
                <?= admin_e(admin_ui_status_label((string) $r['status'])) ?>
              </span>
            </td>
            <td class="px-4 py-3">
              <form method="post" class="flex flex-col sm:flex-row sm:justify-end gap-2" data-confirm="Ubah status publikasi kursus <?= admin_e((string)$r['title']) ?>?">
                <a href="<?= admin_e(admin_url('/admin/courses?course_id=' . (int) $r['id'])) ?>" class="px-3 py-1.5 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50 text-center">Edit</a>
                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="status_update">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <select name="status" class="rounded-lg border-slate-300 text-sm">
                  <?php foreach (['draft', 'published', 'archived'] as $s): ?>
                    <option value="<?= $s ?>" <?= $s === $r['status'] ? 'selected' : '' ?>><?= $s ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="px-3 py-1.5 bg-blue-800 text-white rounded-lg font-semibold">Simpan</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="11" class="px-4 py-8 text-center text-slate-500">Tidak ada kursus yang cocok dengan filter.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

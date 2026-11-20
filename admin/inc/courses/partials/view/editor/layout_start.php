    <?php admin_ui_page_header(['eyebrow'=>'Editor Kursus','title'=>$editingCourse?(string)$editingCourse['title']:'Buat Kursus','description'=>'Lengkapi kursus langkah demi langkah. Perubahan disimpan melalui tombol Simpan.']); ?>
    <div class="admin-card mb-4 p-4"><div class="flex items-center justify-between gap-4 text-sm"><span class="font-bold">Kelengkapan kursus</span><strong class="text-brand"><?= (int)$editorCompleteness['percent'] ?>%</strong></div><div class="mt-2 h-2 rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand" style="width:<?= (int)$editorCompleteness['percent'] ?>%"></div></div></div>
    <?php if($editorStep['key']==='publish'): ?><section class="admin-card mb-4 p-5"><h3 class="font-extrabold">Pemeriksaan sebelum publikasi</h3><p class="mt-1 text-sm text-slate-500">Selesaikan setiap bagian agar pengalaman peserta tidak terputus.</p><div class="mt-4 grid gap-2 sm:grid-cols-2"><?php $readinessLabels=['basic'=>'Informasi dasar lengkap','structure'=>'Memiliki bab dan materi','media'=>'Konten materi tersedia','evaluation'=>'Evaluasi tersedia','publish'=>'Sudah diterbitkan'];foreach($editorCompleteness['checks'] as $checkKey=>$passed): ?><a href="<?= admin_e(courses_ui_step_url($selectedCourseId,$checkKey==='publish'?'publish':$checkKey,['edit_section'=>$editorTargets[$checkKey]??'metadata'])) ?>" class="flex min-h-11 items-center gap-3 rounded-xl border px-3 py-2 text-sm font-bold <?= $passed?'border-emerald-200 bg-emerald-50 text-emerald-800':'border-amber-200 bg-amber-50 text-amber-800' ?>"><span class="material-symbols-outlined"><?= $passed?'check_circle':'error' ?></span><?= admin_e($readinessLabels[$checkKey]) ?></a><?php endforeach; ?></div></section><?php endif; ?>
    <nav class="mb-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-5" aria-label="Langkah editor kursus">
      <?php foreach($editorStep['steps'] as $stepKey=>$stepInfo): $target=$editorTargets[$stepKey]??'metadata'; ?><a href="<?= admin_e(admin_url('/admin/courses?'.http_build_query(['course_id'=>$selectedCourseId,'mode'=>$isCreateMode?'create':null,'step'=>$stepKey,'edit_section'=>$target]))) ?>" class="course-step <?= $editorStep['key']===$stepKey?'course-step-active':'' ?>" <?= $editorStep['key']===$stepKey?'aria-current="step"':'' ?>><span class="material-symbols-outlined text-lg"><?= admin_e($stepInfo['icon']) ?></span><?= admin_e($stepInfo['label']) ?></a><?php endforeach; ?>
    </nav>
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
      <div class="p-5 border-b border-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-extrabold uppercase tracking-wider text-brand">Langkah <?= array_search($editorStep['key'],array_keys($editorStep['steps']),true)+1 ?> dari 5</p><h3 class="font-bold text-lg"><?= admin_e($editorStep['label']) ?></h3></div><span id="courseSaveState" class="save-state"><span class="material-symbols-outlined text-base">cloud_done</span>Tidak ada perubahan</span></div>
      </div>
      <div class="p-5 bg-slate-50">
        <form id="courseEditorForm" method="post" enctype="multipart/form-data" class="grid lg:grid-cols-2 gap-3">
          <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= (int) ($editingCourse['id'] ?? 0) ?>">
          <input type="hidden" name="course_id" value="<?= (int) ($editingCourse['id'] ?? 0) ?>">
          <input type="hidden" name="step" value="<?= admin_e($editorStep['key']) ?>">
          <div class="lg:col-span-2">
            <label class="block text-xs font-semibold mb-1">Bagian Yang Diedit</label>
            <select id="editSectionSelect" name="edit_section" class="w-full rounded-lg border-slate-300">
              <?php foreach ($editSections as $sec): ?>
                <option value="<?= admin_e((string) ($sec['value'] ?? '')) ?>" <?= ((string) ($sec['value'] ?? '') === $selectedEditSection) ? 'selected' : '' ?>>
                  <?= admin_e((string) ($sec['label'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php $selectedStatus = (string) ($editingCourse['status'] ?? 'draft'); ?>
          <?php $savedGroupLabel = trim((string) ($editingCourse['level_group_label'] ?? '')); ?>
          <?php $selectedLevel = (string) ($editingCourse['level'] ?? 'beginner'); ?>
          <?php if ($selectedLevel === 'group'): ?>
            <?php $selectedLevel = 'custom'; ?>
          <?php endif; ?>
          <?php $isChapter = strpos($selectedEditSection, 'chapter:') === 0; ?>
          <?php $isModule = strpos($selectedEditSection, 'module:') === 0; ?>
          <?php $isFrontCard = $selectedEditSection === 'front-card'; ?>
          <?php $isLanding = $selectedEditSection === 'landing'; ?>

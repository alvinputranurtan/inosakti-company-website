        <?php if ($isChapter && (int) ($selectedChapter['id'] ?? 0) > 0): ?>
          <div id="deleteChapterModal" role="dialog" aria-modal="true" aria-labelledby="deleteChapterTitle" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">
            <div tabindex="-1" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-xl p-5">
              <h4 id="deleteChapterTitle" class="text-base font-bold text-slate-900">Hapus chapter?</h4>
              <p id="deleteChapterMessage" class="mt-2 text-sm text-slate-600">Chapter dan seluruh modul di dalamnya akan dihapus permanen.</p>
              <form method="post" class="mt-4 flex gap-2 justify-end">
                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_chapter_basic">
                <input type="hidden" name="course_id" value="<?= (int) ($editingCourse['id'] ?? 0) ?>">
                <input type="hidden" name="chapter_id" value="<?= (int) ($selectedChapter['id'] ?? 0) ?>">
                <button type="button" id="cancelDeleteChapterButton" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">Ya, Hapus</button>
              </form>
            </div>
          </div>
        <?php endif; ?>
        <?php if ($isModule && (int) ($selectedModuleLesson['id'] ?? 0) > 0): ?>
          <div id="deleteModuleModal" role="dialog" aria-modal="true" aria-labelledby="deleteModuleTitle" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">
            <div tabindex="-1" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-xl p-5">
              <h4 id="deleteModuleTitle" class="text-base font-bold text-slate-900">Hapus modul?</h4>
              <p id="deleteModuleMessage" class="mt-2 text-sm text-slate-600">Modul dan seluruh konten materi di dalamnya akan dihapus permanen.</p>
              <form method="post" class="mt-4 flex gap-2 justify-end">
                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_module_basic">
                <input type="hidden" name="course_id" value="<?= (int) ($editingCourse['id'] ?? 0) ?>">
                <input type="hidden" name="module_lesson_id" value="<?= (int) ($selectedModuleLesson['id'] ?? 0) ?>">
                <button type="button" id="cancelDeleteModuleButton" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">Ya, Hapus</button>
              </form>
            </div>
          </div>
        <?php endif; ?>

<?php
declare(strict_types=1);
$chapter=file_get_contents(__DIR__.'/../admin/inc/courses/partials/actions/chapter.php')?:'';$module=file_get_contents(__DIR__.'/../admin/inc/courses/partials/actions/module.php')?:'';$actions=file_get_contents(__DIR__.'/../admin/inc/courses/partials/actions.php')?:'';$modals=file_get_contents(__DIR__.'/../admin/inc/courses/partials/view/editor/modals.php')?:'';
if(!str_contains($actions,'admin_verify_csrf'))exit(1);foreach(['course_id','chapter_id'] as $needle)if(!str_contains($chapter,$needle))exit(1);
foreach(['course_id','module_lesson_id','JOIN course_modules'] as $needle)if(!str_contains($module,$needle))exit(1);
foreach(['role="dialog"','aria-modal="true"','seluruh modul','seluruh konten materi'] as $needle)if(!str_contains($modals,$needle))exit(1);
echo "Course structure action validation passed.\n";

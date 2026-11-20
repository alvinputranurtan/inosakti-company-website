<?php
declare(strict_types=1);require_once __DIR__.'/../admin/inc/courses/ui.php';
foreach(['basic'=>'Informasi dasar','structure'=>'Struktur kursus','media'=>'Materi & media','evaluation'=>'Evaluasi','publish'=>'Publikasi'] as $key=>$label){$s=courses_ui_step($key,4);if($s['key']!==$key||$s['course_id']!==4||$s['label']!==$label)exit(1);}
$source=file_get_contents(__DIR__.'/../admin/inc/courses/partials/view/editor/layout_start.php')?:'';
foreach(['Langkah editor kursus','course-step-active','aria-current','courseEditorForm','courseSaveState'] as $needle)if(!str_contains($source,$needle))exit(1);
echo "Course editor step validation passed.\n";

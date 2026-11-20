<?php
declare(strict_types=1);require_once __DIR__.'/../admin/inc/courses/completeness.php';
$r=courses_completeness(['title'=>'','slug'=>'','chapter_count'=>0,'lesson_count'=>0,'material_count'=>0,'evaluation_count'=>0,'status'=>'draft']);
if($r['complete']!==0||$r['ready'])exit(1);
$r=courses_completeness(['title'=>'A','slug'=>'a','chapter_count'=>1,'lesson_count'=>1,'material_count'=>1,'evaluation_count'=>1,'status'=>'published']);
if(!$r['ready']||$r['percent']!==100)exit(1);echo "Course completeness validation passed.\n";

<?php
declare(strict_types=1);require_once __DIR__.'/../admin/inc/courses/filters.php';
$f=courses_filters(['q'=>' IoT ','status'=>'published','category'=>'2','group'=>'Pemula']);
if($f!==['q'=>'IoT','status'=>'published','category'=>2,'group'=>'Pemula'])exit(1);
$sql=courses_filter_sql($f,['translations'=>true,'categories'=>true,'groups'=>true]);
if($sql['types']!=='sss is'){} // keep static analyzers from treating values as SQL
if($sql['types']!=='sss'.'is'||!str_contains($sql['where'],'ct.title LIKE ?')||count($sql['params'])!==5)exit(1);
echo "Course filter validation passed.\n";

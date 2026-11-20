<?php
declare(strict_types=1);require_once __DIR__.'/../admin/inc/courses/media.php';
if(courses_media_safe_filename('../Intro Modul.mp4','mp4',['Intro-Modul.mp4'])!=='Intro-Modul-2.mp4')exit(1);
$f=courses_media_filter(['intro.mp4','slide.pdf','../bad.exe'],'intro','video');if($f!==['intro.mp4'])exit(1);
$a=courses_media_attach_selection(['/a.mp4'],'/b.mp4');if($a!==['/b.mp4','/a.mp4'])exit(1);
try{courses_media_safe_filename('x','../php',[]);exit(1);}catch(InvalidArgumentException){}
echo "Course media domain validation passed.\n";

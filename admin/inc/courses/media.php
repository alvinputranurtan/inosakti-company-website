<?php
declare(strict_types=1);
function courses_media_extensions(string $type):array{return $type==='video'?['mp4','webm','ogg']:($type==='presentation'?['ppt','pptx','pdf']:['pdf','zip','doc','docx','xls','xlsx']);}
function courses_media_safe_filename(string $requested,string $extension,array $existing):string
{
    $extension=strtolower(trim($extension,'. '));if(!preg_match('/^[a-z0-9]+$/',$extension))throw new InvalidArgumentException('Ekstensi file tidak valid.');
    $base=pathinfo(basename(str_replace('\\','/',$requested)),PATHINFO_FILENAME);$base=preg_replace('/[^A-Za-z0-9._-]+/','-',$base)??'';$base=trim($base,'.-_');if($base==='')$base='media';
    $used=array_map('strtolower',$existing);$candidate=$base.'.'.$extension;$i=2;while(in_array(strtolower($candidate),$used,true)){$candidate=$base.'-'.$i.'.'.$extension;$i++;}return $candidate;
}
function courses_media_filter(array $files,string $query,string $type):array
{
    $query=strtolower(trim($query));$allowed=courses_media_extensions($type);return array_values(array_filter($files,static function($file)use($query,$allowed){$name=basename((string)$file);$ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));return in_array($ext,$allowed,true)&&($query===''||str_contains(strtolower($name),$query));}));
}
function courses_media_attach_selection(array $current,string $uploadedPath):array
{
    $uploadedPath=trim($uploadedPath);$paths=array_values(array_unique(array_filter(array_map('trim',$current))));if($uploadedPath!==''&&!in_array($uploadedPath,$paths,true))array_unshift($paths,$uploadedPath);return $paths;
}

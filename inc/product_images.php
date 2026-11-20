<?php
declare(strict_types=1);

function product_image_merge_selection(array $selectedPaths, array $uploadedPaths, ?string $primary): array
{
    $paths=[];
    foreach(array_merge($selectedPaths,$uploadedPaths) as $path){$path=trim((string)$path);if($path!==''&&!in_array($path,$paths,true))$paths[]=$path;}
    $primary=trim((string)$primary);
    if($primary===''||!in_array($primary,$paths,true))$primary=$paths[0]??'';
    if($primary!==''){$index=array_search($primary,$paths,true);if($index!==false){unset($paths[$index]);array_unshift($paths,$primary);$paths=array_values($paths);}}
    return ['paths'=>$paths,'primary'=>$primary];
}

function product_image_safe_filename(string $baseName,string $extension,array $existingNames): string
{
    $baseName=trim($baseName,'.- _');$extension=strtolower(ltrim($extension,'.'));
    if($baseName===''||$extension==='')throw new InvalidArgumentException('Nama gambar tidak valid.');
    $candidate=$baseName.'.'.$extension;$suffix=1;
    while(in_array($candidate,$existingNames,true)){$candidate=$baseName.'-'.$suffix.'.'.$extension;$suffix++;}
    return $candidate;
}

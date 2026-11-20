<?php
declare(strict_types=1);
$expected=['INV-LCD-16X2-YELLOW'=>1,'INV-LCD-16X2-BLUE'=>1,'INV-LCD-20X4-BLUE'=>1,'INV-TDS-METER'=>2,'INV-ESP32-DEVKITC-V1-TYPEC-CP2102'=>1,'INV-DURADUS-MINI'=>2];
$db=new mysqli((string)getenv('DB_HOST'),(string)getenv('DB_USER'),(string)getenv('DB_PASS'),(string)getenv('DB_NAME'),(int)getenv('DB_PORT'));
if($db->connect_error){fwrite(STDERR,"Database connection failed.\n");exit(1);}
$marks=implode(',',array_fill(0,count($expected),'?'));$types=str_repeat('s',count($expected));$skus=array_keys($expected);
$stmt=$db->prepare("SELECT sku,stock,price,image_path FROM products WHERE sku IN ($marks)");$stmt->bind_param($types,...$skus);$stmt->execute();$rows=[];foreach($stmt->get_result() as $row)$rows[$row['sku']]=$row;$stmt->close();
$errors=[];foreach($expected as $sku=>$stock){if(!isset($rows[$sku])){$errors[]="Missing $sku";continue;}if((int)$rows[$sku]['stock']!==$stock)$errors[]="Stock $sku expected $stock got ".$rows[$sku]['stock'];if((float)$rows[$sku]['price']!==0.0)$errors[]="Unexpected price for $sku";foreach(preg_split('/[|,]/',(string)$rows[$sku]['image_path'])?:[] as $path){if($path!==''&&!is_file(dirname(__DIR__).'/'.ltrim($path,'/')))$errors[]="Missing image $sku: $path";}}
if($errors){fwrite(STDERR,implode("\n",$errors)."\n");exit(1);}echo "Additional stock opname validation passed for ".count($expected)." products.\n";

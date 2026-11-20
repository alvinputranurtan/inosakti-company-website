<?php
declare(strict_types=1);
$db=new mysqli((string)getenv('DB_HOST'),(string)getenv('DB_USER'),(string)getenv('DB_PASS'),(string)getenv('DB_NAME'),(int)getenv('DB_PORT'));
if($db->connect_error)exit(1);
$result=$db->query("SELECT sku,price,shopee_price FROM products WHERE is_active=1 AND stock>0 AND price<=0");
if($result->num_rows>0){foreach($result as $row)fwrite(STDERR,"Still unpriced: {$row['sku']}\n");exit(1);}
$result=$db->query("SELECT sku,price,shopee_price,purchase_price FROM products WHERE sku LIKE 'INV-%' AND is_active=1 AND stock>0");$checked=0;$errors=[];
foreach($result as $row){$web=(float)$row['price'];$shop=(float)($row['shopee_price']??0);if($web<=0||$shop<=0)continue;$checked++;if(((int)$web)%250!==0||((int)$shop)%250!==0)$errors[]="Not rounded: {$row['sku']}";if($shop<$web)$errors[]="Shopee below web: {$row['sku']}";}
if($checked<37)$errors[]="Only $checked priced inventory rows checked";
if($errors){fwrite(STDERR,implode("\n",$errors)."\n");exit(1);}echo "Market pricing validation passed for $checked active inventory products.\n";

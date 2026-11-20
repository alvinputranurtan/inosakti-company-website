<?php
declare(strict_types=1);require_once __DIR__.'/../admin/inc/product_filters.php';
$f=admin_product_filters(['q'=>' esp32 ','category'=>'2','status'=>'bad','stock_state'=>'low','price_state'=>'missing']);
if($f!==['q'=>'esp32','category'=>2,'status'=>'','stock_state'=>'low','price_state'=>'missing']){fwrite(STDERR,"Product filter normalization failed.\n");exit(1);}
$sql=admin_product_filter_sql($f,true);if(!str_contains($sql['where'],'p.name LIKE ?')||!str_contains($sql['where'],'p.category_id=?')||!str_contains($sql['where'],'p.stock BETWEEN 0 AND 2')||!str_contains($sql['where'],'p.price<=0')||$sql['types']!=='sssi'){fwrite(STDERR,"Product filter SQL failed.\n");exit(1);}echo "Admin product filter validation passed.\n";

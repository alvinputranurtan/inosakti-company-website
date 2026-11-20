<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/product_images.php';
function image_assert(bool $condition,string $message):void{if(!$condition){fwrite(STDERR,$message."\n");exit(1);}}
$merged=product_image_merge_selection(['assets/a.png'],['assets/new.png','assets/a.png'],null);
image_assert($merged['paths']===['assets/a.png','assets/new.png'],'Uploaded image must append and deduplicate.');
image_assert($merged['primary']==='assets/a.png','Existing first image must remain primary.');
$new=product_image_merge_selection([],['assets/new.png'],'');
image_assert($new['primary']==='assets/new.png','First upload must become primary.');
image_assert(product_image_safe_filename('photo','png',['photo.png','photo-1.png'])==='photo-2.png','Collision suffix mismatch.');
echo "Product image selection validation passed.\n";

<?php
declare(strict_types=1);
function admin_product_filters(array $input):array
{
    $status=in_array(($input['status']??''),['active','inactive'],true)?$input['status']:'';
    $stock=in_array(($input['stock_state']??''),['low','available','empty'],true)?$input['stock_state']:'';
    $price=in_array(($input['price_state']??''),['priced','missing'],true)?$input['price_state']:'';
    return ['q'=>trim((string)($input['q']??'')),'category'=>max(0,(int)($input['category']??0)),'status'=>$status,'stock_state'=>$stock,'price_state'=>$price];
}
function admin_product_filter_sql(array $filters,bool $hasCategory):array
{
    $where=['1=1'];$types='';$params=[];
    if($filters['q']!==''){$term='%'.$filters['q'].'%';$where[]='(p.name LIKE ? OR p.sku LIKE ? OR p.slug LIKE ?)';$types.='sss';array_push($params,$term,$term,$term);}
    if($hasCategory&&$filters['category']>0){$where[]='p.category_id=?';$types.='i';$params[]=$filters['category'];}
    if($filters['status']!==''){$where[]='p.is_active=?';$types.='i';$params[]=$filters['status']==='active'?1:0;}
    if($filters['stock_state']==='low')$where[]='p.stock BETWEEN 0 AND 2';elseif($filters['stock_state']==='available')$where[]='p.stock>2';elseif($filters['stock_state']==='empty')$where[]='p.stock=0';
    if($filters['price_state']==='priced')$where[]='p.price>0';elseif($filters['price_state']==='missing')$where[]='p.price<=0';
    return ['where'=>implode(' AND ',$where),'types'=>$types,'params'=>$params];
}

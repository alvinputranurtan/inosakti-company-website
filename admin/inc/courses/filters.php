<?php
declare(strict_types=1);
function courses_filters(array $input):array
{
    $statuses=['draft','published','archived'];
    return ['q'=>trim((string)($input['q']??'')),'status'=>in_array(($input['status']??''),$statuses,true)?(string)$input['status']:'','category'=>max(0,(int)($input['category']??0)),'group'=>trim((string)($input['group']??''))];
}
function courses_filter_sql(array $filters,array $capabilities):array
{
    $where=['c.deleted_at IS NULL'];$types='';$params=[];
    if($filters['q']!==''&&($capabilities['translations']??false)){$term='%'.$filters['q'].'%';$where[]='(ct.title LIKE ? OR ct.slug LIKE ?)';$types.='ss';array_push($params,$term,$term);}
    if($filters['status']!==''){$where[]='c.status=?';$types.='s';$params[]=$filters['status'];}
    if($filters['category']>0&&($capabilities['categories']??false)){$where[]='c.category_id=?';$types.='i';$params[]=$filters['category'];}
    if($filters['group']!==''&&($capabilities['groups']??false)){$where[]='c.level_group_label=?';$types.='s';$params[]=$filters['group'];}
    return ['where'=>implode(' AND ',$where),'types'=>$types,'params'=>$params];
}

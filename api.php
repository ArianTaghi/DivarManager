<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function fail(int $status, string $message): never { http_response_code($status); echo json_encode(['error'=>$message], JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405,'روش درخواست پشتیبانی نمی‌شود.');
if (!extension_loaded('curl')) fail(500,'افزونه cURL روی هاست فعال نیست.');
if (PHP_INT_SIZE < 8) fail(500,'PHP باید ۶۴ بیتی باشد.');
$raw=file_get_contents('php://input',false,null,0,32769); if (strlen($raw)>32768) fail(413,'درخواست بیش از حد بزرگ است.');
$input=json_decode($raw,true); if (!is_array($input)) fail(400,'درخواست معتبر نیست.');
require_once __DIR__.'/places-lib.php';
$city=(string)($input['city']??''); if (!preg_match('/^\d{1,12}$/D',$city)) fail(400,'شهر معتبر انتخاب کنید.');
$byId=[]; foreach(get_places()['items'] as $p) $byId[(string)$p['id']]=$p; if (!isset($byId[$city]) || $byId[$city]['type'] !== '2') fail(400,'شهر معتبر انتخاب کنید.');
foreach(get_places($city)['items'] as $p) $byId[(string)$p['id']]=$p;
$districts=$input['districts']??[]; if (!is_array($districts)||count($districts)>100) fail(400,'محله‌ها معتبر نیستند.');
$districts=array_values(array_unique(array_map('strval',$districts))); foreach($districts as $d) if (!isset($byId[$d]) || $byId[$d]['type'] !== '4' || (string)$byId[$d]['parent']!==$city) fail(400,'محله انتخابی با شهر مطابقت ندارد.');
$data=['category'=>['str'=>['value'=>'apartment-sell']]]; if ($districts) $data['districts']=['repeated_string'=>['value'=>$districts]];
foreach (['price','price_per_square','size','building-age','floor','floors_count','unit_per_floor'] as $name) {
 $range=$input[$name]??[]; if(!is_array($range)) fail(400,'بازه نامعتبر است.'); $out=[];
 foreach(['minimum','maximum'] as $bound) { $v=$range[$bound]??''; if($v==='' || $v===null) continue; $v=(string)$v; if (!preg_match('/^\d{1,15}$/D',$v)) fail(400,'مقادیر بازه باید عدد صحیح مثبت باشند.'); $out[$bound]=$v; }
 if(isset($out['minimum'],$out['maximum']) && (int)$out['minimum']>(int)$out['maximum']) fail(400,'حداقل یک بازه از حداکثر آن بیشتر است.');
 if($out) $data[$name]=['number_range'=>$out];
}
foreach(['parking','elevator'] as $name) if (($input[$name]??false)===true) $data[$name]=['boolean'=>['value'=>true]];
foreach(['rooms'=>['یک','دو','سه','چهار','پنج'],'building_direction'=>['north','east','south','west']] as $name=>$allowed) { $v=$input[$name]??[]; if(!is_array($v)||array_diff($v,$allowed)) fail(400,'گزینه انتخاب‌شده معتبر نیست.'); if($v) $data[$name]=['repeated_string'=>['value'=>array_values(array_unique($v))]]; }
$payload=['request_trigger'=>'REQUEST_TRIGGER_NORMAL','source_view'=>'FILTER','disable_recommendation'=>false,'search_data'=>['form_data'=>['data'=>$data], 'server_payload'=>['@type'=>'type.googleapis.com/widgets.SearchData.ServerPayload','additional_form_data'=>['data'=>['sort'=>['str'=>['value'=>'sort_date']]]]]], 'city_ids'=>[$city], 'previous_place_ids'=>[], 'user_selected_location'=>['places'=>[['place_id'=>$city]]], 'previous_user_selected_location'=>['places'=>[]]];
$maxPages=3; $ads=[]; $hasMore=false; $pages=0; $warning=null;
for($i=0;$i<$maxPages;$i++) {
 $ch=curl_init('https://api.divar.ir/v8/postlist/w/search'); curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','Origin: https://divar.ir'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>18,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
 $body=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); $err=curl_error($ch); curl_close($ch);
 if($body===false || $status!==200) { if(!$pages) fail(502,'دریافت اطلاعات از دیوار ناموفق بود (کد '.$status.'). دسترسی سرور و محدودیت سرویس را بررسی کنید.'); $warning='دریافت صفحه بعد ناموفق بود؛ نتیجه فقط بر اساس صفحات دریافت‌شده است.'; $hasMore=true; break; }
 $res=json_decode($body,true); if(!is_array($res)||!isset($res['list_widgets'])||!is_array($res['list_widgets'])) { if(!$pages) fail(502,'پاسخ دیوار با قالب مورد انتظار مطابقت ندارد.'); $warning='ساختار صفحه بعد قابل خواندن نبود.'; $hasMore=true; break; }
 $pages++; foreach($res['list_widgets'] as $widget) { if(($widget['widget_type']??'')!=='POST_ROW') continue; $d=$widget['data']??[]; $token=$d['token']??null; if(!is_string($token)||!preg_match('/^[A-Za-z0-9_-]+$/D',$token)) continue; $ads[$token]=['title'=>(string)($d['title']??''),'price_text'=>(string)($d['middle_description_text']??''),'token'=>$token]; }
 $hasMore=($res['pagination']['has_next_page']??false)===true; if(!$hasMore) break; $next=$res['pagination']['data']??null; if(!is_array($next)){ $warning='اطلاعات ادامه نتایج موجود نبود.'; break; } $payload['pagination_data']=$next; usleep(300000);
}
$sum=0; $valid=0; foreach($ads as &$ad){ $text=strtr($ad['price_text'],['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']); $price=null; if(preg_match('/^\s*([0-9,٬\s]+)\s*تومان\s*$/u',$text,$m)){ $digits=preg_replace('/\D/u','',$m[1]); if($digits!=='' && strlen($digits)<=15 && (int)$digits>0) $price=(int)$digits; } $ad['price']=$price; if($price!==null){$sum+=$price; $valid++;} } unset($ad);
echo json_encode(['ads'=>array_values($ads),'pages'=>$pages,'count'=>count($ads),'priced_count'=>$valid,'average'=>$valid ? (int)round($sum/$valid) : null,'has_more'=>$hasMore,'warning'=>$warning],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);

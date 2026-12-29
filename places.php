<?php
declare(strict_types=1);
require_once __DIR__.'/places-lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); echo '{"error":"Method not allowed"}'; exit; }
$city=isset($_GET['city']) ? (string)$_GET['city'] : null;
if ($city!==null && !preg_match('/^\d{1,12}$/D',$city)) { http_response_code(400); echo '{"error":"Invalid city"}'; exit; }
if($city!==null){$known=false;foreach(get_places()['items'] as $p) if((string)$p['id']===$city){$known=true;break;} if(!$known){http_response_code(400); echo '{"error":"Unknown city"}';exit;}}
echo json_encode(get_places($city),JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);

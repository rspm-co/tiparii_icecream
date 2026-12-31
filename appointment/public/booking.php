<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
if (($_SERVER['HTTPS'] ?? '') !== 'on') { http_response_code(403); echo '{"error":"HTTPS is required."}'; exit; }
$documentRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
$privateRoot = getenv('TIPARII_APPOINTMENT_PRIVATE_ROOT') ?: ($documentRoot ? dirname($documentRoot) . '/tiparii-appointment-private' : '');
$privateRoot = realpath($privateRoot);
if (!$privateRoot || !$documentRoot || $privateRoot === $documentRoot || str_starts_with($privateRoot, rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) { http_response_code(503); echo '{"error":"Booking is not configured."}'; exit; }
$configPath = $privateRoot . '/private/config.php';
if (!is_file($configPath)) { http_response_code(503); echo '{"error":"Booking is not configured."}'; exit; }
$config = require $configPath;
if (!is_array($config) || ($config['booking_enabled'] ?? false) !== true || empty($config['dsn']) || empty($config['db_user']) || empty($config['turnstile_secret']) || empty($config['turnstile_site_key']) || empty($config['turnstile_hostname']) || strlen((string)($config['rate_limit_secret'] ?? '')) < 32) { http_response_code(503); echo '{"error":"Booking is not configured."}'; exit; }
if (strtolower((string)($_SERVER['HTTP_HOST'] ?? '')) !== strtolower((string)$config['turnstile_hostname'])) { http_response_code(403); echo '{"error":"Invalid host."}'; exit; }
$turnstilePath = $privateRoot . '/app/tiparii-turnstile.php';
if (!is_file($turnstilePath)) $turnstilePath = dirname(__DIR__) . '/app/tiparii-turnstile.php';
if (!is_file($turnstilePath)) { http_response_code(503); echo '{"error":"Booking is not configured."}'; exit; }
require $turnstilePath;
session_name('tiparii_appointment'); ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict','path'=>'/']); session_start();
date_default_timezone_set('Asia/Kolkata');
function respond(array $v,int $status=200): never { http_response_code($status); echo json_encode($v,JSON_UNESCAPED_UNICODE); exit; }
function limit_booking_requests(PDO $db, string $secret, string $scope, string $identity, int $maximum): void {
 $bucket=hash_hmac('sha256',$scope.':'.$identity.':'.intdiv(time(),600),$secret);
 $insert=$db->prepare('INSERT INTO tiparii_booking_rate_limits (bucket_hash,hits,expires_at_utc) VALUES (?,1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 20 MINUTE)) ON DUPLICATE KEY UPDATE hits=hits+1');$insert->execute([$bucket]);
 $check=$db->prepare('SELECT hits FROM tiparii_booking_rate_limits WHERE bucket_hash=?');$check->execute([$bucket]);
 if ((int)$check->fetchColumn()>$maximum) { header('Retry-After: 600'); respond(['error'=>'Too many requests. Please wait and try again.'],429); }
}
try {
 $db = new PDO($config['dsn'],$config['db_user'],$config['db_password']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 limit_booking_requests($db,$config['rate_limit_secret'],'ip',$_SERVER['REMOTE_ADDR']??'unknown',($_SERVER['REQUEST_METHOD']??'')==='GET'?120:15);
 $slots=['12:00','13:00','15:00','16:00'];
 $brand=$db->query("SELECT id FROM brands WHERE slug='tiparii' AND is_active=1 LIMIT 1")->fetchColumn();if(!$brand)throw new RuntimeException('Tiparii brand unavailable');
 $_SESSION['tiparii_local_token'] ??= bin2hex(random_bytes(32));
 if ($_SERVER['REQUEST_METHOD']==='GET') {
  $date=$_GET['date']??'';
  if ($date==='') respond(['csrf'=>$_SESSION['tiparii_local_token'],'turnstileSiteKey'=>$config['turnstile_site_key'],'turnstileAction'=>$config['turnstile_action']??'appointment_booking']);
  $day=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
  if (!$day || $day->format('Y-m-d')!==$date || $day<=new DateTimeImmutable('today') || $day>(new DateTimeImmutable('today'))->modify('+15 days') || $day->format('N')==='7') respond(['error'=>'Choose an available date.'],422);
  $query=$db->prepare("SELECT COALESCE(SUM(b.seat_count),0) FROM tiparii_booking_slots s JOIN tiparii_bookings b ON b.slot_id=s.id AND b.status='confirmed' WHERE s.brand_id=? AND s.starts_at_utc<? AND s.ends_at_utc>?");
  $out=[]; foreach($slots as $time){$start=(new DateTimeImmutable("$date $time"))->setTimezone(new DateTimeZone('UTC'));$end=$start->modify('+1 hour');$query->execute([$brand,$end->format('Y-m-d H:i:s'),$start->format('Y-m-d H:i:s')]);$remaining=max(0,10-(int)$query->fetchColumn());$out[]=['time'=>$time,'end'=>$end->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('H:i'),'remaining'=>$remaining,'available'=>$remaining>0];} respond(['slots'=>$out]);
 }
 if ($_SERVER['REQUEST_METHOD']!=='POST') respond(['error'=>'Method not allowed.'],405);
 if ((int)($_SERVER['CONTENT_LENGTH']??0)>16384) respond(['error'=>'Request too large.'],413);
 $raw=file_get_contents('php://input',false,null,0,16385); if($raw===false||strlen($raw)>16384) respond(['error'=>'Request too large.'],413);
 $p=json_decode($raw,true); if(!is_array($p)||!hash_equals($_SESSION['tiparii_local_token'],is_string($p['csrf']??null)?$p['csrf']:'')) respond(['error'=>'Please refresh the page and try again.'],403);
 if (!empty($p['website'])) respond(['error'=>'Unable to process your request.'],422);
 if (!is_string($p['turnstileToken']??null) || !verify_tiparii_turnstile($p['turnstileToken'],$config)) respond(['error'=>'Security verification failed. Please try again.'],422);
 $text=static fn($key,$max)=>mb_substr(trim((string)($p[$key]??'')),0,$max);
 $name=$text('name',120);$phone=preg_replace('/\D/','',$text('phone',20));$city=$text('city',120);$occupation=$text('occupation',120);$region=$text('region',80);$location=$text('location',180);$readiness=$text('readiness',100);$experience=$text('experience',100);$timeline=$text('timeline',100);$email=$text('email',190);$message=$text('message',1000);$date=$text('date',10);$time=$text('time',5);$key=$text('key',64);
 if ($phone !== '') limit_booking_requests($db,$config['rate_limit_secret'],'mobile',$phone,5);
 $seats=filter_var($p['seats']??null,FILTER_VALIDATE_INT); $day=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
 if(mb_strlen($name)<2||!preg_match('/^[6-9][0-9]{9}$/',$phone)||mb_strlen($city)<2||!in_array($occupation,['Business Owner','Salaried Professional','Self Employed','Homemaker','Student','Other'],true)||!in_array($region,['Pune & PCMC','Other than Pune & PCMC'],true)||mb_strlen($location)<2||!in_array($readiness,['Ready to Invest','Arranging Funds','Just Exploring'],true)||!in_array($experience,['Yes','No'],true)||!in_array($timeline,['Within 30 Days','1-3 Months','3-6 Months','Not Decided'],true)||($email&&!filter_var($email,FILTER_VALIDATE_EMAIL))||($p['consent']??null)!==true||!preg_match('/^[a-f0-9]{64}$/',$key)||!$day||$day->format('Y-m-d')!==$date||$day<=new DateTimeImmutable('today')||$day>(new DateTimeImmutable('today'))->modify('+15 days')||$day->format('N')==='7'||!in_array($time,$slots,true)||$seats===false||$seats<1||$seats>3) respond(['error'=>'Please check the required details and select 1 to 3 seats in a valid slot.'],422);
 $db->beginTransaction();
 $existing=$db->prepare('SELECT booking_reference FROM tiparii_bookings WHERE idempotency_key=?');$existing->execute([$key]);if($ref=$existing->fetchColumn()){ $db->commit();respond(['success'=>true,'reference'=>$ref]); }
 $lockName='tiparii_booking_'.substr(hash('sha256', $brand.':'.$phone),0,40);
 $lock=$db->prepare('SELECT GET_LOCK(?, 5)');$lock->execute([$lockName]);if((int)$lock->fetchColumn()!==1)throw new RuntimeException('Could not acquire booking lock');
 $q=$db->prepare('SELECT id FROM leads WHERE brand_id=? AND mobile IN (?,?,?) ORDER BY id LIMIT 2 FOR UPDATE');$q->execute([$brand,$phone,'+91'.$phone,'91'.$phone]);$matches=$q->fetchAll(PDO::FETCH_COLUMN);
 if(count($matches)>1){$db->rollBack();respond(['error'=>'We found multiple enquiries for this number. Please contact our team for help.'],409);} $lead=$matches[0]??null;
 if(!$lead){
  // Some existing installations retain this legacy NOT NULL column. Do not alter it.
  $column=$db->query("SHOW COLUMNS FROM leads LIKE 'investment_budget'")->fetch();
  if($column && strtoupper((string)$column['Null'])==='NO' && $column['Default']===null){$q=$db->prepare("INSERT INTO leads (brand_id,name,mobile,city,preferred_location,message,source,investment_budget) VALUES (?,?,?,?,?,?,?,?)");$q->execute([$brand,$name,$phone,$city,$location,$message?:null,'appointment','']);}
  else{$q=$db->prepare("INSERT INTO leads (brand_id,name,mobile,city,preferred_location,message,source) VALUES (?,?,?,?,?,?,?)");$q->execute([$brand,$name,$phone,$city,$location,$message?:null,'appointment']);}
  $lead=$db->lastInsertId();
 }
 $start=(new DateTimeImmutable("$date $time"))->setTimezone(new DateTimeZone('UTC'));$end=$start->modify('+1 hour');$q=$db->prepare('INSERT INTO tiparii_booking_slots (brand_id,starts_at_utc,ends_at_utc) VALUES (?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id), ends_at_utc=VALUES(ends_at_utc)');$q->execute([$brand,$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s')]);$slot=$db->lastInsertId();
 $q=$db->prepare("SELECT b.seat_count FROM tiparii_booking_slots s JOIN tiparii_bookings b ON b.slot_id=s.id AND b.status='confirmed' WHERE s.brand_id=? AND s.starts_at_utc<? AND s.ends_at_utc>? FOR UPDATE");$q->execute([$brand,$end->format('Y-m-d H:i:s'),$start->format('Y-m-d H:i:s')]);$taken=array_sum(array_column($q->fetchAll(),'seat_count'));if($taken+$seats>10){$db->rollBack();respond(['error'=>'Not enough seats remain for this time. Please choose another slot or fewer seats.'],409);}
 $ref='TIP-'.str_replace('-','',$date).'-'.strtoupper(bin2hex(random_bytes(4)));
 $q=$db->prepare('INSERT INTO tiparii_bookings (brand_id,lead_id,slot_id,booking_reference,idempotency_key,seat_count,email,occupation,region,investment_readiness,business_experience,start_timeline,additional_queries,consented_at_utc) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');$q->execute([$brand,$lead,$slot,$ref,$key,$seats,$email?:null,$occupation,$region,$readiness,$experience,$timeline,$message?:null]);
 $bookingId=(int)$db->lastInsertId();
 $notification=$db->prepare('INSERT INTO tiparii_booking_notifications (booking_id,notification_type,due_at_utc,status) VALUES (?,?,?,?)');
 $now=new DateTimeImmutable('now',new DateTimeZone('UTC'));
 foreach (['confirmation'=>$now,'reminder_24h'=>$start->modify('-24 hours'),'reminder_2h'=>$start->modify('-2 hours')] as $kind=>$due) {
  $notification->execute([$bookingId,$kind,$due->format('Y-m-d H:i:s'),$kind!=='confirmation'&&$due<=$now?'skipped':'awaiting_configuration']);
 }
 $db->commit();respond(['success'=>true,'reference'=>$ref]);
} catch (Throwable $e) { if(isset($db)&&$db->inTransaction())$db->rollBack(); if($e instanceof PDOException && $e->getCode()==='23000') respond(['error'=>'This slot or customer already has an active booking. Please choose another slot or contact us.'],409); error_log('Tiparii appointment: '.get_class($e));respond(['error'=>'The booking service is temporarily unavailable.'],503); }

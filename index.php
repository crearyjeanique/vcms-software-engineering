<?php
declare(strict_types=1);
define('VCMS_APP',true);
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-store');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
require_once __DIR__.'/views/helpers.php';
foreach(['Auth','Checkout','Return'] as $name)require_once __DIR__.'/controllers/'.$name.'Controller.php';
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$page=is_string($_GET['page'] ?? null)?$_GET['page']:'catalog';
$pages=['catalog','login','checkout','returns','dashboard','inventory','history','profile'];
if(!in_array($page,$pages,true)){http_response_code(404);$page='notfound';}
$error=null;$success=$_SESSION['flash']??null;unset($_SESSION['flash']);$result=null;$rows=[];$summary=[];
$role=$_SESSION['role']??null;
if(isset($_SESSION['last_seen']) && time()-$_SESSION['last_seen']>1800){$_SESSION=[];$_SESSION['csrf']=bin2hex(random_bytes(32));$role=null;$error='Session expired. Please log in again.';}
$_SESSION['last_seen']=time();
$protected=in_array($page,['checkout','returns','dashboard','inventory','history','profile'],true);
if($protected && !$role){$page='login';$error=$error??'Please log in to access that page.';}
$forbidden=(in_array($page,['checkout','returns'],true)&&!canCounter($role)) || (in_array($page,['dashboard','inventory'],true)&&!canAdmin($role)) || (in_array($page,['history','profile'],true)&&!canPersonal($role));
if($forbidden){http_response_code(403);$page='forbidden';}
try {
 require __DIR__.'/config/config/db.php';
 // Revalidate the role against the database rather than trusting a stale session.
 if($role){$u=(new User($pdo))->findById((int)$_SESSION['user_id']);if(!$u || $u['role']!==$role){$_SESSION=[];session_regenerate_id(true);header('Location: index.php?page=login');exit;}}
 if($_SERVER['REQUEST_METHOD']==='POST' && !$forbidden){
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);throw new DomainException('Your form expired. Refresh the page and try again.');}
  $action=$_POST['action']??'';
  if($action==='logout'){(new AuthController($pdo))->logout();header('Location: index.php');exit;}
  if($page==='login' && $action==='login'){
   $username=trim((string)($_POST['username']??''));$password=(string)($_POST['password']??'');
   if($username===''||$password==='')throw new DomainException('Username and password are required.');
   $r=(new AuthController($pdo))->login($username,$password);if(!$r['success'])throw new DomainException($r['message']);
   $_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: index.php');exit;
  }
  elseif($page==='checkout' && $action==='checkout' && canCounter($role)){
   $member=positiveId($_POST['member_id']??null);$copy=positiveId($_POST['copy_id']??null);
   $authorizer=null;$borrower=(new User($pdo))->findById($member);
   if($borrower && $borrower['role']==='Staff Personal'){
    $authorizer=positiveId($_POST['authorizer_id']??null);$a=(new User($pdo))->findById($authorizer);
    if(!$a || !password_verify((string)($_POST['authorizer_password']??''),$a['password_hash']))throw new DomainException('Second staff authorization credentials are invalid.');
   }
   $r=(new CheckoutController($pdo))->checkout($member,$copy,(int)$_SESSION['user_id'],(string)($_POST['condition']??''),$authorizer);
   if(!$r['success'])throw new DomainException($r['message']);$_SESSION['flash']=$r['message'];
   header('Location: index.php?page=checkout');exit;
  }
  elseif($page==='returns' && $action==='return' && canCounter($role)){
   $copy=positiveId($_POST['copy_id']??null);$rental=(new Rental($pdo))->findActiveForCopy($copy);
   if(!$rental)throw new DomainException('No active rental found for this copy.');
   $r=(new ReturnController($pdo))->processReturn((int)$rental['rental_id'],(string)($_POST['condition']??''));
   if(!$r['success'])throw new DomainException($r['message']);$_SESSION['return_result']=$r;$_SESSION['flash']=$r['message'];header('Location: index.php?page=returns');exit;
  }
  elseif($page==='inventory' && canAdmin($role)){
   if($action==='video'){
    $title=trim((string)($_POST['title']??''));$cert=$_POST['certificate']??'';$band=$_POST['price_band']??'';$age=filter_var($_POST['min_age']??null,FILTER_VALIDATE_INT);
    $rates=['New Release'=>4.5,'Standard'=>3,'Classic'=>1.5];
    if($title==='' || strlen($title)>50 || !in_array($cert,['G','PG','PG13','GA'],true) || !isset($rates[$band]) || $age===false || $age<0 || $age>120)throw new DomainException('Check title, certificate, minimum age, and price tier.');
    $s=$pdo->prepare('INSERT INTO videos(title,certificate,min_age,price_band,daily_rate) VALUES(?,?,?,?,?)');$s->execute([$title,$cert,$age,$band,$rates[$band]]);
    $_SESSION['flash']='Title added. Video ID: '.$pdo->lastInsertId().'. Register a copy below.';
   } elseif($action==='copy') {
    $id=positiveId($_POST['video_id']??null);$condition=$_POST['condition']??'';
    if(!in_array($condition,['EXCELLENT','GOOD','DAMAGED'],true))throw new DomainException('Select a valid condition.');
    $s=$pdo->prepare('INSERT INTO video_copies(video_id,`condition`,is_available) VALUES(?,?,?)');$s->execute([$id,$condition,$condition==='DAMAGED'?0:1]);$_SESSION['flash']='Copy registered. Copy ID: '.$pdo->lastInsertId().'.';
   } elseif($action==='retire') {
    $id=positiveId($_POST['copy_id']??null);$pdo->beginTransaction();$s=$pdo->prepare('SELECT * FROM video_copies WHERE copy_id=? FOR UPDATE');$s->execute([$id]);$c=$s->fetch();
    if(!$c || $c['retired_at'])throw new DomainException('Copy not found or already retired.');
    if((new Rental($pdo))->findActiveForCopy($id))throw new DomainException('Return the rented copy before retiring it.');
    $s=$pdo->prepare('UPDATE video_copies SET retired_at=NOW(),is_available=0 WHERE copy_id=?');$s->execute([$id]);$pdo->commit();$_SESSION['flash']='Copy retired; rental history preserved.';
   } else throw new DomainException('Unknown inventory action.');
   header('Location: index.php?page=inventory');exit;
  } else {http_response_code(403);throw new DomainException('Action not permitted.');}
 }
 if($page==='catalog'){
  $q=substr(trim((string)($_GET['q']??'')),0,100);$cert=(string)($_GET['certificate']??'');
  $rows=queryRows($pdo,"SELECT v.*, (SELECT COUNT(*) FROM video_copies c WHERE c.video_id=v.video_id AND c.is_available=1 AND c.retired_at IS NULL AND c.`condition` IN ('EXCELLENT','GOOD')) AS available, (SELECT GROUP_CONCAT(c.copy_id ORDER BY c.copy_id SEPARATOR ', ') FROM video_copies c WHERE c.video_id=v.video_id AND c.is_available=1 AND c.retired_at IS NULL AND c.`condition` IN ('EXCELLENT','GOOD')) AS copy_ids FROM videos v WHERE v.title LIKE ? AND (?='' OR certificate=?) ORDER BY title",['%'.$q.'%',$cert,$cert]);
 }
 if($page==='returns'){$result=$_SESSION['return_result']??null;unset($_SESSION['return_result']);}
 if($page==='history')$rows=queryRows($pdo,'SELECT r.*,v.title,COALESCE((SELECT SUM(amount) FROM fees f WHERE f.rental_id=r.rental_id),0) AS fees FROM rentals r JOIN video_copies c ON c.copy_id=r.copy_id JOIN videos v ON v.video_id=c.video_id WHERE r.member_id=? ORDER BY rental_id DESC',[$_SESSION['user_id']]);
 if($page==='profile')$profile=(new User($pdo))->findById((int)$_SESSION['user_id']);
 if($page==='inventory'){$videos=queryRows($pdo,'SELECT * FROM videos ORDER BY title');$rows=queryRows($pdo,'SELECT c.*,v.title FROM video_copies c JOIN videos v ON c.video_id=v.video_id ORDER BY copy_id DESC');}
 if($page==='dashboard'){
  $from=(string)($_GET['from']??date('Y-m-d'));$to=(string)($_GET['to']??date('Y-m-d'));
  foreach([$from,$to] as $d){$dt=DateTime::createFromFormat('!Y-m-d',$d);if(!$dt || $dt->format('Y-m-d')!==$d)throw new DomainException('Enter valid report dates.');}if($from>$to)throw new DomainException('Start date must be before end date.');
  $summary=['titles'=>$pdo->query('SELECT COUNT(*) FROM videos')->fetchColumn(),'copies'=>$pdo->query('SELECT COUNT(*) FROM video_copies WHERE retired_at IS NULL')->fetchColumn(),'active'=>$pdo->query("SELECT COUNT(*) FROM rentals WHERE status IN ('RENTED','OVERDUE')")->fetchColumn()];
  $s=$pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM fees WHERE date BETWEEN ? AND ?');$s->execute([$from,$to]);$summary['fees']=$s->fetchColumn();
  $rows=queryRows($pdo,"SELECT r.*,v.title,COALESCE((SELECT SUM(amount) FROM fees f WHERE f.rental_id=r.rental_id),0) AS fees FROM rentals r JOIN video_copies c ON c.copy_id=r.copy_id JOIN videos v ON v.video_id=c.video_id WHERE r.checkout_date BETWEEN ? AND ? OR (r.status='RETURNED' AND r.return_date BETWEEN ? AND ?) ORDER BY rental_id DESC",[$from,$to,$from,$to]);
 }
} catch(Throwable $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($ex instanceof DomainException)$error=$ex->getMessage();else {error_log($ex->getMessage());http_response_code(503);$error='Database unavailable or setup incomplete. Check the setup guide and try again.';}}
require __DIR__.'/views/header.php';
if($error)echo '<div class="alert alert-danger" role="alert">'.e($error).'</div>';
if($success)echo '<div class="alert alert-success" role="status">'.e($success).'</div>';
require __DIR__.'/views/'.$page.'.php';
require __DIR__.'/views/footer.php';

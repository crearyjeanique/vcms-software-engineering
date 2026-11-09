<?php
require_once __DIR__.'/../models/User.php';
require_once __DIR__.'/../models/VideoCopy.php';
require_once __DIR__.'/../models/Rental.php';
class CheckoutController {
 private PDO $pdo;
 public function __construct(PDO $pdo) {$this->pdo=$pdo;}
 public function checkout(int $memberId,int $copyId,int $staffId,string $condition='GOOD',?int $authorizerId=null): array {
  try {
   $this->pdo->beginTransaction();
   $ids=array_unique([$memberId,$staffId,$authorizerId ?? $staffId]); sort($ids);
   $users=[];
   foreach($ids as $id){$s=$this->pdo->prepare('SELECT * FROM users WHERE user_id=? FOR UPDATE');$s->execute([$id]);$users[$id]=$s->fetch();}
   $member=$users[$memberId]; $staff=$users[$staffId];
   if(!$member) throw new DomainException('Member not found.');
   if(!$staff || !in_array($staff['role'],['Staff On-Duty','System Administrator'],true)) throw new DomainException('An on-duty staff member or administrator must process checkout.');
   $samePerson=fn($a,$b)=>$a['user_id']==$b['user_id'] || (!empty($a['employee_key']) && $a['employee_key']===$b['employee_key']);
   if($samePerson($member,$staff)) throw new DomainException('Staff cannot process their own checkout.');
   $limit=match($member['role']){'Club Member'=>5,'Staff Personal'=>10,default=>0};
   if(!$limit) throw new DomainException('This account has no borrowing privileges.');
   if($member['role']==='Staff Personal') {
    if(empty($member['employee_key']) || empty($staff['employee_key'])) throw new DomainException('Administrator must link staff identities before personal borrowing.');
    $approver=$users[$authorizerId ?? 0] ?? null;
    if(!$approver || !in_array($approver['role'],['Staff On-Duty','System Administrator'],true) || empty($approver['employee_key']) || $samePerson($member,$approver) || $samePerson($staff,$approver)) throw new DomainException('Staff personal checkout needs a separate second staff authorizer.');
   }
   $s=$this->pdo->prepare('SELECT c.*,v.title,v.certificate,v.min_age,v.daily_rate FROM video_copies c JOIN videos v ON c.video_id=v.video_id WHERE copy_id=? FOR UPDATE');$s->execute([$copyId]);$copy=$s->fetch();
   if(!$copy || !$copy['is_available'] || $copy['retired_at'] || $copy['condition']==='DAMAGED') throw new DomainException('Copy is unavailable, damaged, or retired.');
   if(!in_array($condition,['EXCELLENT','GOOD'],true)) throw new DomainException('Only EXCELLENT or GOOD copies can be checked out.');
   $u=new User($this->pdo);$age=$u->getAge($member['date_of_birth']);
   if($age<0 || $age<(int)$copy['min_age']) throw new DomainException('Age verification failed: minimum age is '.$copy['min_age'].'.');
   if($u->countActiveRentals($memberId)>=$limit) throw new DomainException('Borrowing limit reached ('.$limit.').');
   $due=date('Y-m-d',strtotime('+7 days'));
   $rid=(new Rental($this->pdo))->create($memberId,$copyId,$staffId,date('Y-m-d'),$due);
   $s=$this->pdo->prepare('UPDATE video_copies SET is_available=0,`condition`=? WHERE copy_id=?');$s->execute([$condition,$copyId]);
   if($authorizerId){$s=$this->pdo->prepare('INSERT INTO rental_approvals(rental_id,authorizer_id) VALUES(?,?)');$s->execute([$rid,$authorizerId]);}
   $this->pdo->commit();
   return ['success'=>true,'message'=>'Checked out "'.$copy['title'].'". Due '.$due.'.','rentalId'=>$rid,'dueDate'=>$due,'rate'=>$copy['daily_rate']];
  } catch(Throwable $e) {if($this->pdo->inTransaction())$this->pdo->rollBack();if(!($e instanceof DomainException))error_log($e->getMessage());return ['success'=>false,'message'=>$e instanceof DomainException?$e->getMessage():'Checkout failed. Please try again.'];}
 }
}

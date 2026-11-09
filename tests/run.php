<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!str_ends_with(getenv('DB_NAME')?:'', '_test'))die("Set DB_NAME to a disposable database ending in _test.\n");
require __DIR__.'/../config/config/db.php';
require __DIR__.'/../views/helpers.php';
require __DIR__.'/../controllers/CheckoutController.php';
require __DIR__.'/../controllers/ReturnController.php';
require __DIR__.'/../controllers/AuthController.php';
$tests=[];
function check($id,$objective,$input,$expected,$fn){global $tests;try{$actual=$fn();$pass=$actual===$expected;}catch(Throwable $e){$actual=get_class($e).': '.$e->getMessage();$pass=false;}$tests[]=compact('id','objective','input','expected','actual','pass');}
function q($sql,$args=[]){global $pdo;$s=$pdo->prepare($sql);$s->execute($args);return $s;}
// Explicit disposable test data only.
foreach(['rental_approvals','fees','rentals','video_copies','videos','users'] as $t)$pdo->exec('DELETE FROM '.$t);
$people=[['member','Club Member','1990-01-01',null],['personal','Staff Personal','1990-01-01','E1'],['duty','Staff On-Duty','1990-01-01','E2'],['admin','System Administrator','1990-01-01','E3'],['minor','Club Member','2018-01-01',null],['sameemployee','Staff On-Duty','1990-01-01','E1']];
foreach($people as $i=>$v)q('INSERT INTO users(user_id,username,password_hash,role,date_of_birth,employee_key) VALUES(?,?,?,?,?,?)',[$i+1,$v[0],password_hash('DemoPass123!',PASSWORD_DEFAULT),$v[1],$v[2],$v[3]]);
q("INSERT INTO videos(video_id,title,certificate,min_age,price_band,daily_rate) VALUES(1,'The Ocean Between','G',0,'Standard',3),(2,'Night Signal','GA',18,'New Release',4.5),(3,'A Summer in June','PG',0,'Classic',1.5)");
for($i=1;$i<=40;$i++)q("INSERT INTO video_copies(copy_id,video_id,is_available,`condition`) VALUES(?,?,1,'EXCELLENT')",[$i,$i===2?2:($i===40?3:1)]);
$u=new User($pdo);$co=new CheckoutController($pdo);$ret=new ReturnController($pdo);
check('UT01','Age on birthday',date('Y-m-d',strtotime('-18 years')),18,fn()=>$u->getAge(date('Y-m-d',strtotime('-18 years'))));
check('UT02','Age before birthday','18 years ago plus 1 day',17,fn()=>$u->getAge(date('Y-m-d',strtotime('-18 years +1 day'))));
check('UT03','Reject future birth date','tomorrow',-1,fn()=>$u->getAge(date('Y-m-d',strtotime('+1 day'))));
foreach(['0','-1','1.5','abc','2147483648'] as $i=>$id)check('UT'.str_pad((string)(4+$i),2,'0',STR_PAD_LEFT),'Reject invalid ID',$id,true,function()use($id){try{positiveId($id);return false;}catch(DomainException $e){return true;}});
check('UT09','Accept valid ID','42',42,fn()=>positiveId('42'));
check('UT10','Escape HTML','<script>', '&lt;script&gt;',fn()=>e('<script>'));
check('UT11','Staff personal has no counter access','Staff Personal',false,fn()=>canCounter('Staff Personal'));
check('UT12','On-duty has counter access','Staff On-Duty',true,fn()=>canCounter('Staff On-Duty'));
check('IT01','Valid checkout saves rental and due date','member 1 / copy 1 / duty 3',true,function()use($co){$r=$co->checkout(1,1,3);$a=q('SELECT * FROM rentals WHERE rental_id=?',[$r['rentalId']??0])->fetch();return $r['success'] && $a['return_date']===null && $a['due_date']===date('Y-m-d',strtotime('+7 days')) && q('SELECT is_available FROM video_copies WHERE copy_id=1')->fetchColumn()===0;});
check('IT02','Block unavailable copy','copy 1 twice',false,fn()=>$co->checkout(1,1,3)['success']);
check('IT03','Block underage borrower','minor 5 / copy 2 minimum 18',false,fn()=>$co->checkout(5,2,3)['success']);
check('IT04','Block personal staff processing','processor 2',false,fn()=>$co->checkout(1,3,2)['success']);
check('IT05','Block direct self-processing','borrower 3 = processor 3',false,fn()=>$co->checkout(3,3,3)['success']);
check('IT06','Block same employee across accounts','borrower 2 / processor 6 / employee E1',false,fn()=>$co->checkout(2,3,6,'GOOD',4)['success']);
check('IT07','Require second staff approval','personal borrower 2 / no approver',false,fn()=>$co->checkout(2,3,3)['success']);
check('IT08','Staff rental with independent approval','borrower 2 / processor 3 / approver 4',true,fn()=>$co->checkout(2,3,3,'GOOD',4)['success']);
check('IT09','Admin account cannot borrow','borrower 4',false,fn()=>$co->checkout(4,4,3)['success']);
check('IT10','Reject damaged checkout condition','DAMAGED',false,fn()=>$co->checkout(1,4,3,'DAMAGED')['success']);
check('IT11','On-time return updates state with zero fees','rental for copy 1 / GOOD',true,function()use($ret){$id=q('SELECT rental_id FROM rentals WHERE copy_id=1')->fetchColumn();$r=$ret->processReturn($id,'GOOD');return $r['success']&&$r['total']==0&&q('SELECT is_available FROM video_copies WHERE copy_id=1')->fetchColumn()===1;});
check('IT12','Block double return','copy 1 previous rental',false,fn()=>$ret->processReturn(q('SELECT rental_id FROM rentals WHERE copy_id=1')->fetchColumn(),'GOOD')['success']);
check('IT13','Three-day late and damaged return','due three days ago / DAMAGED',true,function()use($co,$ret){$r=$co->checkout(1,4,3);q('UPDATE rentals SET due_date=? WHERE rental_id=?',[date('Y-m-d',strtotime('-3 days')),$r['rentalId']]);$r=$ret->processReturn($r['rentalId'],'DAMAGED');return $r['total']===29.5 && $r['lateFee']===4.5 && $r['damageFee']===25.0 && q('SELECT is_available FROM video_copies WHERE copy_id=4')->fetchColumn()===0;});
check('IT14','Reject damaged stock','copy 4 after return',false,fn()=>$co->checkout(1,4,3)['success']);
check('IT15','Member boundary five then reject sixth','copies 5..10',true,function()use($co){for($i=5;$i<=9;$i++)if(!$co->checkout(1,$i,3)['success'])return false;return !$co->checkout(1,10,3)['success'];});
check('IT16','Staff boundary ten then reject eleventh','existing one plus copies 11..20',true,function()use($co){for($i=11;$i<=19;$i++)if(!$co->checkout(2,$i,3,'GOOD',4)['success'])return false;return !$co->checkout(2,20,3,'GOOD',4)['success'];});
check('IT17','Rollback failed checkout','missing member',true,function()use($co){$before=q('SELECT COUNT(*) FROM rentals')->fetchColumn();$co->checkout(999,20,3);return $before===q('SELECT COUNT(*) FROM rentals')->fetchColumn() && q('SELECT is_available FROM video_copies WHERE copy_id=20')->fetchColumn()===1;});
check('IT18','Reject invalid return condition','LOST',false,fn()=>$ret->processReturn(q('SELECT rental_id FROM rentals WHERE copy_id=5')->fetchColumn(),'LOST')['success']);
check('IT19','Return OVERDUE rental','status OVERDUE',true,function()use($ret){$id=q('SELECT rental_id FROM rentals WHERE copy_id=5')->fetchColumn();q("UPDATE rentals SET status='OVERDUE' WHERE rental_id=?",[$id]);return $ret->processReturn($id,'EXCELLENT')['success'];});
check('IT20','Correct password login','member / DemoPass123!',true,fn()=>(new AuthController($pdo))->login('member','DemoPass123!')['success']);
check('IT21','Wrong password rejection','member / wrong',false,fn()=>(new AuthController($pdo))->login('member','wrong')['success']);
check('IT22','SQL injection login rejection',"' OR 1=1 --",false,fn()=>(new AuthController($pdo))->login("' OR 1=1 --",'x')['success']);
check('IT23','Unknown account rejection','nobody',false,fn()=>(new AuthController($pdo))->login('nobody','x')['success']);
check('IT24','Rollback after SQL write failure','Injected copy-update failure',true,function()use($co){
 $before=q('SELECT COUNT(*) FROM rentals')->fetchColumn();
 q("CREATE TRIGGER test_fail_copy BEFORE UPDATE ON video_copies FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Injected test failure'");
 try{$r=$co->checkout(5,30,3);return !$r['success'] && q('SELECT COUNT(*) FROM rentals')->fetchColumn()===$before && q('SELECT is_available FROM video_copies WHERE copy_id=30')->fetchColumn()===1;}finally{q('DROP TRIGGER test_fail_copy');}
});
check('NF03','Database query latency','100 prepared title searches',true,function(){ $max=0;for($i=0;$i<100;$i++){$t=microtime(true);q('SELECT * FROM videos WHERE title LIKE ?',['%Night%'])->fetchAll();$max=max($max,(microtime(true)-$t)*1000);}file_put_contents(__DIR__.'/query-timing.json',json_encode(['queries'=>100,'max_ms'=>$max]));return $max<2000;});
file_put_contents(__DIR__.'/results.json',json_encode($tests,JSON_PRETTY_PRINT));
foreach($tests as $t)echo $t['id'].' '.($t['pass']?'PASS':'FAIL').' '.$t['objective'].' | actual='.json_encode($t['actual'])."\n";
echo count(array_filter($tests,fn($t)=>$t['pass'])).'/'.count($tests)." passed\n";
exit(count(array_filter($tests,fn($t)=>!$t['pass']))?1:0);

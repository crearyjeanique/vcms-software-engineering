<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!in_array('--demo',$argv,true))die("Local demo data only. Run: php seed.php --demo\n");
require __DIR__.'/config/config/db.php';
$accounts=[['demo_member','Club Member',null],['demo_personal','Staff Personal','DEMO-A'],['demo_duty','Staff On-Duty','DEMO-B'],['demo_admin','System Administrator','DEMO-C']];
foreach($accounts as [$name,$role,$employee]){
 $s=$pdo->prepare('SELECT user_id FROM users WHERE username=?');$s->execute([$name]);$id=$s->fetchColumn();
 if(!$id){$s=$pdo->prepare('INSERT INTO users(username,password_hash,role,date_of_birth,employee_key) VALUES(?,?,?,?,?)');$s->execute([$name,password_hash('DemoPass123!',PASSWORD_DEFAULT),$role,'1990-01-01',$employee]);$id=$pdo->lastInsertId();}
 echo "$name | $role | ID $id\n";
}
foreach([['The Ocean Between','G',0,'Standard',3],['Night Signal','GA',18,'New Release',4.5],['A Summer in June','PG',0,'Classic',1.5]] as $film){
 $s=$pdo->prepare('SELECT video_id FROM videos WHERE title=?');$s->execute([$film[0]]);if($s->fetchColumn())continue;
 $s=$pdo->prepare('INSERT INTO videos(title,certificate,min_age,price_band,daily_rate) VALUES(?,?,?,?,?)');$s->execute($film);$id=$pdo->lastInsertId();
 $s=$pdo->prepare("INSERT INTO video_copies(video_id,`condition`,is_available) VALUES(?,'EXCELLENT',1)");for($i=0;$i<3;$i++)$s->execute([$id]);
}
echo "New demo accounts use DemoPass123! Existing accounts were not changed. Local demonstration only.\n";

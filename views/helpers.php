<?php
function e($v): string {return htmlspecialchars((string)($v ?? ''),ENT_QUOTES,'UTF-8');}
function canCounter(?string $role): bool {return in_array($role,['Staff On-Duty','System Administrator'],true);}
function canAdmin(?string $role): bool {return $role==='System Administrator';}
function canPersonal(?string $role): bool {return in_array($role,['Club Member','Staff Personal'],true);}
function positiveId($v): int {if(!is_string($v) || !preg_match('/^[1-9][0-9]*$/D',$v) || strlen($v)>10 || (float)$v>2147483647)throw new DomainException('Enter a valid positive whole-number ID.');return (int)$v;}
function tokenField(): void {echo '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';}
function queryRows(PDO $db,string $sql,array $args=[]):array {$s=$db->prepare($sql);$s->execute($args);return $s->fetchAll();}

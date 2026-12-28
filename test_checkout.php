<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
//if(!str_ends_with(getenv('DB_NAME')?:'', '_test'))die('Use only a disposable _test database.');


require_once __DIR__.'/config/config/db.php';
require __DIR__ . '/controllers/CheckoutController.php';

$checkout = new CheckoutController($pdo);

// Reset so the run is repeatable
$pdo->exec("DELETE FROM fees");
$pdo->exec("DELETE FROM rental_approvals");
$pdo->exec("DELETE FROM rentals");
$pdo->exec("DELETE FROM video_copies");
$pdo->exec("DELETE FROM videos");
$pdo->exec("DELETE FROM users WHERE username = 'minor1'");

// A member under 13, to exercise the age rule
$stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, member_type, date_of_birth)
                       VALUES ('minor1', :hash, 'Club Member', 'Standard', '2018-06-01')");
$stmt->execute([':hash' => password_hash('pw', PASSWORD_DEFAULT)]);
$minorId = (int) $pdo->lastInsertId();

// Insert videos and capture their real IDs
$pdo->exec("INSERT INTO videos (title, certificate, min_age, price_band, daily_rate)
            VALUES ('Test Family Film', 'G', 0, 'Standard', 3.00)");
$familyId = (int) $pdo->lastInsertId();

$pdo->exec("INSERT INTO videos (title, certificate, min_age, price_band, daily_rate)
            VALUES ('Test Horror Film', 'PG13', 13, 'New Release', 4.50)");
$horrorId = (int) $pdo->lastInsertId();

// Two copies of each, capturing IDs
$pdo->exec("INSERT INTO video_copies (video_id, is_available, `condition`)
            VALUES ({$familyId}, 1, 'EXCELLENT')");
$familyCopy1 = (int) $pdo->lastInsertId();

$pdo->exec("INSERT INTO video_copies (video_id, is_available, `condition`)
            VALUES ({$familyId}, 1, 'EXCELLENT')");
$familyCopy2 = (int) $pdo->lastInsertId();

$pdo->exec("INSERT INTO video_copies (video_id, is_available, `condition`)
            VALUES ({$horrorId}, 1, 'EXCELLENT')");
$horrorCopy1 = (int) $pdo->lastInsertId();

$pdo->exec("INSERT INTO video_copies (video_id, is_available, `condition`)
            VALUES ({$horrorId}, 1, 'EXCELLENT')");
$horrorCopy2 = (int) $pdo->lastInsertId();

function show(string $label, array $r, bool $expectSuccess): void
{
    $ok = ($r['success'] === $expectSuccess) ? 'PASS' : 'FAIL';
    echo str_pad($label, 34) . str_pad($ok, 9) . "— {$r['message']}\n";
}

show('member1 checks out copy 1',      $checkout->checkout(1, $familyCopy1, 3), true);
show('same copy again (unavailable)',  $checkout->checkout(1, $familyCopy1, 3), false);
show('anti-self-processing',           $checkout->checkout(2, $familyCopy2, 3), false);
show('age block (minor1, PG13)',       $checkout->checkout($minorId, $horrorCopy1, 3), false);
show('admin1 has no privileges',       $checkout->checkout(4, $horrorCopy2, 3), false);
show('member1 checks out PG13',        $checkout->checkout(1, $horrorCopy2, 3), true);

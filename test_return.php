<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
//if(!str_ends_with(getenv('DB_NAME')?:'', '_test'))die('Use only a disposable _test database.');


require_once __DIR__.'/config/config/db.php';
require __DIR__ . '/controllers/CheckoutController.php';
require __DIR__ . '/controllers/ReturnController.php';

$checkout = new CheckoutController($pdo);
$returns  = new ReturnController($pdo);

// Reset
$pdo->exec("DELETE FROM fees");
$pdo->exec("DELETE FROM rental_approvals");
$pdo->exec("DELETE FROM rentals");
$pdo->exec("DELETE FROM video_copies");
$pdo->exec("DELETE FROM videos");

$pdo->exec("INSERT INTO videos (title, certificate, min_age, price_band, daily_rate)
            VALUES ('Test Family Film', 'G', 0, 'Standard', 3.00)");
$videoId = (int) $pdo->lastInsertId();

$pdo->exec("INSERT INTO video_copies (video_id, is_available, `condition`)
            VALUES ({$videoId}, 1, 'EXCELLENT')");
$copyId = (int) $pdo->lastInsertId();

function show(string $label, array $r, bool $expectSuccess): void
{
    $ok = ($r['success'] === $expectSuccess) ? 'PASS' : 'FAIL';
    echo str_pad($label, 30) . str_pad($ok, 9) . "— {$r['message']}\n";
}

// Case 1: on-time, good condition
$r = $checkout->checkout(1, $copyId, 3);
$rentalId = $r['rentalId'];
show('on-time good return', $returns->processReturn($rentalId, 'GOOD'), true);

// Case 2: damaged
$pdo->exec("UPDATE video_copies SET `condition` = 'EXCELLENT', is_available = 1 WHERE copy_id = {$copyId}");
$r = $checkout->checkout(1, $copyId, 3);
$rentalId = $r['rentalId'];
show('damaged return', $returns->processReturn($rentalId, 'DAMAGED'), true);

// Case 3: late — backdate the due date to force it
$pdo->exec("UPDATE video_copies SET `condition` = 'EXCELLENT', is_available = 1 WHERE copy_id = {$copyId}");
$r = $checkout->checkout(1, $copyId, 3);
$rentalId = $r['rentalId'];
$pdo->exec("UPDATE rentals SET due_date = DATE_SUB(CURDATE(), INTERVAL 4 DAY)
            WHERE rental_id = {$rentalId}");
show('late return (4 days)', $returns->processReturn($rentalId, 'GOOD'), true);

// Case 4: double return should be blocked
show('double return blocked', $returns->processReturn($rentalId, 'GOOD'), false);

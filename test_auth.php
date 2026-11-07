<?php

require __DIR__ . '/controllers/AuthController.php';

$auth = new AuthController($pdo);

$result = $auth->login('member1', 'pw');
echo "Correct password: " . ($result['success'] ? "PASS" : "FAIL") . " — {$result['message']}\n";

$result = $auth->login('member1', 'wrong');
echo "Wrong password:   " . (!$result['success'] ? "PASS" : "FAIL") . " — {$result['message']}\n";

$result = $auth->login('nobody', 'pw');
echo "Unknown user:     " . (!$result['success'] ? "PASS" : "FAIL") . " — {$result['message']}\n";

?>

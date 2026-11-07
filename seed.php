<?php

require __DIR__ . '/config/config/db.php';

$accounts = [
    ['member1', 'Club Member',          'Standard', '1995-04-12'],
    ['staff1',  'Staff Personal',       'Standard', '1988-09-03'],
    ['admin1',  'System Administrator', 'Standard', '1980-01-20'],
];

$sql = "INSERT INTO users (username, password_hash, role, member_type, date_of_birth)
        VALUES (:username, :password_hash, :role, :member_type, :date_of_birth)";

$stmt = $pdo->prepare($sql);

foreach ($accounts as [$username, $role, $memberType, $dob]) {
    $stmt->execute([
        ':username'      => $username,
        ':password_hash' => password_hash('pw', PASSWORD_DEFAULT),
        ':role'          => $role,
        ':member_type'   => $memberType,
        ':date_of_birth' => $dob,
    ]);
    echo "Seeded {$username} ({$role})\n";
}

echo "Done.\n";

?>

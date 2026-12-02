<?php
// Password reset / Seeder script for XAMPP (Ankit & Raaj Team Project)
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDBConnection();

    // Hash passwords securely
    $userPass = password_hash('User@123', PASSWORD_BCRYPT);
    $adminPass = password_hash('Admin@123', PASSWORD_BCRYPT);

    // Update Passenger account
    $stmt = $pdo->prepare("UPDATE `users` SET `password` = :pass WHERE `email` = 'user@railease.test'");
    $stmt->execute(['pass' => $userPass]);

    // Update or Insert Admin accounts (Ankit & Raaj)
    $stmtA = $pdo->prepare("UPDATE `employees` SET `fullname` = 'Ankit (Chief Controller)', `password` = :pass WHERE `email` = 'admin@railease.test'");
    $stmtA->execute(['pass' => $adminPass]);

    $stmtCheckRaaj = $pdo->prepare("SELECT id FROM `employees` WHERE `email` = 'raaj@railease.test' LIMIT 1");
    $stmtCheckRaaj->execute();
    if ($stmtCheckRaaj->fetch()) {
        $pdo->prepare("UPDATE `employees` SET `password` = :pass WHERE `email` = 'raaj@railease.test'")->execute(['pass' => $adminPass]);
    } else {
        $pdo->prepare("INSERT INTO `employees` (`emp_code`, `fullname`, `email`, `role`, `password`) VALUES ('EMP002', 'Raaj (System Controller)', 'raaj@railease.test', 'admin', :pass)")->execute(['pass' => $adminPass]);
    }

    echo "===================================================\n";
    echo " RailEase Credentials Seeded (Ankit & Raaj)!\n";
    echo "===================================================\n";
    echo " Passenger:    user@railease.test  / User@123\n";
    echo " Admin Ankit:  admin@railease.test / Admin@123\n";
    echo " Admin Raaj:   raaj@railease.test  / Admin@123\n";
    echo "===================================================\n";
} catch (Exception $e) {
    echo "Error seeding passwords: " . $e->getMessage() . "\n";
}

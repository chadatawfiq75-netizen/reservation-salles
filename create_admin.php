<?php
// Usage (une seule fois) : php create_admin.php "Nom" admin@mail.com MotDePasse
require __DIR__ . '/config/db.php';
if ($argc < 4) { exit("Usage: php create_admin.php \"Nom\" email motdepasse\n"); }
$stmt = $pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?, 'admin')");
$stmt->execute([$argv[1], $argv[2], password_hash($argv[3], PASSWORD_DEFAULT)]);
echo "Administrateur créé.\n";

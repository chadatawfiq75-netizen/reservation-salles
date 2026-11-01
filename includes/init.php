<?php
session_start();
require __DIR__ . '/../config/db.php';
require __DIR__ . '/functions.php';
// Préfixe des liens selon qu'on est dans /admin ou à la racine
define('BASE', basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin' ? '../' : '');

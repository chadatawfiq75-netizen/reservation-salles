<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Réservation de salles') ?></title>
<link rel="stylesheet" href="<?= BASE ?>assets/style.css">
</head>
<body>
<nav class="nav">
  <a class="brand" href="<?= BASE ?>index.php">📅 Réservation</a>
  <div class="links">
  <?php if (is_logged()): ?>
    <a href="<?= BASE ?>index.php">Salles</a>
    <a href="<?= BASE ?>calendar.php">Calendrier</a>
    <a href="<?= BASE ?>my_reservations.php">Mes réservations</a>
    <?php if (is_admin()): ?>
      <a href="<?= BASE ?>admin/dashboard.php">Dashboard</a>
      <a href="<?= BASE ?>admin/users.php">Utilisateurs</a>
      <a href="<?= BASE ?>admin/reservations.php">Réservations</a>
      <a href="<?= BASE ?>admin/rooms.php">Gérer salles</a>
      <a href="<?= BASE ?>admin/maintenance.php">Maintenance</a>
    <?php endif; ?>
    <a href="<?= BASE ?>profile.php">Profil (<?= e($_SESSION['user']['name']) ?>)</a>
    <a href="<?= BASE ?>logout.php">Déconnexion</a>
  <?php else: ?>
    <a href="<?= BASE ?>login.php">Connexion</a>
    <a href="<?= BASE ?>register.php">Inscription</a>
  <?php endif; ?>
  </div>
</nav>
<main class="container">
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?>
  <div class="alert <?= e($t) ?>"><?= e($m) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>
<?php if (!empty($errors)): ?>
  <div class="alert error"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div>
<?php endif; ?>

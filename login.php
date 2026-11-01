<?php
require __DIR__ . '/includes/init.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare('SELECT * FROM users WHERE email=?');
    $s->execute([trim($_POST['email'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
        header('Location: ' . ($u['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php')); exit;
    }
    $errors[] = 'Identifiants incorrects.';
}
$title = 'Connexion';
include __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:460px;margin:auto">
  <h2>Connexion</h2>
  <form method="post">
    <?= csrf_field() ?>
    <label>E-mail</label><input type="email" name="email" required>
    <label>Mot de passe</label><input type="password" name="password" required>
    <p><button class="btn">Se connecter</button></p>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

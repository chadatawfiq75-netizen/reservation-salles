<?php
require __DIR__ . '/includes/init.php';
require_login();
$errors = [];
$uid = $_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($name === '') $errors[] = 'Nom requis.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail invalide.';
    if ($pass !== '' && strlen($pass) < 6) $errors[] = 'Mot de passe : 6 caractères minimum.';
    $s = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>?');
    $s->execute([$email, $uid]);
    if ($s->fetch()) $errors[] = 'Cet e-mail est déjà utilisé.';
    if (!$errors) {
        $pdo->prepare('UPDATE users SET name=?, email=? WHERE id=?')->execute([$name, $email, $uid]);
        if ($pass !== '') {
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
        }
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        flash('success', 'Profil mis à jour.');
        header('Location: profile.php'); exit;
    }
}
$u = $pdo->prepare('SELECT * FROM users WHERE id=?');
$u->execute([$uid]);
$u = $u->fetch();
$title = 'Mon profil';
include __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:460px;margin:auto">
  <h2>Mon profil</h2>
  <form method="post">
    <?= csrf_field() ?>
    <label>Nom</label><input name="name" value="<?= e($u['name']) ?>" required>
    <label>E-mail</label><input type="email" name="email" value="<?= e($u['email']) ?>" required>
    <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label><input type="password" name="password">
    <p><button class="btn">Enregistrer</button></p>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

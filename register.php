<?php
require __DIR__ . '/includes/init.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($name === '') $errors[] = 'Nom requis.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail invalide.';
    if (strlen($pass) < 6) $errors[] = 'Mot de passe : 6 caractères minimum.';
    if ($pass !== ($_POST['password2'] ?? '')) $errors[] = 'Les mots de passe ne correspondent pas.';
    if (!$errors) {
        $s = $pdo->prepare('SELECT id FROM users WHERE email=?');
        $s->execute([$email]);
        if ($s->fetch()) {
            $errors[] = 'Cet e-mail est déjà utilisé.';
        } else {
            $pdo->prepare('INSERT INTO users(name,email,password) VALUES(?,?,?)')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Compte créé. Vous pouvez vous connecter.');
            header('Location: login.php'); exit;
        }
    }
}
$title = 'Inscription';
include __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:460px;margin:auto">
  <h2>Inscription</h2>
  <form method="post">
    <?= csrf_field() ?>
    <label>Nom complet</label><input name="name" value="<?= e($_POST['name'] ?? '') ?>" required>
    <label>E-mail</label><input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
    <label>Mot de passe</label><input type="password" name="password" required>
    <label>Confirmer</label><input type="password" name="password2" required>
    <p><button class="btn">Créer mon compte</button></p>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

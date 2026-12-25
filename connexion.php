<?php require 'inc/app.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mail = strtolower(post('email')); $cle = hash('sha256', $mail . '|' . ((SUR_VERCEL ? ($_SERVER['HTTP_X_REAL_IP'] ?? null) : null) ?? $_SERVER['REMOTE_ADDR'] ?? ''));
    q('DELETE FROM tentatives WHERE moment < ?', [time() - 900]);
    if (q('SELECT COUNT(*) FROM tentatives WHERE cle = ?', [$cle])->fetchColumn() >= 5) $err = 'Trop d\'essais. Réessayez dans 15 minutes.';
    else {
        $u = q('SELECT * FROM users WHERE email = ?', [$mail])->fetch();
        if ($u && !$u['bloque'] && password_verify((string)($_POST['mdp'] ?? ''), $u['mot_de_passe'])) {
            q('DELETE FROM tentatives WHERE cle = ?', [$cle]); session_regenerate_id(true); $_SESSION['uid'] = $u['id'];
            go(['admin' => 'admin.php', 'proprietaire' => 'proprietaire.php'][$u['role']] ?? 'index.php');
        }
        q('INSERT INTO tentatives (cle, moment) VALUES (?,?)', [$cle, time()]); $err = 'E-mail ou mot de passe incorrect.';
    }
}
entete('Connexion'); ?>
<form method="post" class="form boite"><h1>Connexion</h1><?php if ($err) echo '<p class="erreur">' . e($err) . '</p>'; ?><?= champ() ?>
<label>E-mail<input type="email" name="email" required></label><label>Mot de passe<input type="password" name="mdp" required></label>
<button class="btn">Se connecter</button><a href="inscription.php">Créer un compte</a></form>
<?php pied();

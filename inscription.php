<?php require 'inc/app.php';
$err = ''; $role = (post('role') ?: get('role')) === 'proprietaire' ? 'proprietaire' : 'locataire';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = post('nom'); $mail = strtolower(post('email')); $wa = numero_wa(post('whatsapp')); $mdp = (string)($_POST['mdp'] ?? '');
    if ($nom === '' || mb_strlen($nom) > 80 || !filter_var($mail, FILTER_VALIDATE_EMAIL) || strlen($mail) > 150) $err = 'Nom ou e-mail invalide.';
    elseif (!$wa) $err = 'Numéro WhatsApp invalide.';
    elseif (strlen($mdp) < 8) $err = 'Le mot de passe doit avoir au moins 8 caractères.';
    elseif (empty($_POST['accord'])) $err = 'Veuillez accepter les règles de confidentialité.';
    elseif (q('SELECT 1 FROM users WHERE email = ?', [$mail])->fetch()) $err = 'Cet e-mail est déjà utilisé.';
    else {
        q('INSERT INTO users (role, nom, email, whatsapp, mot_de_passe, etablissement, niveau) VALUES (?,?,?,?,?,?,?)',
            [$role, $nom, $mail, $wa, password_hash($mdp, PASSWORD_DEFAULT), mb_substr(post('etablissement'), 0, 100), mb_substr(post('niveau'), 0, 40)]);
        session_regenerate_id(true); $_SESSION['uid'] = db()->lastInsertId(); flash('Bienvenue sur Kambam.');
        go($role === 'proprietaire' ? 'proprietaire.php' : 'index.php');
    }
}
entete('Inscription'); ?>
<form method="post" class="form boite"><h1>Créer un compte</h1><?php if ($err) echo '<p class="erreur">' . e($err) . '</p>'; ?><?= champ() ?>
<label>Je suis<select name="role" id="role"><option value="locataire">Étudiant / locataire</option><option value="proprietaire" <?= $role === 'proprietaire' ? 'selected' : '' ?>>Bailleur / propriétaire</option></select></label>
<label>Nom complet<input name="nom" required maxlength="80" value="<?= e(post('nom')) ?>"></label>
<label>E-mail<input type="email" name="email" required value="<?= e(post('email')) ?>"></label>
<label>Numéro WhatsApp<input name="whatsapp" required placeholder="6XXXXXXXX" inputmode="tel" value="<?= e(post('whatsapp')) ?>"></label>
<div data-locataire class="form"><label>Établissement (facultatif)<input name="etablissement" maxlength="100"></label><label>Niveau (facultatif)<input name="niveau" maxlength="40"></label></div>
<label>Mot de passe (8 caractères minimum)<input type="password" name="mdp" required minlength="8"></label>
<label class="case"><input type="checkbox" name="accord" required> J'accepte les <a href="confidentialite.php">règles de confidentialité</a></label>
<button class="btn">Créer mon compte</button></form>
<?php pied();

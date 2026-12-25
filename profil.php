<?php require 'inc/app.php';
$u = exiger(); $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = post('nom'); $wa = numero_wa(post('whatsapp')); $mdp = (string)($_POST['mdp'] ?? '');
    if ($nom === '' || mb_strlen($nom) > 80 || (!$wa && $u['role'] !== 'admin')) $err = 'Nom ou numéro invalide.';
    elseif ($mdp !== '' && (strlen($mdp) < 8 || !password_verify((string)($_POST['ancien'] ?? ''), $u['mot_de_passe']))) $err = 'Ancien mot de passe incorrect ou nouveau trop court.';
    else {
        q('UPDATE users SET nom = ?, whatsapp = ?, etablissement = ?, niveau = ? WHERE id = ?', [$nom, $wa ?: '', mb_substr(post('etablissement'), 0, 100), mb_substr(post('niveau'), 0, 40), $u['id']]);
        if ($mdp !== '') q('UPDATE users SET mot_de_passe = ? WHERE id = ?', [password_hash($mdp, PASSWORD_DEFAULT), $u['id']]);
        flash('Profil mis à jour.'); go('profil.php');
    }
}
entete('Mon profil'); ?>
<form method="post" class="form boite"><h1>Mon profil</h1><?php if ($err) echo '<p class="erreur">' . e($err) . '</p>'; ?><?= champ() ?><p><?= e($u['email']) ?></p>
<label>Nom<input name="nom" required value="<?= e($u['nom']) ?>"></label><label>WhatsApp<input name="whatsapp" value="<?= e($u['whatsapp']) ?>"></label>
<?php if ($u['role'] === 'locataire'): ?><label>Établissement<input name="etablissement" value="<?= e($u['etablissement']) ?>"></label><label>Niveau<input name="niveau" value="<?= e($u['niveau']) ?>"></label><?php endif ?>
<label>Ancien mot de passe<input type="password" name="ancien"></label><label>Nouveau mot de passe (laisser vide pour le garder)<input type="password" name="mdp" minlength="8"></label>
<button class="btn">Enregistrer</button></form>
<?php pied();

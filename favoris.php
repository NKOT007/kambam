<?php require 'inc/app.php';
$u = exiger('locataire');
$liste = q("SELECT a.* FROM favoris f JOIN annonces a ON a.id = f.annonce_id JOIN users u ON u.id = a.user_id WHERE f.user_id = ? AND a.etat = 'validee' AND u.bloque = 0 ORDER BY a.id DESC", [$u['id']])->fetchAll();
entete('Mes favoris'); ?>
<h1>Mes favoris</h1><?php if (!$liste): ?><p class="bloc">Aucun favori pour le moment. <a href="index.php#resultats">Voir les logements</a></p><?php endif ?>
<div class="grille"><?php foreach ($liste as $a) echo carte($a); ?></div>
<?php pied();

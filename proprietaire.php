<?php require 'inc/app.php';
$u = exiger('proprietaire');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = q('SELECT id FROM annonces WHERE id = ? AND user_id = ?', [(int)post('id'), $u['id']])->fetch();
    if ($a) {
        if (post('action') === 'supprimer') { supprimer_annonce((int)$a['id']); flash('Annonce supprimée.'); }
        elseif (isset(STATUTS[post('action')])) q('UPDATE annonces SET statut = ? WHERE id = ?', [post('action'), $a['id']]);
    }
    go('proprietaire.php');
}
$liste = q('SELECT * FROM annonces WHERE user_id = ? ORDER BY id DESC', [$u['id']])->fetchAll();
$etats = ['attente' => 'En attente de validation', 'validee' => 'En ligne', 'refusee' => 'Refusée'];
entete('Mon espace'); ?>
<h1>Bonjour <?= e($u['nom']) ?></h1><div class="stats"><div><b><?= count($liste) ?></b>annonces</div><div><b><?= count(array_filter($liste, fn($a) => $a['statut'] === 'disponible')) ?></b>disponibles</div><div><b><?= array_sum(array_column($liste, 'vues')) ?></b>vues</div></div>
<p><a class="btn" href="publier.php">Publier un logement</a></p>
<?php if (!$liste): ?><p class="bloc">Vous n'avez pas encore d'annonce.</p><?php endif ?>
<div class="grille"><?php foreach ($liste as $a): ?><div><?= carte($a) ?><p><span class="badge <?= e($a['etat']) ?>"><?= e($etats[$a['etat']]) ?></span> · <?= (int)$a['vues'] ?> vue(s)</p>
<form method="post" class="actions"><?= champ() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><a class="petit" href="publier.php?id=<?= (int)$a['id'] ?>">Modifier</a>
<?php if ($a['statut'] !== 'disponible'): ?><button name="action" value="disponible">Disponible</button><?php else: ?><button name="action" value="occupee">Marquer occupé</button><?php endif ?>
<button name="action" value="supprimer" data-confirmer="Supprimer cette annonce ?">Supprimer</button></form></div><?php endforeach ?></div>
<?php pied();

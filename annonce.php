<?php require 'inc/app.php';
$id = (int)get('id'); $u = user();
$a = q('SELECT a.*, u.nom, u.whatsapp, u.bloque FROM annonces a JOIN users u ON u.id = a.user_id WHERE a.id = ?', [$id])->fetch();
$privee = $u && $a && ($u['role'] === 'admin' || $u['id'] == $a['user_id']);
if (!$a || (($a['etat'] !== 'validee' || $a['bloque']) && !$privee)) { http_response_code(404); entete('Introuvable'); echo '<p class="bloc">Cette annonce n\'est pas disponible.</p>'; pied(); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = exiger('locataire');
    if (post('action') === 'favori') {
        if (!q('DELETE FROM favoris WHERE user_id = ? AND annonce_id = ?', [$u['id'], $id])->rowCount()) q('INSERT INTO favoris (user_id, annonce_id) VALUES (?,?)', [$u['id'], $id]);
    }
    if (post('action') === 'signaler' && post('motif') !== '' && !q('SELECT 1 FROM signalements WHERE user_id = ? AND annonce_id = ?', [$u['id'], $id])->fetch()) {
        q('INSERT INTO signalements (annonce_id, user_id, motif) VALUES (?,?,?)', [$id, $u['id'], mb_substr(post('motif'), 0, 300)]);
        flash('Merci, votre signalement a été transmis.');
    }
    go("annonce.php?id=$id");
}
if (!$privee && empty($_SESSION['vu'][$id])) { q('UPDATE annonces SET vues = vues + 1 WHERE id = ?', [$id]); $_SESSION['vu'][$id] = 1; }
$medias = q('SELECT * FROM medias WHERE annonce_id = ? ORDER BY video, id', [$id])->fetchAll();
$fav = $u && q('SELECT 1 FROM favoris WHERE user_id = ? AND annonce_id = ?', [$u['id'], $id])->fetch();
$msg = 'Bonjour, je vous contacte depuis Kambam pour « ' . $a['titre'] . ' » à ' . $a['quartier'] . ' (' . fcfa($a['prix']) . ' / mois). Est-il disponible ?';
entete($a['titre']); ?>
<article class="fiche"><div class="galerie"><?php foreach ($medias as $m): if ($m['video']): ?><video src="<?= e(url_media($m['fichier'])) ?>" controls preload="metadata" playsinline></video>
<?php else: ?><img src="<?= e(url_media($m['fichier'])) ?>" alt="<?= e($a['titre']) ?>" loading="lazy"><?php endif; endforeach; if (!$medias): ?><div class="vide"><img src="logo.svg" alt="" width="90"></div><?php endif ?></div>
<div><span class="badge <?= e($a['statut']) ?>"><?= e(STATUTS[$a['statut']]) ?></span><h1><?= e($a['titre']) ?></h1>
<p><?= e($a['type']) ?> · Quartier <b><?= e($a['quartier']) ?></b></p><p class="prix"><?= fcfa($a['prix']) ?> / mois</p>
<p><?= nl2br(e($a['description'])) ?></p><p class="tags"><?php foreach (array_filter(explode(',', $a['commodites'])) as $c) echo '<span>' . e($c) . '</span>'; ?></p>
<p>Publié par <b><?= e($a['nom']) ?></b></p>
<?php if (!$u): ?><a class="btn" href="connexion.php">Connectez-vous pour contacter le bailleur</a>
<?php elseif ($a['whatsapp']): ?><a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/<?= e($a['whatsapp']) ?>?text=<?= rawurlencode($msg) ?>">Contacter sur WhatsApp</a><?php endif ?>
<?php if ($u && $u['role'] === 'locataire'): ?><form method="post" class="actions"><?= champ() ?><button class="btn clair" name="action" value="favori"><?= $fav ? '♥ Retirer des favoris' : '♡ Ajouter aux favoris' ?></button></form>
<details><summary>Signaler cette annonce</summary><form method="post" class="form"><?= champ() ?><textarea name="motif" maxlength="300" required placeholder="Expliquez le problème"></textarea><button name="action" value="signaler">Envoyer</button></form></details><?php endif ?>
</div></article>
<?php pied();

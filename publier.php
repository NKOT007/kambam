<?php require 'inc/app.php';
$u = exiger('proprietaire'); $err = ''; $id = (int)get('id');
$a = $id ? q('SELECT * FROM annonces WHERE id = ? AND user_id = ?', [$id, $u['id']])->fetch() : null;
if ($id && !$a) { http_response_code(404); exit('Annonce introuvable.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = [post('titre'), post('type'), (int)post('prix'), post('quartier'), post('description'),
          implode(',', array_intersect(COMMODITES, (array)($_POST['commodites'] ?? []))), post('statut')];
    if ($v[0] === '' || mb_strlen($v[0]) > 100 || !in_array($v[1], TYPES, true) || $v[2] < 1000 || $v[2] > 2000000 || $v[3] === '' || mb_strlen($v[3]) > 60
        || $v[4] === '' || mb_strlen($v[4]) > 3000 || !isset(STATUTS[$v[6]])) $err = 'Vérifiez les champs (prix mensuel en FCFA, au moins 1 000).';
    else {
        if ($a) {
            // un changement de texte ou de photo repasse par la validation ; prix et statut non
            $texte = $v[0] !== $a['titre'] || $v[4] !== $a['description'] || $v[3] !== $a['quartier'] || !empty(array_filter((array)($_FILES['medias']['name'] ?? [])));
            q('UPDATE annonces SET titre=?, type=?, prix=?, quartier=?, description=?, commodites=?, statut=?, etat=? WHERE id=?', array_merge($v, [$texte ? 'attente' : $a['etat'], $id]));
        } else {
            q('INSERT INTO annonces (titre, type, prix, quartier, description, commodites, statut, user_id) VALUES (?,?,?,?,?,?,?,?)', array_merge($v, [$u['id']]));
            $id = (int)db()->lastInsertId();
        }
        foreach ((array)($_POST['retirer'] ?? []) as $mid) {
            $m = q('SELECT * FROM medias WHERE id = ? AND annonce_id = ?', [(int)$mid, $id])->fetch();
            if ($m) { supprimer_fichier($m['fichier']); q('DELETE FROM medias WHERE id = ?', [$m['id']]); }
        }
        $refus = 0; $nb = (int)q('SELECT COUNT(*) FROM medias WHERE annonce_id = ?', [$id])->fetchColumn();
        foreach ((array)($_FILES['medias']['tmp_name'] ?? []) as $i => $tmp) {
            $code = $_FILES['medias']['error'][$i];
            if ($code === UPLOAD_ERR_NO_FILE) continue;
            $r = ($code === UPLOAD_ERR_OK && $nb < 8) ? enregistrer_media($tmp, $_FILES['medias']['size'][$i]) : null;
            if ($r) { q('INSERT INTO medias (annonce_id, fichier, video) VALUES (?,?,?)', [$id, $r[0], $r[1]]); $nb++; } else $refus++;
        }
        flash('Annonce enregistrée. Elle est visible après validation.' . ($refus ? " $refus fichier(s) refusé(s) : format, taille ou limite de 8." : ''));
        go('proprietaire.php');
    }
}
$val = fn($k) => e($_POST[$k] ?? $a[$k] ?? '');
$coches = $_SERVER['REQUEST_METHOD'] === 'POST' ? (array)($_POST['commodites'] ?? []) : explode(',', $a['commodites'] ?? '');
entete($a ? 'Modifier' : 'Publier'); ?>
<form method="post" enctype="multipart/form-data" class="form boite large"><h1><?= $a ? 'Modifier l\'annonce' : 'Publier un logement' ?></h1><?php if ($err) echo '<p class="erreur">' . e($err) . '</p>'; ?><?= champ() ?>
<label>Titre<input name="titre" required maxlength="100" value="<?= $val('titre') ?>" placeholder="Studio moderne près du campus"></label>
<label>Type<select name="type"><?= options(TYPES, post('type') ?: ($a['type'] ?? '')) ?></select></label>
<label>Statut<select name="statut"><?= options(STATUTS, post('statut') ?: ($a['statut'] ?? 'disponible'), true) ?></select></label>
<label>Prix mensuel (FCFA)<input type="number" name="prix" min="1000" required value="<?= $val('prix') ?>"></label>
<label>Quartier<input name="quartier" list="quartiers" required maxlength="60" value="<?= $val('quartier') ?>"></label><?= quartiers() ?>
<label>Description (accès, distance du campus, conditions)<textarea name="description" rows="5" required maxlength="3000"><?= $val('description') ?></textarea></label>
<fieldset><legend>Commodités</legend><?php foreach (COMMODITES as $c): ?><label class="case"><input type="checkbox" name="commodites[]" value="<?= e($c) ?>" <?= in_array($c, $coches, true) ? 'checked' : '' ?>> <?= e($c) ?></label><?php endforeach ?></fieldset>
<?php if ($a): ?><div class="miniatures"><?php foreach (q('SELECT * FROM medias WHERE annonce_id = ?', [$id]) as $m): ?><label><?= $m['video'] ? '<video src="' . e(url_media($m['fichier'])) . '"></video>' : '<img src="' . e(url_media($m['fichier'])) . '" alt="">' ?><span class="case"><input type="checkbox" name="retirer[]" value="<?= (int)$m['id'] ?>"> Retirer</span></label><?php endforeach ?></div><?php endif ?>
<label><?= STOCKAGE_BASE ? 'Photos (8 maximum)' : 'Photos et vidéos (8 maximum ; photo 5 Mo, vidéo MP4 20 Mo)' ?><input type="file" name="medias[]" data-reduire multiple accept="image/jpeg,image/png,image/webp<?= STOCKAGE_BASE ? '' : ',video/mp4,video/webm' ?>"></label>
<button class="btn">Enregistrer</button></form>
<?php pied();

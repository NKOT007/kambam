<?php require 'inc/app.php';
$type = get('type'); $max = (int)get('max'); $quartier = get('quartier'); $statut = get('statut'); $page = max(1, (int)get('page'));
$w = "WHERE a.etat = 'validee' AND u.bloque = 0"; $p = [];
if (in_array($type, TYPES, true)) { $w .= ' AND a.type = ?'; $p[] = $type; }
if ($max > 0) { $w .= ' AND a.prix <= ?'; $p[] = $max; }
if ($quartier !== '') { $w .= ' AND a.quartier ' . (DB_DRIVER === 'pgsql' ? 'ILIKE' : 'LIKE') . ' ?'; $p[] = "%$quartier%"; }
if (isset(STATUTS[$statut])) { $w .= ' AND a.statut = ?'; $p[] = $statut; }
$from = "FROM annonces a JOIN users u ON u.id = a.user_id $w";
$total = (int)q("SELECT COUNT(*) $from", $p)->fetchColumn();
$liste = q("SELECT a.* $from ORDER BY a.id DESC LIMIT 12 OFFSET " . (($page - 1) * 12), $p)->fetchAll();
$recherche = $type || $max || $quartier || $statut;
entete('Accueil'); ?>
<section class="hero"><h1>Trouvez votre logement à <span>Ambam</span></h1><p>Chambres, studios et appartements publiés par les bailleurs. Deux critères suffisent.</p>
<form class="recherche" action="index.php#resultats">
<select name="type" aria-label="Type"><option value="">Type de logement</option><?= options(TYPES, $type) ?></select>
<input type="number" name="max" min="0" step="1000" placeholder="Budget max / mois" value="<?= $max ?: '' ?>" aria-label="Budget maximum">
<input name="quartier" list="quartiers" placeholder="Quartier" value="<?= e($quartier) ?>" aria-label="Quartier"><?= quartiers() ?>
<select name="statut" aria-label="Disponibilité"><option value="">Tous les statuts</option><?= options(STATUTS, $statut, true) ?></select>
<button class="btn">Rechercher</button></form></section>
<h2 id="resultats"><?= $recherche ? $total . ' proposition(s)' : 'Dernières publications' ?></h2>
<?php if (!$liste): ?><p class="bloc"><?= $recherche ? 'Aucun logement ne correspond. <a href="index.php#resultats">Voir toutes les publications</a>' : 'Aucune publication pour le moment.' ?></p><?php endif ?>
<div class="grille"><?php foreach ($liste as $a) echo carte($a); ?></div>
<?php if ($total > 12): ?><p class="pages"><?php for ($i = 1; $i <= ceil($total / 12); $i++): ?><a class="<?= $i === $page ? 'actif' : '' ?>" href="?<?= e(http_build_query(['type' => $type, 'max' => $max ?: '', 'quartier' => $quartier, 'statut' => $statut, 'page' => $i])) ?>#resultats"><?= $i ?></a><?php endfor ?></p><?php endif ?>
<h2 class="reveal">Comment ça marche ?</h2><div class="grille">
<div class="bloc reveal"><h3>Étudiants</h3><p>Créez votre compte, cherchez selon votre budget, puis écrivez au bailleur sur WhatsApp.</p><a href="inscription.php?role=locataire">Je cherche un logement →</a></div>
<div class="bloc reveal"><h3>Bailleurs</h3><p>Publiez vos chambres et chantiers avec photos et vidéos depuis votre espace.</p><a href="inscription.php?role=proprietaire">Je publie un logement →</a></div>
<div class="bloc reveal"><h3>Prudence</h3><p>Visitez toujours le logement avant de payer. Signalez toute annonce suspecte.</p><a href="confidentialite.php">Lire les conseils →</a></div></div>
<?php pied();

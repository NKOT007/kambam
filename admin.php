<?php require 'inc/app.php';
$admin = exiger('admin'); $onglet = in_array(get('o'), ['annonces', 'comptes', 'signalements'], true) ? get('o') : 'tableau';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id'); $a = post('action');
    if ($a === 'valider') q("UPDATE annonces SET etat = 'validee' WHERE id = ?", [$id]);
    if ($a === 'refuser') q("UPDATE annonces SET etat = 'refusee' WHERE id = ?", [$id]);
    if ($a === 'supprimer_annonce') supprimer_annonce($id);
    if ($a === 'bloquer') q("UPDATE users SET bloque = 1 - bloque WHERE id = ? AND role <> 'admin'", [$id]);
    if ($a === 'supprimer_compte' && q("SELECT 1 FROM users WHERE id = ? AND role <> 'admin'", [$id])->fetch()) {
        foreach (q('SELECT id FROM annonces WHERE user_id = ?', [$id])->fetchAll() as $x) supprimer_annonce((int)$x['id']);
        q('DELETE FROM favoris WHERE user_id = ?', [$id]); q('DELETE FROM signalements WHERE user_id = ?', [$id]); q('DELETE FROM users WHERE id = ?', [$id]);
    }
    if ($a === 'classer') q('DELETE FROM signalements WHERE id = ?', [$id]);
    flash('Action effectuée.'); go('admin.php?o=' . $onglet);
}
$n = fn($sql) => (int)q($sql)->fetchColumn();
function bouton(string $action, int $id, string $texte, string $confirmer = ''): string {
    return '<form method="post">' . champ() . '<input type="hidden" name="id" value="' . $id . '"><button name="action" value="' . $action . '"' . ($confirmer ? ' data-confirmer="' . e($confirmer) . '"' : '') . '>' . $texte . '</button></form>';
}
entete('Administration'); ?>
<h1>Administration</h1><p class="onglets"><?php foreach (['tableau' => 'Tableau de bord', 'annonces' => 'Annonces', 'comptes' => 'Comptes', 'signalements' => 'Signalements'] as $k => $v): ?><a class="<?= $k === $onglet ? 'actif' : '' ?>" href="?o=<?= $k ?>"><?= $v ?></a><?php endforeach ?></p>
<?php if ($onglet === 'tableau'): ?><div class="stats">
<div><b><?= $n("SELECT COUNT(*) FROM users WHERE role='locataire'") ?></b>locataires</div><div><b><?= $n("SELECT COUNT(*) FROM users WHERE role='proprietaire'") ?></b>bailleurs</div>
<div><b><?= $n("SELECT COUNT(*) FROM annonces WHERE etat='validee'") ?></b>en ligne</div><div><b><?= $n("SELECT COUNT(*) FROM annonces WHERE etat='attente'") ?></b>à valider</div>
<div><b><?= $n("SELECT COUNT(*) FROM annonces WHERE statut='construction'") ?></b>chantiers</div><div><b><?= $n('SELECT COUNT(*) FROM signalements') ?></b>signalements</div></div>
<?php elseif ($onglet === 'annonces'): ?><div class="tableau"><table><tr><th>Annonce</th><th>Bailleur</th><th>État</th><th>Actions</th></tr>
<?php foreach (q("SELECT a.*, u.nom, u.whatsapp FROM annonces a JOIN users u ON u.id = a.user_id ORDER BY (a.etat = 'attente') DESC, a.id DESC LIMIT 200") as $a): ?><tr><td><a href="annonce.php?id=<?= (int)$a['id'] ?>"><?= e($a['titre']) ?></a><br><small><?= e($a['quartier']) ?> · <?= fcfa($a['prix']) ?></small></td>
<td><?= e($a['nom']) ?><br><small><?= e($a['whatsapp']) ?></small></td><td><span class="badge <?= e($a['etat']) ?>"><?= e($a['etat']) ?></span></td><td class="actions"><?= bouton('valider', $a['id'], 'Valider') . bouton('refuser', $a['id'], 'Refuser') . bouton('supprimer_annonce', $a['id'], 'Supprimer', 'Supprimer définitivement ?') ?></td></tr><?php endforeach ?></table></div>
<?php elseif ($onglet === 'comptes'): ?><div class="tableau"><table><tr><th>Nom</th><th>Rôle</th><th>Contact</th><th>Actions</th></tr>
<?php foreach (q("SELECT * FROM users WHERE role <> 'admin' ORDER BY id DESC LIMIT 300") as $c): ?><tr><td><?= e($c['nom']) ?><?= $c['bloque'] ? ' <span class="badge refusee">bloqué</span>' : '' ?><br><small><?= e(trim($c['etablissement'] . ' ' . $c['niveau'])) ?></small></td><td><?= e($c['role']) ?></td>
<td><?= e($c['email']) ?><br><small><?= e($c['whatsapp']) ?></small></td><td class="actions"><?= bouton('bloquer', $c['id'], $c['bloque'] ? 'Débloquer' : 'Bloquer') . bouton('supprimer_compte', $c['id'], 'Supprimer', 'Supprimer ce compte et ses annonces ?') ?></td></tr><?php endforeach ?></table></div>
<?php else: ?><div class="tableau"><table><tr><th>Annonce</th><th>Motif</th><th>Actions</th></tr>
<?php foreach (q('SELECT s.*, a.titre FROM signalements s JOIN annonces a ON a.id = s.annonce_id ORDER BY s.id DESC') as $s): ?><tr><td><a href="annonce.php?id=<?= (int)$s['annonce_id'] ?>"><?= e($s['titre']) ?></a></td><td><?= e($s['motif']) ?></td><td class="actions"><?= bouton('classer', $s['id'], 'Classer') ?></td></tr><?php endforeach ?></table></div>
<?php endif; pied();

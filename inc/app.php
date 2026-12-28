<?php
require __DIR__ . '/../config.php';
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: same-origin');

function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if (DB_DRIVER === 'sqlite') {
        $pdo = new PDO('sqlite:' . __DIR__ . '/base.sqlite', null, null, $opt);
        $id = 'INTEGER PRIMARY KEY AUTOINCREMENT';
    } elseif (DB_DRIVER === 'pgsql') {
        $pdo = new PDO('pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';sslmode=' . DB_SSL, DB_USER, DB_PASS, $opt);
        $id = 'SERIAL PRIMARY KEY';
    } else {
        if (getenv('TIDB_HOST')) { // TiDB Cloud exige une connexion chiffrée
            foreach (['/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt'] as $ca)
                if (is_file($ca)) { $opt[PDO::MYSQL_ATTR_SSL_CA] = $ca; break; }
        }
        $hote = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT;
        $dsn = $hote . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try { $pdo = new PDO($dsn, DB_USER, DB_PASS, $opt); }
        catch (PDOException $ex) { // en local : la base n'existe pas encore
            (new PDO($hote, DB_USER, DB_PASS, $opt))->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4');
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opt);
        }
        $id = 'INT AUTO_INCREMENT PRIMARY KEY';
    }
    // PostgreSQL : les tables ne sont créées qu'une fois
    $pret = DB_DRIVER === 'pgsql' && $pdo->query("SELECT to_regclass('public.fichiers')")->fetchColumn();
    if (!$pret) foreach ([
        "users (id $id, role VARCHAR(15) NOT NULL, nom VARCHAR(80) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE, whatsapp VARCHAR(20) NOT NULL,
          mot_de_passe VARCHAR(255) NOT NULL, etablissement VARCHAR(100), niveau VARCHAR(40), bloque INT NOT NULL DEFAULT 0, cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
        "annonces (id $id, user_id INT NOT NULL, titre VARCHAR(100) NOT NULL, type VARCHAR(30) NOT NULL, prix INT NOT NULL, quartier VARCHAR(60) NOT NULL,
          description TEXT NOT NULL, commodites VARCHAR(255) NOT NULL DEFAULT '', statut VARCHAR(20) NOT NULL, etat VARCHAR(15) NOT NULL DEFAULT 'attente',
          vues INT NOT NULL DEFAULT 0, cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
        "medias (id $id, annonce_id INT NOT NULL, fichier VARCHAR(60) NOT NULL, video INT NOT NULL DEFAULT 0)",
        "favoris (user_id INT NOT NULL, annonce_id INT NOT NULL, PRIMARY KEY (user_id, annonce_id))",
        "signalements (id $id, annonce_id INT NOT NULL, user_id INT NOT NULL, motif VARCHAR(300) NOT NULL, cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
        "tentatives (cle VARCHAR(64) NOT NULL, moment INT NOT NULL)",
        "sessions (id VARCHAR(128) NOT NULL PRIMARY KEY, donnees TEXT NOT NULL, maj INT NOT NULL)",
        "fichiers (nom VARCHAR(60) NOT NULL PRIMARY KEY, mime VARCHAR(30) NOT NULL, contenu MEDIUMTEXT NOT NULL)",
    ] as $t) {
        if (DB_DRIVER === 'pgsql') $t = str_replace('MEDIUMTEXT', 'TEXT', $t);
        $pdo->exec("CREATE TABLE IF NOT EXISTS $t");
        // Supabase : bloque l'accès aux tables par son API publique (l'application n'est pas concernée)
        if (DB_DRIVER === 'pgsql') $pdo->exec('ALTER TABLE ' . strtok($t, ' ') . ' ENABLE ROW LEVEL SECURITY');
    }
    if (ADMIN_EMAIL !== '' && strlen(ADMIN_PASS) >= 8 && !$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn()) {
        $mail = strtolower(ADMIN_EMAIL); $mdp = password_hash(ADMIN_PASS, PASSWORD_DEFAULT);
        // si cet e-mail a déjà un compte, il devient administrateur avec le mot de passe ADMIN_PASS
        $maj = $pdo->prepare("UPDATE users SET role = 'admin', mot_de_passe = ?, bloque = 0 WHERE email = ?");
        $maj->execute([$mdp, $mail]);
        if (!$maj->rowCount()) $pdo->prepare("INSERT INTO users (role, nom, email, whatsapp, mot_de_passe) VALUES ('admin', 'Administrateur', ?, '', ?)")
            ->execute([$mail, $mdp]);
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
class SessionsEnBase implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { return (string)q('SELECT donnees FROM sessions WHERE id = ? AND maj > ?', [$id, time() - 86400])->fetchColumn(); }
    public function write(string $id, string $data): bool { q(DB_DRIVER === 'mysql' ? 'REPLACE INTO sessions (id, donnees, maj) VALUES (?,?,?)'
        : 'INSERT INTO sessions (id, donnees, maj) VALUES (?,?,?) ON CONFLICT (id) DO UPDATE SET donnees = excluded.donnees, maj = excluded.maj', [$id, $data, time()]); return true; }
    public function destroy(string $id): bool { q('DELETE FROM sessions WHERE id = ?', [$id]); return true; }
    public function gc(int $max): int|false { return q('DELETE FROM sessions WHERE maj < ?', [time() - 86400])->rowCount(); }
}
if (!defined('SANS_SESSION')) {
    if (STOCKAGE_BASE) {
        try { db(); } catch (PDOException $ex) {
            error_log($ex->getMessage()); http_response_code(503);
            exit('<meta charset="utf-8"><p>Kambam est en cours d’installation : la base de données n’est pas encore reliée.</p>');
        }
        session_set_save_handler(new SessionsEnBase(), true);
    }
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => SUR_VERCEL || !empty($_SERVER['HTTPS']), 'use_strict_mode' => !STOCKAGE_BASE]);
}
function url_media(string $f): string { return STOCKAGE_BASE ? 'media.php?f=' . rawurlencode($f) : 'uploads/' . rawurlencode($f); }
function supprimer_fichier(string $f): void {
    if (STOCKAGE_BASE) q('DELETE FROM fichiers WHERE nom = ?', [$f]); else @unlink(__DIR__ . '/../uploads/' . basename($f));
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function get(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function go(string $u): never { header("Location: $u"); exit; }
function fcfa($p): string { return number_format((int)$p, 0, ',', ' ') . ' FCFA'; }
function flash(string $m): void { $_SESSION['flash'] = $m; }
function user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null : (q('SELECT * FROM users WHERE id = ? AND bloque = 0', [$_SESSION['uid']])->fetch() ?: null);
    }
    return $u;
}
function exiger(string ...$roles): array {
    $u = user() ?? go('connexion.php');
    if ($roles && !in_array($u['role'], $roles, true)) { http_response_code(403); exit('Accès réservé.'); }
    return $u;
}
function jeton(): string { return $_SESSION['jeton'] ??= bin2hex(random_bytes(32)); }
function champ(): string { return '<input type="hidden" name="jeton" value="' . jeton() . '">'; }
if (!defined('SANS_SESSION') && $_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(jeton(), post('jeton'))) {
    http_response_code(400); exit('Formulaire expiré ou fichiers trop lourds. Revenez en arrière et rechargez la page.');
}
function numero_wa(string $n): ?string {
    $n = preg_replace('/\D/', '', $n);
    if (preg_match('/^6\d{8}$/', $n)) $n = '237' . $n;
    return preg_match('/^\d{10,15}$/', $n) ? $n : null;
}
function supprimer_annonce(int $id): void {
    foreach (q('SELECT fichier FROM medias WHERE annonce_id = ?', [$id]) as $m) supprimer_fichier($m['fichier']);
    foreach (['medias', 'favoris', 'signalements'] as $t) q("DELETE FROM $t WHERE annonce_id = ?", [$id]);
    q('DELETE FROM annonces WHERE id = ?', [$id]);
}
/** Enregistre une photo (réduite à 1200 px, sans métadonnées GPS si GD est présent) ou une vidéo */
function enregistrer_media(string $tmp, int $taille): ?array {
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'video/mp4' => 'mp4', 'video/webm' => 'webm'];
    $mime = mime_content_type($tmp);
    if (!isset($types[$mime])) return null;
    $video = str_starts_with($mime, 'video/');
    if (STOCKAGE_BASE) { // photos seulement, réduites dans le navigateur avant l'envoi
        if ($video || $taille > 4 * 1048576 || !getimagesize($tmp)) return null;
        $nom = bin2hex(random_bytes(16)) . '.' . $types[$mime];
        q('INSERT INTO fichiers (nom, mime, contenu) VALUES (?,?,?)', [$nom, $mime, base64_encode(file_get_contents($tmp))]);
        return [$nom, 0];
    }
    if ($taille > ($video ? 20 : 5) * 1048576) return null;
    $nom = bin2hex(random_bytes(16));
    $dir = __DIR__ . '/../uploads/';
    if (!$video && function_exists('imagecreatefromstring')) {
        $info = getimagesize($tmp);
        if (!$info || $info[0] * $info[1] > 24000000) return null;
        $src = @imagecreatefromstring(file_get_contents($tmp));
        if (!$src) return null;
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = @exif_read_data($tmp)['Orientation'] ?? 1;
            if (isset([3 => 180, 6 => -90, 8 => 90][$o])) $src = imagerotate($src, [3 => 180, 6 => -90, 8 => 90][$o], 0);
        }
        $w = imagesx($src); $h = imagesy($src); $r = min(1, 1200 / max($w, $h));
        $dst = imagecreatetruecolor((int)($w * $r), (int)($h * $r));
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
        imagejpeg($dst, $dir . $nom . '.jpg', 78);
        return [$nom . '.jpg', 0];
    }
    $f = $nom . '.' . $types[$mime];
    return move_uploaded_file($tmp, $dir . $f) ? [$f, $video ? 1 : 0] : null;
}
function carte(array $a): string {
    $m = q('SELECT fichier FROM medias WHERE annonce_id = ? AND video = 0 ORDER BY id LIMIT 1', [$a['id']])->fetchColumn();
    $img = $m ? '<img src="' . e(url_media($m)) . '" alt="' . e($a['titre']) . '" loading="lazy">' : '<div class="vide"><img src="logo.svg" alt="" width="64"></div>';
    return '<a class="carte annonce reveal" href="annonce.php?id=' . (int)$a['id'] . '">' . $img . '<div class="corps"><span class="badge ' . e($a['statut']) . '">' . e(STATUTS[$a['statut']] ?? '')
        . '</span><h3>' . e($a['titre']) . '</h3><p>' . e($a['type']) . ' · ' . e($a['quartier']) . '</p><strong>' . fcfa($a['prix']) . ' / mois</strong></div></a>';
}
function options(array $liste, string $choisi, bool $cles = false): string {
    $h = '';
    foreach ($liste as $k => $v) { $val = $cles ? $k : $v; $h .= '<option value="' . e($val) . '"' . ($val === $choisi ? ' selected' : '') . '>' . e($v) . '</option>'; }
    return $h;
}
function quartiers(): string {
    $h = '<datalist id="quartiers">';
    foreach (q('SELECT DISTINCT quartier FROM annonces ORDER BY quartier') as $r) $h .= '<option value="' . e($r['quartier']) . '">';
    return $h . '</datalist>';
}
function entete(string $titre): void {
    $u = user(); ?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($titre) ?> · Kambam</title><meta name="description" content="Kambam : trouver une chambre ou un studio à Ambam.">
<link rel="icon" href="logo.svg" type="image/svg+xml">
<link rel="manifest" href="manifest.webmanifest"><link rel="apple-touch-icon" href="icon-192.png"><meta name="theme-color" content="#0f7a55">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=2"><script src="app.js?v=3" defer></script></head><body>
<header><nav><a class="logo" href="index.php"><img src="logo.svg" alt="" width="36" height="36"><b>Kam<span>bam</span></b></a>
<button id="installer" class="btn" type="button" hidden>Installer</button><button id="menu" aria-label="Menu" aria-expanded="false">☰</button><div id="liens"><a href="index.php#resultats">Logements</a>
<?php if (!$u): ?><a href="connexion.php">Connexion</a><a class="btn" href="inscription.php">Créer un compte</a>
<?php else: if ($u['role'] === 'proprietaire'): ?><a href="proprietaire.php">Mon espace</a><a class="btn" href="publier.php">Publier</a>
<?php elseif ($u['role'] === 'locataire'): ?><a href="favoris.php">Mes favoris</a><?php else: ?><a class="btn" href="admin.php">Administration</a><?php endif ?>
<a href="profil.php">Profil</a><form method="post" action="deconnexion.php"><?= champ() ?><button class="texte">Déconnexion</button></form><?php endif ?></div></nav></header><main>
<?php if (!empty($_SESSION['flash'])): ?><p class="flash"><?= e($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif;
}
function pied(): void { ?>
</main><footer><b>Kambam</b><p>Se loger à Ambam, plus simplement.</p><p><a href="confidentialite.php">Confidentialité et conseils</a></p></footer></body></html>
<?php }

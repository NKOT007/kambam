<?php
// Sert les photos enregistrées dans la base de données (hébergement Vercel)
define('SANS_SESSION', true);
require 'inc/app.php';
$f = get('f');
$m = preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $f) ? q('SELECT mime, contenu FROM fichiers WHERE nom = ?', [$f])->fetch() : null;
if (!$m) { http_response_code(404); exit('Fichier introuvable.'); }
header('Content-Type: ' . $m['mime']);
header('Cache-Control: public, max-age=86400');
echo base64_decode($m['contenu']);

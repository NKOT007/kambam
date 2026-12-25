<?php
// Point d'entrée unique sur Vercel : seules les pages de cette liste sont exécutées
$pages = ['index', 'annonce', 'inscription', 'connexion', 'deconnexion', 'publier', 'proprietaire', 'favoris', 'profil', 'admin', 'confidentialite', 'media'];
$chemin = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$page = $chemin === '' ? 'index' : preg_replace('/\.php$/', '', $chemin);
if (!in_array($page, $pages, true)) { http_response_code(404); exit('Page introuvable.'); }
chdir(dirname(__DIR__));
require dirname(__DIR__) . "/$page.php";

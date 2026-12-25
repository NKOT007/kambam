<?php
// Réglages secrets : à placer dans config.local.php (jamais envoyé sur GitHub)
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
// Sur Vercel : disque non conservé, donc sessions et photos vont dans la base de données
defined('SUR_VERCEL') || define('SUR_VERCEL', (bool)getenv('VERCEL'));
defined('STOCKAGE_BASE') || define('STOCKAGE_BASE', SUR_VERCEL);
// Supabase (PostgreSQL) sur Vercel : la variable POSTGRES_URL est créée par l'intégration
$pg = getenv('POSTGRES_URL') ? parse_url(getenv('POSTGRES_URL')) : null;
defined('DB_DRIVER') || define('DB_DRIVER', getenv('DB_DRIVER') ?: ($pg ? 'pgsql' : 'mysql'));
if (DB_DRIVER === 'pgsql' && $pg) {
    define('DB_HOST', $pg['host']);
    // pooler Supabase : port 5432 = mode « session », nécessaire pour lastInsertId et les requêtes préparées
    define('DB_PORT', str_contains($pg['host'], 'pooler.supabase.com') ? 5432 : ($pg['port'] ?? 5432));
    define('DB_NAME', ltrim($pg['path'] ?? '/postgres', '/'));
    define('DB_USER', rawurldecode($pg['user'] ?? 'postgres'));
    define('DB_PASS', rawurldecode($pg['pass'] ?? ''));
    define('DB_SSL', getenv('DB_SSL') ?: 'require');
}
// Les variables TIDB_* sont créées par l'intégration TiDB Cloud de Vercel
defined('DB_HOST') || define('DB_HOST', getenv('TIDB_HOST') ?: '127.0.0.1');
defined('DB_PORT') || define('DB_PORT', (int)(getenv('TIDB_PORT') ?: 3306));
defined('DB_NAME') || define('DB_NAME', getenv('TIDB_DATABASE') ?: 'kambam');
defined('DB_USER') || define('DB_USER', getenv('TIDB_USER') ?: 'root');
defined('DB_PASS') || define('DB_PASS', getenv('TIDB_PASSWORD') ?: '');
// Compte administrateur créé automatiquement s'il n'en existe aucun
defined('ADMIN_EMAIL') || define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: '');
defined('ADMIN_PASS') || define('ADMIN_PASS', getenv('ADMIN_PASS') ?: '');
const TYPES = ['Chambre simple', 'Chambre moderne', 'Studio', 'Appartement'];
const STATUTS = ['disponible' => 'Disponible', 'construction' => 'En construction', 'occupee' => 'Occupé'];
const COMMODITES = ['Eau courante', 'Forage ou puits', 'Électricité', 'Toilette interne', 'Cuisine', 'Clôture', 'Carrelage', 'Parking'];

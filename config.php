<?php
// Réglages secrets : à placer dans config.local.php (jamais envoyé sur GitHub)
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
defined('DB_DRIVER') || define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql');
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_NAME') || define('DB_NAME', 'kambam');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');
// Compte administrateur créé automatiquement s'il n'en existe aucun
defined('ADMIN_EMAIL') || define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: '');
defined('ADMIN_PASS') || define('ADMIN_PASS', getenv('ADMIN_PASS') ?: '');
const TYPES = ['Chambre simple', 'Chambre moderne', 'Studio', 'Appartement'];
const STATUTS = ['disponible' => 'Disponible', 'construction' => 'En construction', 'occupee' => 'Occupé'];
const COMMODITES = ['Eau courante', 'Forage ou puits', 'Électricité', 'Toilette interne', 'Cuisine', 'Clôture', 'Carrelage', 'Parking'];

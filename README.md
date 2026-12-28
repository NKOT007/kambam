# Kambam

**En ligne :** https://kambam-smoky.vercel.app

> Projet réalisé avec l’aide d’une IA.
L’application peut s’installer sur téléphone.


Plateforme de location de logements à Ambam (Cameroun).

- **Bailleurs** : compte, espace personnel, annonces avec photos et vidéos, statut (disponible, en construction, occupé).
- **Locataires** : compte, recherche par type, budget, quartier et statut, favoris, contact WhatsApp, signalement.
- **Administrateur** : statistiques, validation des annonces, gestion des comptes, signalements.

PHP 8.1+, MySQL, HTML, CSS, JavaScript, sans framework.

## En local (XAMPP)
1. Copier le dossier dans `C:\xampp\htdocs\kambam`, démarrer Apache et MySQL.
2. Créer `config.local.php` :
```php
<?php
define('ADMIN_EMAIL', 'votre@email.com');
define('ADMIN_PASS', 'un-mot-de-passe-long');
```
3. Ouvrir http://localhost/kambam/

## Sur O2switch
1. cPanel : créer une base MySQL, un utilisateur, lui donner tous les privilèges.
2. Choisir PHP 8.1 ou plus, avec les extensions `pdo_mysql`, `gd`, `fileinfo`, `mbstring`, `exif`.
3. Envoyer les fichiers, puis créer `config.local.php` avec `DB_HOST` (`localhost`), `DB_NAME`, `DB_USER`, `DB_PASS`, `ADMIN_EMAIL`, `ADMIN_PASS`.
4. Activer le certificat SSL (AutoSSL) et ouvrir le site en `https://`.
5. Après la première connexion, changer le mot de passe dans « Profil » et retirer `ADMIN_PASS` de `config.local.php`.

## Mises à jour
Ne jamais effacer `uploads/` ni `config.local.php` sur le serveur.

## Hébergement sur Vercel

1. Importer ce dépôt dans Vercel.
2. Ajouter une base **Supabase** (ou TiDB Cloud) depuis l'onglet *Storage* et la relier au projet : les variables `POSTGRES_URL` (ou `TIDB_*`) sont créées automatiquement.
3. Dans *Settings > Environment Variables*, ajouter `ADMIN_EMAIL` et `ADMIN_PASS` (8 caractères minimum), puis redéployer.

Différences avec o2switch : photos seulement (pas de vidéos), enregistrées dans la base.
Le moteur PHP utilisé (`vercel-php`) est communautaire, non officiel.

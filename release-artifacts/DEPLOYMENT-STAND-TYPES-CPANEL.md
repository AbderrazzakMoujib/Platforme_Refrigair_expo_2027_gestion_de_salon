# Déploiement cPanel — types de stand (Nu / Équipé)

## Archive et emplacement

Archive : `refrigair-expo-2027-stand-types-cpanel.zip`. Elle contient les fichiers Laravel à la racine du projet, sans dossier enveloppe, comme l’archive cPanel précédente.

Projet cPanel connu : `/home/seafooda/public_html/Platforme_Refrigair_expo_2027_gestion_de_salon`  
Document root du sous-domaine : `/home/seafooda/public_html/Platforme_Refrigair_expo_2027_gestion_de_salon/public`.

Dans cPanel > Gestionnaire de fichiers, téléversez le ZIP dans le dossier du projet (au même niveau que `artisan`), puis extrayez-le à cet emplacement en fusionnant/remplaçant les fichiers de code. Ne l’extrayez pas dans `public_html` ni dans le dossier `public`.

## Avant l’extraction

1. Activez une fenêtre de maintenance si nécessaire.
2. Faites une sauvegarde complète de la base MySQL via l’outil de sauvegarde cPanel/phpMyAdmin.
3. Faites une sauvegarde des fichiers de code actuels.
4. Gardez en place le `.env` de production et ne le remplacez pas.
5. Préservez intégralement `storage/app` (uploads, devis et documents), `public/storage` (lien symbolique), ainsi que les données de la base. L’archive ne contient pas ces fichiers persistants et ne supprime pas les fichiers absents du ZIP.
6. Vérifiez que l’archive ne contient pas `.env`, `.git`, `node_modules`, les tests ou la base SQLite locale.

Si le gestionnaire de fichiers demande une confirmation pour `.env`, `storage` ou `public/storage`, annulez cette opération et vérifiez la destination. N’effacez pas les anciens dossiers pour « nettoyer » le déploiement.

## Après extraction

Dans le terminal cPanel :

```bash
cd /home/seafooda/public_html/Platforme_Refrigair_expo_2027_gestion_de_salon
php artisan down
php artisan migrate:status
php artisan migrate --force
php artisan optimize:clear
php artisan up
```

La migration est additive : elle ajoute `exhibitors.stand_type`, avec la valeur par défaut `equipe`, afin de conserver l’accès des Exposants existants aux options et équipements. Elle n’efface ni ne recrée les tables. N’exécutez aucune commande `migrate:fresh`, `db:wipe`, `migrate:reset` ou `migrate:rollback` pour ce déploiement.

Si votre hébergement exige la reconstruction des manifests Composer, après vérification de la version PHP compatible (PHP 8.3+) :

```bash
composer dump-autoload --no-dev --optimize
```

Ne lancez pas `composer install` sans raison : le ZIP fournit déjà `vendor` et `composer.lock`. Assurez-vous que `storage` et `bootstrap/cache` sont accessibles en écriture par PHP, sans appliquer des permissions globales `777`.

## Vérification fonctionnelle

- Ouvrez une fiche Exposant depuis un compte Commercial auquel cet Exposant est attribué : la création et la modification doivent proposer « Stand Nu » et « Stand Équipé ».
- Vérifiez que le type choisi est conservé après sauvegarde.
- Sur un compte Exposant Stand Nu, vérifiez que les options/demandes d’équipements ne sont pas proposées et que l’accès direct aux routes correspondantes retourne 403. Une demande déjà enregistrée doit rester consultable sans action de création.
- Sur un compte Exposant Stand Équipé, vérifiez l’accès normal aux options et demandes d’équipements.
- Confirmez que les pages d’Administration et du Responsable Technique gardent leurs accès existants.

N’effectuez pas ces essais en créant des comptes ou demandes de test sur la production. Utilisez une préproduction ou des comptes existants autorisés.

## Retour arrière

Si l’application rencontre un problème, remettez les fichiers de code sauvegardés avant le déploiement, sans restaurer/supprimer `storage`, le `.env`, `public/storage` ou les données MySQL.

La migration ajoute uniquement une colonne. L’ancienne version du code peut généralement ignorer cette colonne : laissez-la en place lors d’un retour arrière du code. Ne lancez pas `php artisan migrate:rollback` automatiquement, car le `down()` de cette migration supprime la colonne et les choix Nu/Équipé enregistrés. Une restauration de schéma ne doit être décidée qu’après sauvegarde et vérification explicite des valeurs à conserver.
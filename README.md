# Système de Réservation d'Espaces & Salles de Réunion — Phase 1 (PHP natif)

## Installation
1. Installer XAMPP / WAMP / Laragon (PHP 8+, MySQL).
2. Copier le dossier dans `htdocs` (ou `www`).
3. Importer `database.sql` dans phpMyAdmin (crée la base `reservation_salles` + données de démo).
4. Adapter `config/db.php` si besoin (utilisateur / mot de passe MySQL).
5. Créer l'administrateur : `php create_admin.php "Admin" admin@mail.com MotDePasse`
6. Ouvrir `http://localhost/reservation/`.

## Fonctionnalités
- Inscription / connexion (mots de passe hachés avec `password_hash`), profil
- Catalogue de salles + filtres (capacité, bâtiment, étage, équipements)
- Réservation avec vérification de disponibilité en temps réel (AJAX) et blocage des doubles réservations (transaction + verrou)
- Tableau de bord utilisateur (à venir / passées) et annulation (jusqu'à 2h avant)
- Admin : CRUD salles + équipements, blocage maintenance, calendrier jour/semaine, statistiques
- Bonus : e-mail de confirmation simulé dans `logs/mails.log`

## Structure
- `includes/` : fonctions, session, header/footer (séparation traitement / affichage)
- `admin/` : pages administrateur
- `config/db.php` : connexion PDO

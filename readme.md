# Système de Réservation d'Espaces et Salles de Réunion

Projet PHP natif (Phase 1) : EMSI, 3ème année IIR.
Équipe : Chada Tawfiq, Salma HMIMOU, Asmae Ajnaber.

## Installation

1. Installer XAMPP, puis démarrer Apache et MySQL.
2. Copier le dossier du projet dans htdocs, sous le nom reservation.
3. Importer la base : mysql -u root --default-character-set=utf8mb4 < database.sql
4. Ajouter des salles : mysql -u root --default-character-set=utf8mb4 < more_room.sql
5. Créer l'admin : php create_admin.php "Admin" admin@mail.com Admin123
6. Ouvrir http://localhost/reservation/

## Compte de test

Admin : admin@mail.com / Admin123

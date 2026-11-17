USE reservation_salles;
INSERT INTO rooms(name,capacity,building,floor,description) VALUES
('Salle Souss',8,'Bâtiment A',1,'Salle de réunion'),
('Salle Créative',6,'Bâtiment C',1,'Salle de brainstorming'),
('Salle Formation 1',16,'Bâtiment A',2,'Salle de formation'),
('Auditorium Tanger',60,'Bâtiment C',0,'Salle de conférence'),
('Open Space 2',25,'Bâtiment B',1,'Espace coworking'),
('Bureau partagé 1',2,'Bâtiment B',1,'Bureau partagé (hot desking)'),
('Bureau partagé 2',2,'Bâtiment B',1,'Bureau partagé (hot desking)'),
('Cabine Appel',1,'Bâtiment B',0,'Cabine silencieuse pour appels');
INSERT IGNORE INTO equipments(name) VALUES ('Écran 4K'),('Système audio'),('Imprimante');
INSERT IGNORE INTO room_equipments(room_id,equipment_id)
SELECT r.id,e.id FROM rooms r JOIN equipments e
WHERE (r.name IN ('Salle Souss','Salle Créative') AND e.name IN ('Vidéoprojecteur','Tableau blanc','Climatisation'))
 OR (r.name='Salle Formation 1' AND e.name IN ('Vidéoprojecteur','Tableau blanc','Prises multiples','Climatisation'))
 OR (r.name='Auditorium Tanger' AND e.name IN ('Vidéoprojecteur','Système audio','Visioconférence','Climatisation'))
 OR (r.name IN ('Open Space 2','Bureau partagé 1','Bureau partagé 2') AND e.name IN ('Prises multiples','Climatisation','Imprimante'))
 OR (r.name='Cabine Appel' AND e.name IN ('Prises multiples','Climatisation'));
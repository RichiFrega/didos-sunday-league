USE dido_sunday_league;

INSERT INTO utenti (nome, cognome, email, password_hash, ruolo) VALUES
('Fabio', 'Cavina', 'fabio.cavina@example.com', '$2y$12$TbkFVwDVfsQdvlbip/S0Fu76DeHC2BEOSRNm7hkhqRKBoEmjm4KVC', 'gestore'),
('Marco', 'Rossi', 'marco.rossi@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore'),
('Lorenzo', 'Turci', 'lorenzo.turci@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore'),
('Francesco', 'Trucchi', 'francesco.trucchi@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore'),
('Federico', 'Carroli', 'federico.carroli@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore'),
('Antonio', 'Notaro', 'antonio.notaro@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore'),
('Riccardo', 'Antonellini', 'riccardo.antonellini@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore'),
('Emanuele', 'Fabbroni', 'emanuele.fabbroni@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore'),
('Nicola', 'Ragazzini', 'nicola.ragazzini@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore'),
('Mattia', 'Bianchi', 'mattia.bianchi@example.com', '$2y$12$X97BGbKVK4QVGZcePH4nnOl.MPWRoW19fw6GiKAPjVTUpXLTDlRDi', 'fruitore');

INSERT INTO partite (titolo, data_ora_partita, luogo, posti, quota, note, attiva) VALUES
('Calcetto del giovedì', '2027-01-21 21:00:00', 'Campetto di Via Sacchi', 10, 8.00, 'Campo coperto in sintetico', TRUE),
('Partita del sabato', '2027-01-23 16:00:00', 'Palestra del Campus', 10, 0.00, 'Portare amichevole senza quota', TRUE),
('PARTITA PASSATA', '2026-12-10 21:00:00', 'Campo Comunale', 10, 5.00, 'TEST', TRUE),
('PARTITA ANNULLATA', '2027-01-30 16:00:00', 'Campo Comunale', 10, 5.00, 'TEST', FALSE);

INSERT INTO iscrizioni (id_utente, id_partita) VALUES
(2, 1),
(3, 1),
(4, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(9, 1);

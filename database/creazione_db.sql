CREATE DATABASE IF NOT EXISTS dido_sunday_league
    -- utf8mb4: salva tutti i caratteri (lettere accentate, €, emoji)
    -- unicode_ci: confronta il testo senza badare a maiuscole/minuscole
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dido_sunday_league;

CREATE TABLE utenti (

    id_utente INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    cognome VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    ruolo ENUM('gestore', 'fruitore') NOT NULL default 'fruitore'

);

CREATE TABLE partite (

    id_partita INT AUTO_INCREMENT PRIMARY KEY,
    titolo VARCHAR(100) NOT NULL,
    data_ora_partita DATETIME NOT NULL,
    luogo VARCHAR(100) NOT NULL,
    posti INT NOT NULL DEFAULT 10,
    quota DECIMAL(5, 2) NOT NULL DEFAULT 0,
    note TEXT,
    attiva BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (posti > 0)

);

CREATE TABLE iscrizioni (

    id_iscrizione INT AUTO_INCREMENT PRIMARY KEY,
    id_utente INT NOT NULL,
    id_partita INT NOT NULL,
    data_iscrizione DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_utente) REFERENCES utenti(id_utente) ON DELETE CASCADE,
    FOREIGN KEY (id_partita) REFERENCES partite(id_partita) ON DELETE CASCADE,

    UNIQUE unique_iscrizione (id_utente, id_partita)

);
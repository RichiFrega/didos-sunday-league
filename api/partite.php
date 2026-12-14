<?php
// api/partite.php
// Lista delle partite future e non annullate, con i posti liberi.
// Risponde a: GET /api/partite.php

header("Content-Type: application/json; charset=utf-8");

try {
    require_once __DIR__ . "/../db.php"; //DIR -> costante di php con il percorso della cartella in cui si trova, il punto invece concatena le stringhe

    $sql = "SELECT p.id_partita,
                   p.titolo,
                   p.data_ora_partita,
                   p.luogo,
                   p.posti - COUNT(i.id_iscrizione) AS posti_liberi
            FROM partite AS p
            LEFT JOIN iscrizioni AS i ON i.id_partita = p.id_partita
            WHERE p.attiva = TRUE
              AND p.data_ora_partita > NOW()
            GROUP BY p.id_partita
            ORDER BY p.data_ora_partita";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $partite = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode($partite, JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["errore" => "Errore interno del server"]);
}
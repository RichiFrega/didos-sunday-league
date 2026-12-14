<?php
// api/mie_partite.php
// Le partite future a cui è iscritto l'utente in sessione, comprese quelle annullate
// (così chi era iscritto vede che la partita è saltata).
// Risponde a: GET /api/mie_partite.php

header("Content-Type: application/json; charset=utf-8");

try {
    session_start();
    $idUtente = $_SESSION["id_utente"] ?? null;

    if ($idUtente === null) {
        http_response_code(401);
        echo json_encode(["errore" => "Devi accedere per vedere le tue partite"]);
        exit;
    }

    require_once __DIR__ . "/../db.php";

    // È la query della lista (partite.php) con due differenze:
    // - niente filtro su attiva: le partite annullate compaiono, con il campo attiva = 0;
    // - sottoquery con IN. La SELECT tra parentesi restituisce gli id delle partite
    //   a cui l'utente è iscritto; la WHERE tiene solo le partite con un id in quell'elenco.
    $stmt = $conn->prepare(
        "SELECT p.id_partita,
                p.titolo,
                p.data_ora_partita,
                p.luogo,
                p.attiva,
                p.posti - COUNT(i.id_iscrizione) AS posti_liberi
         FROM partite AS p
         LEFT JOIN iscrizioni AS i ON i.id_partita = p.id_partita
         WHERE p.data_ora_partita > NOW()
           AND p.id_partita IN (SELECT id_partita FROM iscrizioni WHERE id_utente = ?)
         GROUP BY p.id_partita
         ORDER BY p.data_ora_partita"
    );
    $stmt->bind_param("i", $idUtente);
    $stmt->execute();
    $partite = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Se l'utente non è iscritto a niente, $partite è un array vuoto: in JSON diventa []
    // con stato 200. Non è un errore: Vue mostrerà "Non sei iscritto a nessuna partita".
    echo json_encode($partite, JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["errore" => "Errore interno del server"]);
}
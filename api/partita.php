<?php

header("Content-Type: application/json; charset=utf-8");

try{
    require_once_DIR_ . "../db.php";

    // 1. Leggi l'id dall'URL: partita.php?id=1
    $id = filter_var($_GET["id"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    // 2. Se non è un intero positivo, rispondi 400 e fermati
    if ($id === false) {
        http_response_code(400);
        echo json_encode(["errore" => "Id della partita non valido"]);
        exit;
    }

    // 3. Query con il segnaposto ? al posto dell id
    $stmt = $conn->prepare(
        "SELECT p.id_partita, p.titolo, p.data_ora_partita, p.luogo,
                p.posti, p.quota, p.note, p.attiva,
                p.data_ora_partita < NOW() AS passata,
                COUNT(i.id_iscrizione) AS posti_liberi
                FROM partite AS p LEFT JOIN iscrizioni AS i ON i.id_partita = p.id_partita
                where p.id_partita = ?
                GROUP BY p.id_partita"
    );
    $stmt->bind_param("i", $id); // associa $id al ?. La stringa "i" indica il tipo: c'è una lettere per ogni ?
    $stmt->execute();
    $partita = $stmt->get_result()->fetch_assoc();

    // 4. nessuna riga: la partita non esiste
    if($partita == null){
        http_response_code(404);
        echo json_encode(["errore" => "Partita non trovata"]);
        exit;
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["errore" => "Errore interno del server"]);
}
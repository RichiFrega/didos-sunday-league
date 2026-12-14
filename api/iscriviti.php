<?php
// api/iscriviti.php
// Iscrive l'utente in sessione a una partita, rispettando le regole del server:
// partita esistente, non annullata, non passata, con posti liberi, nessuna doppia iscrizione.
// Risponde a: POST /api/iscriviti.php  con corpo JSON {"id_partita": 1}

header("Content-Type: application/json; charset=utf-8");

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        echo json_encode(["errore" => "Metodo non consentito"]);
        exit;
    }

    session_start();
    $idUtente = $_SESSION["id_utente"] ?? null;

    if ($idUtente === null) {
        http_response_code(401);
        echo json_encode(["errore" => "Devi accedere per iscriverti"]);
        exit;
    }

    $dati = json_decode(file_get_contents("php://input"), true);
    $idPartita = filter_var($dati["id_partita"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    if ($idPartita === false) {
        http_response_code(400);
        echo json_encode(["errore" => "Id della partita non valido"]);
        exit;
    }

    require_once __DIR__ . "/../db.php";

    // transazione. Le query fino a commit() formano un blocco unico:
    // o vanno a buon fine tutte, o non ne resta traccia.
    // Serve per l'ultimo posto: senza, due utenti che si iscrivono nello stesso istante
    // potrebbero vedere entrambi "1 posto libero" e iscriversi tutti e due.
    $conn->begin_transaction();

    // FOR UPDATE blocca la riga di questa partita fino alla fine della transazione.
    // Una seconda iscrizione alla stessa partita si ferma qui finché la prima non ha finito,
    // e poi vede il numero di iscritti già aggiornato.
    $stmt = $conn->prepare(
        "SELECT posti, attiva, data_ora_partita < NOW() AS passata
         FROM partite
         WHERE id_partita = ?
         FOR UPDATE"
    );
    $stmt->bind_param("i", $idPartita);
    $stmt->execute();
    $partita = $stmt->get_result()->fetch_assoc();

    if ($partita === null) {
        // rollback() annulla la transazione e rilascia il blocco sulla partita.
        // Va chiamato prima di ogni uscita anticipata dopo begin_transaction().
        $conn->rollback();
        http_response_code(404);
        echo json_encode(["errore" => "Partita non trovata"]);
        exit;
    }

    // ! = "non". attiva vale 0 per le partite annullate, e !0 è vero.
    if (!$partita["attiva"]) {
        $conn->rollback();
        http_response_code(409);
        echo json_encode(["errore" => "La partita è stata annullata"]);
        exit;
    }

    if ($partita["passata"]) {
        $conn->rollback();
        http_response_code(409);
        echo json_encode(["errore" => "La partita è già stata giocata"]);
        exit;
    }

    // SELECT 1 serve solo a sapere se una riga esiste, senza leggere colonne.
    // Se fetch_assoc() restituisce qualcosa (non null), l'utente è già iscritto.
    // Il vincolo UNIQUE di Fabio bloccherebbe comunque il doppione, ma con un errore 500:
    // questo controllo serve a dare un messaggio chiaro.
    $stmt = $conn->prepare(
        "SELECT 1 FROM iscrizioni WHERE id_utente = ? AND id_partita = ?"
    );
    $stmt->bind_param("ii", $idUtente, $idPartita);
    $stmt->execute();

    if ($stmt->get_result()->fetch_assoc() !== null) {
        $conn->rollback();
        http_response_code(409);
        echo json_encode(["errore" => "Sei già iscritto a questa partita"]);
        exit;
    }

    // Qui COUNT(*) va bene: non c'è un LEFT JOIN, contiamo direttamente le righe di iscrizioni.
    // fetch_assoc()["iscritti"] prende subito il campo "iscritti" dalla riga restituita.
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS iscritti FROM iscrizioni WHERE id_partita = ?"
    );
    $stmt->bind_param("i", $idPartita);
    $stmt->execute();
    $iscritti = $stmt->get_result()->fetch_assoc()["iscritti"];

    if ($iscritti >= $partita["posti"]) {
        $conn->rollback();
        http_response_code(409);
        echo json_encode(["errore" => "Partita al completo"]);
        exit;
    }

    // INSERT con due parametri.
    // data_iscrizione non si scrive: nel database ha DEFAULT CURRENT_TIMESTAMP.
    $stmt = $conn->prepare(
        "INSERT INTO iscrizioni (id_utente, id_partita) VALUES (?, ?)"
    );
    $stmt->bind_param("ii", $idUtente, $idPartita);
    $stmt->execute();

    // commit() conferma la transazione: da qui l'iscrizione è salvata davvero
    // e il blocco sulla partita viene rilasciato.
    $conn->commit();

    // 201 Created = la richiesta ha creato una nuova risorsa (l'iscrizione)
    http_response_code(201);
    echo json_encode(["messaggio" => "Iscrizione confermata"]);

} catch (Throwable $e) {
    // Se lo script si interrompe prima di commit(), la transazione non confermata
    // viene annullata automaticamente quando si chiude la connessione.
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["errore" => "Errore interno del server"]);
}
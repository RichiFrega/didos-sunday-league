<?php
// api/rimuovi_iscritto.php
// Il gestore toglie un utente da una partita.
// Risponde a: POST /api/rimuovi_iscritto.php  con corpo JSON {"id_partita": 1, "id_utente": 5}

header("Content-Type: application/json; charset=utf-8");

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        echo json_encode(["errore" => "Metodo non consentito"]);
        exit;
    }

    session_start();

    if (($_SESSION["id_utente"] ?? null) === null) {
        http_response_code(401);
        echo json_encode(["errore" => "Devi accedere"]);
        exit;
    }

    // 403 Forbidden = l'utente ha fatto il login ma non ha il permesso.
    // 401 vuol dire "non so chi sei", 403 vuol dire "so chi sei, ma non puoi farlo".
    // Il ruolo si legge dalla sessione (salvato al login), mai dalla richiesta.
    // Le parentesi fanno calcolare prima il ?? e poi il confronto.
    if (($_SESSION["ruolo"] ?? "") !== "gestore") {
        http_response_code(403);
        echo json_encode(["errore" => "Solo il gestore può rimuovere un iscritto"]);
        exit;
    }

    // Qui l'id dell'utente arriva dalla richiesta, ed è corretto così:
    // è il gestore a scegliere chi togliere, e abbiamo appena verificato che è il gestore.
    // le opzioni di filter_var sono salvate in una variabile per non ripeterle.
    $dati = json_decode(file_get_contents("php://input"), true);
    $opzioni = ["options" => ["min_range" => 1]];
    $idPartita = filter_var($dati["id_partita"] ?? "", FILTER_VALIDATE_INT, $opzioni);
    $idUtente = filter_var($dati["id_utente"] ?? "", FILTER_VALIDATE_INT, $opzioni);

    // || = "or". Basta che uno dei due id non sia valido per rispondere 400.
    if ($idPartita === false || $idUtente === false) {
        http_response_code(400);
        echo json_encode(["errore" => "Dati non validi"]);
        exit;
    }

    require_once __DIR__ . "/../db.php";

    // Stessa DELETE di disiscriviti.php: cambia solo da dove arriva l'id dell'utente.
    $stmt = $conn->prepare(
        "DELETE FROM iscrizioni
         WHERE id_utente = ? AND id_partita = ?"
    );
    $stmt->bind_param("ii", $idUtente, $idPartita);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(["errore" => "Questo utente non è iscritto alla partita"]);
        exit;
    }

    echo json_encode(["messaggio" => "Iscritto rimosso dalla partita"]);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["errore" => "Errore interno del server"]);
}
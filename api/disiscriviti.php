<?php
// api/disiscriviti.php
// Cancella l'iscrizione dell'utente in sessione a una partita.
// Risponde a: POST /api/disiscriviti.php  con corpo JSON {"id_partita": 1}

header("Content-Type: application/json; charset=utf-8");

try {
    // $_SERVER["REQUEST_METHOD"] contiene il metodo HTTP della richiesta.
    // Accettiamo solo POST perché questa operazione modifica i dati:
    // con GET potrebbe partire da un semplice link o dal precaricamento del browser.
    // 405 = metodo non consentito.
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        echo json_encode(["errore" => "Metodo non consentito"]);
        exit;
    }

    // session_start() riprende la sessione dell'utente grazie al cookie di sessione.
    // Va chiamata prima di qualsiasi echo.
    // $_SESSION contiene i dati salvati al login (il nome "id_utente" va concordato con Fabio).
    // L'utente si prende SEMPRE dalla sessione, mai dalla richiesta:
    // altrimenti chiunque potrebbe disiscrivere un altro cambiando un numero.
    session_start();
    $idUtente = $_SESSION["id_utente"] ?? null;

    // 401 = non autenticato (l'utente non ha fatto il login)
    if ($idUtente === null) {
        http_response_code(401);
        echo json_encode(["errore" => "Devi accedere per disiscriverti"]);
        exit;
    }

    // con un corpo JSON, $_POST resta vuoto.
    // file_get_contents("php://input") legge il corpo grezzo della richiesta;
    // json_decode(..., true) lo trasforma in un array associativo (senza true sarebbe un oggetto).
    // Se il corpo non è JSON valido, $dati vale null: il ?? "" copre anche questo caso.
    $dati = json_decode(file_get_contents("php://input"), true);
    $idPartita = filter_var($dati["id_partita"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    if ($idPartita === false) {
        http_response_code(400);
        echo json_encode(["errore" => "Id della partita non valido"]);
        exit;
    }

    // Ci colleghiamo al database solo dopo aver controllato che la richiesta sia valida
    require_once __DIR__ . "/../db.php";

    // La partita esiste ed è ancora da giocare?
    $stmt = $conn->prepare(
        "SELECT data_ora_partita < NOW() AS passata
         FROM partite
         WHERE id_partita = ?"
    );
    $stmt->bind_param("i", $idPartita);
    $stmt->execute();
    $partita = $stmt->get_result()->fetch_assoc();

    if ($partita === null) {
        http_response_code(404);
        echo json_encode(["errore" => "Partita non trovata"]);
        exit;
    }

    // 409 Conflict = la richiesta è corretta ma va contro lo stato della risorsa
    // (non ci si disiscrive da una partita già giocata).
    // $partita["passata"] vale 1 o 0: in un if, 1 è vero e 0 è falso.
    if ($partita["passata"]) {
        http_response_code(409);
        echo json_encode(["errore" => "La partita è già stata giocata"]);
        exit;
    }

    // DELETE con due parametri.
    // Due ? → due lettere in bind_param ("ii") e due variabili, nello stesso ordine dei ?.
    $stmt = $conn->prepare(
        "DELETE FROM iscrizioni
         WHERE id_utente = ? AND id_partita = ?"
    );
    $stmt->bind_param("ii", $idUtente, $idPartita);
    $stmt->execute();

    // una DELETE non restituisce righe da leggere (niente get_result).
    // affected_rows dice quante righe ha cancellato: 0 = l'iscrizione non c'era.
    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(["errore" => "Non risulti iscritto a questa partita"]);
        exit;
    }

    // Successo: stato 200 (quello predefinito) e messaggio che Vue annuncia nella regione aria-live
    echo json_encode(["messaggio" => "Disiscrizione confermata"]);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["errore" => "Errore interno del server"]);
}
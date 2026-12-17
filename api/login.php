<?php
require_once __DIR__ . '/funzioni.php';

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        errore("Metodo non consentito", 405);
        exit;
    }

    $dati = json_decode(file_get_contents('php://input'), true);

    if (!isset($dati['email'])) {
        errore("Email mancante", 400);
        exit;
    }

    if (!isset($dati['password'])) {
        errore("Password mancante", 400);
        exit;
    }

    // copia di dati
    $email = $dati['email'];
    $passwordInserita = $dati['password'];

    require_once __DIR__ . "/../db.php";

    // prepara la query: cerco l'utente per mail 
    $stmt = $conn->prepare(
        "SELECT id_utente, password_hash, nome, cognome, ruolo 
        FROM utenti 
        WHERE email = ?");

    // collega $email al parametro della query
    $stmt->bind_param("s", $email);

    // esegui la query
    $stmt->execute();

    // prendi la riga trovata 
    $utente = $stmt->get_result()->fetch_assoc();

    // utente inesistente oppure password sbagliata
    if (!$utente || !password_verify($passwordInserita, $utente['password_hash'])) {
        errore("Email o password non corrette", 401);
        exit;
    }
    
    // login riuscito: nuovo id di sessione
    session_regenerate_id(true);    

    // salva in sessione i dati PRESI DAL DATABASE
    $_SESSION['utente'] = [
        'id_utente' => $utente['id_utente'],
        'nome' => $utente['nome'],
        'cognome' => $utente['cognome'],
        'ruolo' => $utente['ruolo']
    ];

    // rispondi con i dati dell'utente 
    rispondi($_SESSION['utente']);

} catch (Throwable $e) {
    errore("Errore interno del server", 500);
}
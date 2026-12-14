<?php
// funzioni.php: funzioni comuni a tutti i file in api

session_start();

function rispondi($dati, $codice = 200){
    // imposta il codice http della risposta
    http_response_code($codice);
    // dichiara che la risposta è JSON
    header('Content-Type: application/json; charset=utf-8');
    // trasforma $dati in JSON e stampalo
    echo json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

function errore($messaggio, $codice){
    // crea un array con la chiave 'errore' e salvalo in una variabile
    $risposta = ['errore' => $messaggio];
    // chiamo rispondi() passando la variabile e il codice
    rispondi($risposta, $codice);
}

function richiedi_login(){
    // se non c'è un utente loggato
    if(!isset($_SESSION['utente'])){
        // rispondi con errore 401 (non autenticato)
        errore('Utente non loggato', 401);
        // termina l'esecuzione dello script
        exit;
    }
}

function richiedi_gestore(){
    // prima controlla che l'utente sia loggato
    richiedi_login();
    // qui l'utente è sicuramente loggato: controlla il ruolo
    if($_SESSION['utente']['ruolo'] !== 'gestore'){
        // rispondi con errore 403 (non autorizzato)
        errore('Accesso negato: solo i gestori possono accedere a questa risorsa', 403);
        // termina l'esecuzione dello script
        exit;
    }
}
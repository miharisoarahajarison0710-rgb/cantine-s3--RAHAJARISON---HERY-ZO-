<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// T1
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    // mamaky formulaire 
    $formulaire = Flight::request()->data->getData();
    $nomClient = $formulaire['client'] ?? '';
    $codeMenu = $formulaire['menu'] ?? '';
    $couvertsParJour = $formulaire['couverts'] ?? '';
    $dateDebut = $formulaire['date_debut'] ?? '';
    $dateFin = $formulaire['date_fin'] ?? '';
    $dateDuJour = $formulaire['date_jour'] ?? '';

    // enregistrement sy montant = 0
    $requete = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :date_debut, :date_fin, 0, 'confirmee', :date_reservation)"
    );
    $requete->execute([
        ':client' => $nomClient,
        ':menu' => $codeMenu,
        ':couverts' => $couvertsParJour,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':date_reservation' => $dateDuJour,
    ]);
    $numeroReservation = $pdo->lastInsertId();

    // message de resultat 
    $message = "Réservation n° $numeroReservation enregistrée.";

    // liste vaovao
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => $dateDuJour,
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();

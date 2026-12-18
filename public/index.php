<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\ControleSaisie;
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

// T1 : réserver. T2 : contrôles R1 et R2. (R3 et R4 seront ajoutées par T3.)
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    // Étape 1 : lire les champs du formulaire
    $formulaire = Flight::request()->data->getData();
    $nomClient = $formulaire['client'] ?? '';
    $codeMenu = $formulaire['menu'] ?? '';
    $couvertsParJour = trim($formulaire['couverts'] ?? '');
    $dateDebut = trim($formulaire['date_debut'] ?? '');
    $dateFin = trim($formulaire['date_fin'] ?? '');
    $dateDuJour = trim($formulaire['date_jour'] ?? '');

    // Étape 2 : contrôler dans l'ordre. Le premier refus s'affiche seul.
    $erreur = ControleSaisie::verifierR1($pdo, $nomClient, $couvertsParJour, $codeMenu);
    if ($erreur === null) {
        $erreur = ControleSaisie::verifierR2($dateDuJour, $dateDebut, $dateFin);
    }
    
    // Étape 3 : enregistrer seulement si aucune erreur
    if ($erreur === null) {
        $requete = $pdo->prepare(
            "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES (:client, :menu, :couverts, :date_debut, :date_fin, 0, 'confirmee', :date_reservation)"
        );
        $requete->execute([
            ':client' => trim($nomClient),
            ':menu' => $codeMenu,
            ':couverts' => (int) $couvertsParJour,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin,
            ':date_reservation' => $dateDuJour,
        ]);
        $numeroReservation = $pdo->lastInsertId();

        $message = "Réservation n° $numeroReservation enregistrée.";
        $type = 'succes';
        $saisie = [];   // formulaire vidé
    } else {
        $message = $erreur;
        $type = 'erreur';
        // On remet ce que la personne a écrit, pour qu'elle corrige sans tout retaper
        $saisie = [
            'client' => $nomClient,
            'menu' => $codeMenu,
            'couverts' => $couvertsParJour,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ];
    }

    // Étape 4 : réafficher la page
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateDuJour,
    ]);
});

Flight::start();

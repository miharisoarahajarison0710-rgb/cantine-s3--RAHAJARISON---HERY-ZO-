<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

/**
 * T2 : règles R1 (saisies correctes) et R2 (dates correctes).
 * Chaque fonction renvoie un message d'erreur qui commence par le numéro
 * de la règle, ou null si tout est correct.
 */
final class ControleSaisie
{
    /** R1 : nom du client, nombre de couverts, menu. */
    public static function verifierR1(PDO $pdo, string $nomClient, string $couvertsParJour, string $codeMenu): ?string
    {
        // Nom : de 1 à 40 caractères, sans compter les espaces au début et à la fin
        $nomSansEspaces = trim($nomClient);
        $longueurNom = mb_strlen($nomSansEspaces);
        if ($longueurNom < 1 || $longueurNom > 40) {
            return 'R1 : le nom du client doit avoir de 1 à 40 caractères.';
        }

        // Couverts : que des chiffres (refuse "abc", "12,5", "-3"), puis entre 1 et 50
        if (!ctype_digit($couvertsParJour)) {
            return 'R1 : le nombre de couverts doit être un nombre entier.';
        }
        $nombreCouverts = (int) $couvertsParJour;
        if ($nombreCouverts < 1 || $nombreCouverts > 50) {
            return 'R1 : le nombre de couverts par jour doit être entre 1 et 50.';
        }

        // Menu : il doit exister dans la table menus
        $requete = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $requete->execute([':code' => $codeMenu]);
        $nombreMenusTrouves = (int) $requete->fetchColumn();
        if ($nombreMenusTrouves === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    /** R2 : dates qui existent, fin pas avant début, 5 jours au plus. */
    public static function verifierR2(string $dateDuJour, string $dateDebut, string $dateFin): ?string
    {
        $jour = self::lireDate($dateDuJour);
        $debut = self::lireDate($dateDebut);
        $fin = self::lireDate($dateFin);

        if ($jour === null) {
            return 'R2 : la date du jour doit être au format AAAA-MM-JJ.';
        }
        if ($debut === null || $fin === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }

        // Nombre de jours entre le début et la fin (négatif si la fin est avant le début)
        $ecart = (int) $debut->diff($fin)->format('%r%a');
        if ($ecart < 0) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }

        // Début et fin comptent tous les deux : du 1er au 5e = 4 jours d'écart = 5 jours
        $nombreDeJours = $ecart + 1;
        if ($nombreDeJours > 5) {
            return 'R2 : la réservation ne peut pas durer plus de 5 jours.';
        }

        return null;
    }

    /** Transforme "2026-04-10" en date. Renvoie null si le format est faux ou si la date n'existe pas. */
    private static function lireDate(string $texte): ?DateTime
    {
        $date = DateTime::createFromFormat('!Y-m-d', $texte);

        // "2026-02-30" est transformé en "2026-03-02" : on compare pour le détecter
        if ($date === false || $date->format('Y-m-d') !== $texte) {
            return null;
        }

        return $date;
    }
}

<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

/**
 * T3 : R3 (délai de préparation) et R4 (disponibilité).
 * Chaque fonction renvoie un message d'erreur, ou null si tout est correct.
 */
final class Disponibilite
{
    /** R3 : le premier jour doit être au moins 2 jours après la date du jour. */
    public static function verifierR3(string $dateDuJour, string $dateDebut): ?string
    {
        // Premier jour autorisé = date du jour + 2 jours
        $premierJourAutorise = (new DateTime($dateDuJour))->modify('+2 days')->format('Y-m-d');

        // Les dates AAAA-MM-JJ se comparent comme du texte
        if ($dateDebut < $premierJourAutorise) {
            return 'R3 : la réservation doit commencer au moins 2 jours après la date du jour.';
        }

        return null;
    }

    /** R4 : pour chaque jour, couverts déjà réservés + couverts demandés <= 120. */
    public static function verifierR4(PDO $pdo, string $dateDebut, string $dateFin, int $couvertsDemandes): ?string
    {
        // Requête : total des couverts déjà réservés un jour donné
        // (confirmées seulement : les annulées ne comptent pas)
        $requete = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour"
        );

        $jour = new DateTime($dateDebut);
        $dernierJour = new DateTime($dateFin);

        while ($jour <= $dernierJour) {
            $jourTexte = $jour->format('Y-m-d');
            $requete->execute([':jour' => $jourTexte]);
            $dejaReserves = (int) $requete->fetchColumn();

            if ($dejaReserves + $couvertsDemandes > 120) {
                return "R4 : plus assez de places le $jourTexte ($dejaReserves couverts déjà réservés sur 120).";
            }

            $jour->modify('+1 day');   // jour suivant
        }

        return null;
    }
}

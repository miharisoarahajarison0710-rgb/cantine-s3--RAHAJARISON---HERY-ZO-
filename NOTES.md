# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | RAHAJARISON Diego | ETU004779 | |
| Étudiant B | HERY ZO Valimbavaka | ETU004846 | |

Adresse du dépôt public : https://github.com/miharisoarahajarison0710-rgb/cantine-s3--RAHAJARISON---HERY-ZO-

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur (champ « nombre », champ « date ») peuvent être contournés : on peut modifier la page, ou envoyer une requête sans passer par le formulaire (avec un outil comme curl). Un vieux navigateur peut aussi ne pas les appliquer. Le serveur reçoit donc n'importe quoi et doit tout vérifier lui-même. Ici les champs sont en texte libre exprès, pour que le contrôle se fasse dans le code PHP.
2. La règle est appliquée dans `couvertsDejaReserves` (fichier `src/Disponibilite.php`), avec la condition `statut = 'confirmee'` dans la requête SQL. Si on l'oubliait, Mme Hanta verrait des demandes refusées à tort à cause de réservations annulées. Exemple : le 10 mars, le Collège Andohalo a 80 couverts et la réservation annulée n° 4 en avait 50. Une demande de 40 couverts serait refusée (80 + 50 + 40 = 170) alors qu'elle devrait être acceptée (80 + 40 = 120).
3. On vérifie dans un ordre fixe pour que le résultat soit toujours le même et qu'un seul message s'affiche à la fois. Cela permet aussi à une règle de s'appuyer sur les précédentes : R3 et R4 calculent avec des dates, donc elles ne sont lancées qu'après R2, qui a vérifié que les dates existent. Exemple de saisie qui viole deux règles : un client qui demande 0 couvert avec un début le 2026-03-02 (date du jour 2026-03-02). Cela viole R1 (0 couvert) et R3 (délai trop court). C'est « R1 » qui s'affiche, car R1 est vérifiée en premier.
 

### Niveau 2

1. 
2. 
3. 

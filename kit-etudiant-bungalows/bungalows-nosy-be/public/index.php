<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public
// Depuis le dossier du projet.
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\Dates;
use Bungalows\Remises;
use Bungalows\Annulation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page.
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();

    Flight::render('accueil', $extra + [
        'bungalows' => $db->query(
            'SELECT * FROM bungalow ORDER BY id'
        )->fetchAll(),

        'reservations' => $db->query(
            'SELECT r.*, b.nom AS bungalow
             FROM reservation r
             JOIN bungalow b ON b.id = r.id_bungalow
             ORDER BY r.arrivee, r.id'
        )->fetchAll(),

        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;

    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). */
function jourDuFormulaire(): string
{
    $jour = (string) (
        Flight::request()->data->jour
        ?? Flight::request()->query->jour
        ?? ''
    );

    return $jour !== '' ? $jour : date('Y-m-d');
}

function calculerDevis(PDO $db, array $d, string $jour, array $bungalow): array
{
    // R1
    $erreurs = Demande::validerDates($d['arrivee'], $d['depart'], $jour);

    if ($erreurs === []) {
        $erreurs = array_merge(
            Demande::validerDureeEtAdultes($d['arrivee'], $d['depart'], $d['adultes']),
            Demande::validerCapacite($d['adultes'], $d['enfants'], (int) $bungalow['capacite'])
        );
    }

    if ($erreurs !== []) {
        return ['erreurs' => $erreurs];
    }

    // R2
    $disponibilite = new Disponibilite($db);
    if (!$disponibilite->estDisponible($d['id_bungalow'], $d['arrivee'], $d['depart'])) {
        return ['erreurs' => ['Ce bungalow n’est pas disponible pour ces dates.']];
    }

    // R7
    $minimum = Tarification::dureeMinimale($d['arrivee'], $d['depart']);
    $nuits = Dates::nuits($d['arrivee'], $d['depart']);
    $nombreNuits = count($nuits);

    if ($nombreNuits < $minimum) {
        return ['erreurs' => ["La durée minimale pour ces dates est de {$minimum} nuits."]];
    }

    // R5/R6
    $detail = [];
    $total = 0;
    $contientHauteSaison = false;

    foreach ($nuits as $nuit) {
        $prix = Tarification::prixNuit((int) $bungalow['prix_base'], $nuit);
        $detail[] = [$nuit, $prix];
        $total += $prix;
        if (Tarification::pourcentageSaison($nuit) === 150) {
            $contientHauteSaison = true;
        }
    }

    // R8/R9/R10
    $pctLongueDuree = Remises::longueDuree($nombreNuits);
    $sejoursTermines = Remises::sejoursTermines($db, $d['email'], $jour);
    $pctFidelite = Remises::fidelite($sejoursTermines, $contientHauteSaison);
    $remise = Remises::choisir($total, $pctLongueDuree, $pctFidelite);
    $net = $total - $remise['montant'];

    // R11
    $taxeSejour = Tarification::taxeSejour($d['adultes'], $d['arrivee'], $d['depart']);

    // R12
    $acompte = Tarification::acompte($net, $d['arrivee'], $jour);

    $resteSurPlace = ($net - $acompte) + $taxeSejour;

    return [
        'erreurs' => [],
        'nuits' => $nuits,
        'nombreNuits' => $nombreNuits,
        'detail' => $detail,
        'total' => $total,
        'remise' => $remise,
        'net' => $net,
        'taxe' => $taxeSejour,
        'acompte' => $acompte,
        'reste_sur_place' => $resteSurPlace,
    ];
}

Flight::route('GET /', fn() => page());


// ======================================================
// POST /devis : calcul du devis
// ======================================================

Flight::route('POST /devis', function () {

    $d = demande();
    $jour = jourDuFormulaire();

    $db = Base::ouvrir();

    // Vérifier que le bungalow existe.
    $stmt = $db->prepare(
        'SELECT * FROM bungalow WHERE id = ?'
    );

    $stmt->execute([$d['id_bungalow']]);
    $bungalow = $stmt->fetch();

    if (!$bungalow) {
        page([
            'saisie' => $d,
            'resultat' => [
                'erreurs' => ['Bungalow inconnu.'],
            ],
        ]);
        return;
    }

    // R1 : vérifier les dates et les données du séjour.
    $erreurs = Demande::validerDates(
        $d['arrivee'],
        $d['depart'],
        $jour
    );

    if ($erreurs === []) {
        $erreurs = array_merge(
            Demande::validerDureeEtAdultes(
                $d['arrivee'],
                $d['depart'],
                $d['adultes']
            ),
            Demande::validerCapacite(
                $d['adultes'],
                $d['enfants'],
                (int) $bungalow['capacite']
            )
        );
    }

    if ($erreurs !== []) {
        page([
            'saisie' => $d,
            'resultat' => [
                'erreurs' => $erreurs,
            ],
        ]);
        return;
    }

    // R2 : vérifier la disponibilité du bungalow.
    $disponibilite = new Disponibilite($db);

    if (
        !$disponibilite->estDisponible(
            $d['id_bungalow'],
            $d['arrivee'],
            $d['depart']
        )
    ) {
        page([
            'saisie' => $d,
            'resultat' => [
                'erreurs' => [
                    'Ce bungalow n’est pas disponible pour ces dates.',
                ],
            ],
        ]);
        return;
    }

    // R7 : calculer la durée minimale du séjour.
    $minimum = Tarification::dureeMinimale(
        $d['arrivee'],
        $d['depart']
    );

    $nuits = Dates::nuits(
        $d['arrivee'],
        $d['depart']
    );

    $nombreNuits = count($nuits);

    if ($nombreNuits < $minimum) {
        page([
            'saisie' => $d,
            'resultat' => [
                'erreurs' => [
                    "La durée minimale pour ces dates est de {$minimum} nuits.",
                ],
            ],
        ]);
        return;
    }

    // R5 et R6 : calculer le prix de chaque nuit.
    $detail = [];
    $total = 0;

    $contientHauteSaison = false;

    foreach ($nuits as $nuit) {

        $prix = Tarification::prixNuit(
            (int) $bungalow['prix_base'],
            $nuit
        );

        $detail[] = [
            $nuit,
            $prix,
        ];

        $total += $prix;

        // Vérifier si le séjour contient une nuit de haute saison.
        if (Tarification::pourcentageSaison($nuit) === 150) {
            $contientHauteSaison = true;
        }
    }

    // R8 : remise de longue durée.
    $pctLongueDuree = Remises::longueDuree(
        $nombreNuits
    );

    // R9 : remise de fidélité.
    $sejoursTermines = Remises::sejoursTermines(
        $db,
        $d['email'],
        $jour
    );

    $pctFidelite = Remises::fidelite(
        $sejoursTermines,
        $contientHauteSaison
    );

    // R10 : choisir la remise la plus forte.
    // En cas d'égalité, la longue durée est retenue.
    $remise = Remises::choisir(
        $total,
        $pctLongueDuree,
        $pctFidelite
    );

    // Net après remise.
    $net = $total - $remise['montant'];

    // Préparer les lignes du devis.
    $lignes = [
        [
            'Nombre de nuits',
            (string) $nombreNuits,
        ],
        [
            'Sous-total',
            number_format($total, 0, ',', ' ') . ' Ar',
        ],
    ];

    if ($remise['pourcentage'] > 0) {
        $lignes[] = [
            "Remise {$remise['type']} ({$remise['pourcentage']} %)",
            number_format($remise['montant'], 0, ',', ' ') . ' Ar',
        ];
    } else {
        $lignes[] = [
            'Remise',
            'aucune',
        ];
    }

    $lignes[] = [
        'Net après remise',
        number_format($net, 0, ',', ' ') . ' Ar',
    ];

    // R11 : taxe de séjour.
    $taxeSejour = Tarification::taxeSejour(
        $d['adultes'],
        $d['arrivee'],
        $d['depart']
    );

    // R12 : calcul de l'acompte sur le net après remise.
    $acompte = Tarification::acompte(
        $net,
        $d['arrivee'],
        $jour
    );

    // R11 et R12 : montant restant à payer sur place.
    // La taxe n'est jamais incluse dans l'acompte.
    $resteSurPlace = ($net - $acompte) + $taxeSejour;

    $lignes[] = [
        'Taxe de séjour (à payer sur place)',
        number_format($taxeSejour, 0, ',', ' ') . ' Ar',
    ];

    $lignes[] = [
        'Acompte à payer en ligne',
        number_format($acompte, 0, ',', ' ') . ' Ar',
    ];

    $lignes[] = [
        'Reste à payer sur place',
        number_format($resteSurPlace, 0, ',', ' ') . ' Ar',
    ];

    // Afficher le résultat du devis.
    page([
        'saisie' => $d,

        'resultat' => [
            'erreurs' => [],
            'lignes' => $lignes,

            'acompte' => $acompte,
            'taxe_sejour' => $taxeSejour,
            'reste_sur_place' => $resteSurPlace,
            'net' => $net,
            'remise' => $remise,

            'detail' => $detail,
            'reservable' => true,
        ],
    ]);
});


Flight::route('POST /prochaine-arrivee', function () {

    $d = Flight::request()->data;

    $idBungalow = (int) $d->id_bungalow;
    $nombreNuits = (int) $d->nombre_nuits;
    $dateDebut = (string) $d->date_debut;

    $db = Base::ouvrir();

    $stmt = $db->prepare(
        'SELECT id FROM bungalow WHERE id = ?'
    );
    $stmt->execute([$idBungalow]);

    if (!$stmt->fetch()) {
        page([
            'recherche_libre' => [
                'erreur' => 'Bungalow inconnu.',
            ],
        ]);
        return;
    }

    if (
        $nombreNuits < 1
        || Dates::lire($dateDebut) === null
    ) {
        page([
            'recherche_libre' => [
                'erreur' => 'Veuillez saisir une durée et une date valides.',
            ],
        ]);
        return;
    }

    $disponibilite = new Disponibilite($db);

    $dateLibre = $disponibilite->prochaineArriveeLibre(
        $idBungalow,
        $nombreNuits,
        $dateDebut
    );

    page([
        'recherche_libre' => [
            'date' => $dateLibre,
            'nombre_nuits' => $nombreNuits,
        ],
    ]);
});


// POST /reserver       : enregistre la réservation
// POST /annuler/@id    : annule une réservation
Flight::route('POST /annuler/@id', function ($id) {
    $id = (int) $id;

    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
    $stmt->execute([$id]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.'],
        ]);
        return;
    }

    if ($reservation['statut'] === 'ANNULEE') {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.'],
        ]);
        return;
    }

    if ($jour >= $reservation['depart']) {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Le séjour est terminé, annulation impossible.'],
        ]);
        return;
    }

    // R13 : nombre de jours entre la date d'annulation et l'arrivée.
    $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);

    // R14 : seule la nuit d'arrivée compte pour savoir si les seuils sont doublés.
    $arriveeHauteSaison = Tarification::pourcentageSaison($reservation['arrivee']) === 150;

    // R13 + R14 : calcul de la pénalité, du remboursement et du reste dû.
    $resultat = Annulation::calcul(
        (int) $reservation['net'],
        (int) $reservation['verse'],
        $joursAvant,
        $arriveeHauteSaison
    );

    $stmt = $db->prepare(
        "UPDATE reservation
         SET statut = 'ANNULEE',
             penalite = ?,
             remboursement = ?,
             annulee_le = ?
         WHERE id = ?"
    );
    $stmt->execute([
        $resultat['penalite'],
        $resultat['remboursement'],
        $jour,
        $id,
    ]);

    page([
        'message' => [
            'type' => 'ok',
            'texte' => "Réservation annulée. Pénalité : {$resultat['penalite']} Ar, remboursement : {$resultat['remboursement']} Ar, reste dû : {$resultat['reste_du']} Ar.",
        ],
    ]);
});

// POST /reserver       : enregistre la réservation
Flight::route('POST /reserver', function () {
    $d = demande();
    $jour = jourDuFormulaire();

    $db = Base::ouvrir();

    // Vérifier le bungalow.
    $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
    $stmt->execute([$d['id_bungalow']]);
    $bungalow = $stmt->fetch();

    if (!$bungalow) {
        page([
            'saisie' => $d,
            'message' => ['type' => 'erreur', 'texte' => 'Bungalow inconnu.'],
        ]);
        return;
    }

    // Démarrer la transaction verrouillée dès le début (R15).
    $db->exec('BEGIN IMMEDIATE');

    try {
        // Refaire tous les contrôles dans la transaction.
        $devis = calculerDevis($db, $d, $jour, $bungalow);

        if ($devis['erreurs'] !== []) {
            $db->exec('ROLLBACK');
            page([
                'saisie' => $d,
                'resultat' => ['erreurs' => $devis['erreurs']],
            ]);
            return;
        }

        // Insertion de la réservation.
        $stmt = $db->prepare(
            "INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart,
                 adultes, enfants, statut, net, taxe, verse, cree_le)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'CONFIRMEE', ?, ?, ?, ?)"
        );
        $stmt->execute([
            $d['id_bungalow'],
            $d['nom_client'],
            $d['email'],
            $d['arrivee'],
            $d['depart'],
            $d['adultes'],
            $d['enfants'],
            $devis['net'],
            $devis['taxe'],
            $devis['acompte'],
            date('Y-m-d H:i:s'),
        ]);

        $db->exec('COMMIT');

        page([
            'saisie' => $d,
            'message' => [
                'type' => 'ok',
                'texte' => "Réservation enregistrée (net {$devis['net']} Ar, acompte versé {$devis['acompte']} Ar).",
            ],
        ]);
    } catch (Throwable $e) {
        // En cas d'exception, toujours annuler la transaction.
        if ($db->inTransaction()) {
            $db->exec('ROLLBACK');
        }
        page([
            'saisie' => $d,
            'message' => ['type' => 'erreur', 'texte' => 'Erreur lors de la réservation : ' . $e->getMessage()],
        ]);
    }
});

Flight::start();
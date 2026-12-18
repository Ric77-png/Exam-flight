<?php
declare(strict_types=1);


// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\Dates;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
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

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?? Flight::request()->query->jour ?? '');
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn() => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :


Flight::route('POST /devis', function () {
    $d = demande();
    $jour = jourDuFormulaire();

    $db = Base::ouvrir();

    // Vérifier que le bungalow existe.
    $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
    $stmt->execute([$d['id_bungalow']]);
    $bungalow = $stmt->fetch();

    if (!$bungalow) {
        page([
            'saisie' => $d,
            'resultat' => ['erreurs' => ['Bungalow inconnu.']],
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
            'resultat' => ['erreurs' => $erreurs],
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
                    'Ce bungalow n’est pas disponible pour ces dates.'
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

    $nombreNuits = count(
        Dates::nuits($d['arrivee'], $d['depart'])
    );

    if ($nombreNuits < $minimum) {
        page([
            'saisie' => $d,
            'resultat' => [
                'erreurs' => [
                    "La durée minimale pour ces dates est de {$minimum} nuits."
                ],
            ],
        ]);
        return;
    }

    // R5 et R6 : calculer le prix de chaque nuit.
    $detail = [];
    $total = 0;

    $nuits = Dates::nuits(
        $d['arrivee'],
        $d['depart']
    );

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
    }

    // R11 : calculer la taxe de séjour.
    // 2 000 Ar par adulte et par nuit, sur 7 nuits maximum.

    $taxeSejour = Tarification::taxeSejour(
        $d['adultes'],
        $d['arrivee'],
        $d['depart']
    );

    // R12 : calculer l'acompte.
    // Pour le moment, le total ne comporte pas encore
    // les remises R8, R9 et R10.
    $net = $total;

    $acompte = Tarification::acompte(
        $net,
        $d['arrivee'],
        $jour
    );

    // Montant restant à payer sur place.
    // La taxe n'est jamais incluse dans l'acompte.
    $resteSurPlace = ($net - $acompte) + $taxeSejour;

    // Résultat du devis.
    page([
        'saisie' => $d,
        'resultat' => [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', $nombreNuits],
                ['Prix total des nuits', number_format($total, 0, ',', ' ') . ' Ar'],
                ['Taxe de séjour (sur place)', number_format($taxeSejour, 0, ',', ' ') . ' Ar'],
                ['Net du séjour', number_format($net, 0, ',', ' ') . ' Ar'],
                ['Acompte à payer en ligne', number_format($acompte, 0, ',', ' ') . ' Ar'],
                ['Reste à payer sur place', number_format($resteSurPlace, 0, ',', ' ') . ' Ar'],
                'acompte' => $acompte,
                'taxe_sejour' => $taxeSejour,
                'reste_sur_place' => $resteSurPlace,
            ],
            'detail' => $detail,
            'reservable' => true,
        ],
    ]);

    // Résultat du devis.
});


//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();

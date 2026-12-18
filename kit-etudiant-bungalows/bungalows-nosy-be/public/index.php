<?php
declare(strict_types=1);


// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\Dates;
use Bungalows\Remises;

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
            Demande::validerDureeEtAdultes($d['arrivee'], $d['depart'], $d['adultes']),
            Demande::validerCapacite($d['adultes'], $d['enfants'], (int) $bungalow['capacite'])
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

    $nuits = Dates::nuits($d['arrivee'], $d['depart']);
    $nombreNuits = count($nuits);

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

    // R8 : remise de longue durée.
    $pctLongueDuree = Remises::longueDuree($nombreNuits);
    $montantLongueDuree = Remises::montant($total, $pctLongueDuree);

    // R9 : remise de fidélité.
    $contientHauteSaison = false;
    foreach ($nuits as $nuit) {
        if (Tarification::pourcentageSaison($nuit) === 150) {
            $contientHauteSaison = true;
            break;
        }
    }

    $sejoursTermines = Remises::sejoursTermines($db, $d['email'], $jour);
    $pctFidelite = Remises::fidelite($sejoursTermines, $contientHauteSaison);
    $montantFidelite = Remises::montant($total, $pctFidelite);

    // Affichage provisoire : les deux remises séparément (R10 choisira la plus forte)
    $net = $total - $montantLongueDuree;

    $lignes = [
        ['Nombre de nuits', (string) $nombreNuits],
        ['Sous-total', number_format($total, 0, ',', ' ') . ' Ar'],
    ];

    if ($pctLongueDuree > 0) {
        $lignes[] = ["Remise longue durée ({$pctLongueDuree} %)", number_format($montantLongueDuree, 0, ',', ' ') . ' Ar'];
    } else {
        $lignes[] = ['Remise longue durée', 'aucune'];
    }

    if ($pctFidelite > 0) {
        $lignes[] = ["Remise fidélité ({$pctFidelite} %)", number_format($montantFidelite, 0, ',', ' ') . ' Ar'];
    } else {
        $lignes[] = ['Remise fidélité', 'aucune'];
    }

    $lignes[] = ['Net', number_format($net, 0, ',', ' ') . ' Ar'];

    // Résultat du devis.
    page([
        'saisie' => $d,
        'resultat' => [
            'erreurs' => [],
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => true,
        ],
    ]);
});

//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
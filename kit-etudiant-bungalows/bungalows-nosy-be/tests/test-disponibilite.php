<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;

$db = Base::enMemoire();

// Création d'un bungalow de test.
$db->exec("
    INSERT INTO bungalow (id, nom, capacite, prix_base)
    VALUES (1, 'Bungalow Test', 4, 100000)
");

// Réservation confirmée du 10 au 12 janvier.
$db->exec("
    INSERT INTO reservation (
        id_bungalow, nom_client, email,
        arrivee, depart, adultes, enfants,
        statut, net, taxe, verse, cree_le
    ) VALUES (
        1, 'Rakoto Andrianina', 'rakoto@exemple.mg',
        '2027-01-10', '2027-01-12', 2, 0,
        'CONFIRMEE', 200000, 0, 100000, '2026-12-18'
    )
");

// Réservation annulée du 15 au 18 janvier.
$db->exec("
    INSERT INTO reservation (
        id_bungalow, nom_client, email,
        arrivee, depart, adultes, enfants,
        statut, net, taxe, verse, cree_le
    ) VALUES (
        1, 'Rasoa Miora', 'rasoa@exemple.mg',
        '2027-01-15', '2027-01-18', 2, 0,
        'ANNULEE', 300000, 0, 100000, '2026-12-18'
    )
");

// Fermeture du 20 au 23 janvier.
$db->exec("
    INSERT INTO fermeture (
        id_bungalow, debut, fin, motif
    ) VALUES (
        1, '2027-01-20', '2027-01-23', 'Entretien'
    )
");

$disponibilite = new Disponibilite($db);

$tests = [
    [
        'Réservation confirmée : chevauchement',
        '2027-01-11',
        '2027-01-14',
        false
    ],
    [
        'Réservation annulée : aucun blocage',
        '2027-01-15',
        '2027-01-18',
        true
    ],
    [
        'Fermeture : chevauchement',
        '2027-01-21',
        '2027-01-25',
        false
    ],
    [
        'Arrivée le jour du départ : autorisée',
        '2027-01-12',
        '2027-01-15',
        true
    ],
    [
        'Départ le jour de l arrivée : autorisé',
        '2027-01-07',
        '2027-01-10',
        true
    ],
    [
        'Séjour sans aucun chevauchement',
        '2027-01-25',
        '2027-01-28',
        true
    ],
];

$reussis = 0;

foreach ($tests as [$nom, $arrivee, $depart, $attendu]) {
    $obtenu = $disponibilite->estDisponible(
        1,
        $arrivee,
        $depart
    );

    $ok = $obtenu === $attendu;

    echo ($ok ? '[OK] ' : '[ECHEC] ') . $nom . PHP_EOL;

    if ($ok) {
        $reussis++;
    }
}

echo PHP_EOL;
echo "$reussis / " . count($tests) . " tests réussis." . PHP_EOL;

if ($reussis !== count($tests)) {
    exit(1);
}

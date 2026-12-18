<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Tarification;

$tests = [
    // Basse saison
    ['2027-02-01', '2027-02-03', 1],

    // Moyenne saison
    ['2027-05-01', '2027-05-05', 1],

    // Haute saison
    ['2027-07-15', '2027-07-17', 3],
    ['2027-09-14', '2027-09-17', 3],

    // Noël et Nouvel An
    ['2027-12-24', '2027-12-27', 5],
    ['2027-12-20', '2027-12-25', 5],
    ['2026-12-30', '2027-01-02', 5],

    // Séjour qui traverse plusieurs saisons
    ['2027-07-13', '2027-07-16', 3],

    // Départ le 24 décembre : la nuit du 24 n'est pas incluse
    ['2027-12-20', '2027-12-24', 1],
];

$reussis = 0;

foreach ($tests as [$arrivee, $depart, $attendu]) {
    $obtenu = Tarification::dureeMinimale($arrivee, $depart);

    $ok = $obtenu === $attendu;

    echo ($ok ? '[OK] ' : '[ECHEC] ')
        . "$arrivee au $depart : attendu $attendu nuits, obtenu $obtenu nuits"
        . PHP_EOL;

    if ($ok) {
        $reussis++;
    }
}

echo PHP_EOL . "$reussis / " . count($tests) . " tests réussis." . PHP_EOL;

if ($reussis !== count($tests)) {
    exit(1);
}

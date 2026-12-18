<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Tarification;

$tests = [
    // Haute saison
    ['2027-07-15', 150],
    ['2027-08-01', 150],
    ['2027-09-15', 150],
    ['2027-12-15', 150],
    ['2027-12-31', 150],
    ['2027-01-01', 150],
    ['2027-01-05', 150],

    // Moyenne saison
    ['2027-05-01', 120],
    ['2027-06-15', 120],
    ['2027-07-14', 120],
    ['2027-09-16', 120],
    ['2027-10-15', 120],
    ['2027-11-30', 120],

    // Basse saison
    ['2027-01-06', 100],
    ['2027-02-15', 100],
    ['2027-04-30', 100],
    ['2027-12-01', 100],
    ['2027-12-14', 100],
];

$reussis = 0;

foreach ($tests as [$date, $attendu]) {
    $obtenu = Tarification::pourcentageSaison($date);

    $ok = $obtenu === $attendu;

    echo ($ok ? '[OK] ' : '[ECHEC] ')
        . "$date : attendu $attendu %, obtenu $obtenu %"
        . PHP_EOL;

    if ($ok) {
        $reussis++;
    }
}

echo PHP_EOL;
echo "$reussis / " . count($tests) . " tests réussis."
    . PHP_EOL;

if ($reussis !== count($tests)) {
    exit(1);
}

<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Tarification;

$prixBase = 100000;

$tests = [
    // Basse saison
    ['2027-02-01', 100000], // Lundi
    ['2027-02-05', 120000], // Vendredi
    ['2027-02-06', 120000], // Samedi
    ['2027-02-07', 100000], // Dimanche

    // Haute saison
    ['2027-07-15', 150000], // Jeudi
    ['2027-07-16', 180000], // Vendredi
    ['2027-07-17', 180000], // Samedi

    // Moyenne saison
    ['2027-05-01', 144000], // Samedi
];

$reussis = 0;

foreach ($tests as [$date, $attendu]) {
    $obtenu = Tarification::prixNuit($prixBase, $date);

    $ok = $obtenu === $attendu;

    echo ($ok ? '[OK] ' : '[ECHEC] ')
        . "$date : attendu $attendu Ar, obtenu $obtenu Ar"
        . PHP_EOL;

    if ($ok) {
        $reussis++;
    }
}

echo PHP_EOL . "$reussis / " . count($tests) . " tests réussis." . PHP_EOL;

if ($reussis !== count($tests)) {
    exit(1);
}
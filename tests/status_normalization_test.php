<?php
require_once __DIR__ . '/../models/Book.php';

$book = new Book();
$etatSamples = ['abime','abimé','mauvais','acceptable','bon','neuf','AbimE','ACCEPTABLE'];
$statutSamples = ['emprunte','emprunté','reserve','reservee','réservé','disponible','perdu','maintenance','Emprunte'];

echo "Testing 'etat' normalization:\n";
foreach ($etatSamples as $s) {
    echo sprintf("%-12s -> %s\n", $s, $book->normalizeEtat($s));
}

echo "\nTesting 'statut' normalization:\n";
foreach ($statutSamples as $s) {
    echo sprintf("%-12s -> %s\n", $s, $book->normalizeStatut($s));
}

?>
<?php
$path = __DIR__ . '/migrations/2025-12-11-standardize-exemplaire-enums.sql';
$data = file_get_contents($path);
$lines = preg_split('/;\s*(\r\n|\n|$)/', $data);

echo "Lines count: " . count($lines) . "\n";
foreach ($lines as $i => $stmt) {
    $trim = trim($stmt);
    echo "[$i] => '" . substr($trim, 0, 200) . "'\n";
}

exit(0);

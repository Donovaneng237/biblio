<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../utils/Session.php';

$db = Database::getInstance();
$bookModel = new Book();
Session::start();

echo "Running getExemplaires normalization test...\n";

// Create a temp admin user
$dummyPassword = password_hash('password', PASSWORD_BCRYPT);
$uemail = 'testadmin_' . uniqid() . '@example.com';
$testUserId = $db->insert("INSERT INTO users (uuid, nom, prenom, email, password, role) VALUES (?, ?, ?, ?, ?, ?)", [uniqid('TMP_'), 'Norm', 'Tester', $uemail, $dummyPassword, 'admin']);
Session::setUser(['id' => $testUserId, 'uuid' => uniqid(), 'nom' => 'Norm', 'prenom' => 'Tester', 'email' => $uemail, 'role' => 'admin', 'filiere_departement' => null]);

// Create a temporary book
$bookId = $db->insert("INSERT INTO livres (titre, auteur, category_id, isbn, description, image_couverture) VALUES (?, ?, ?, ?, ?, ?)",
    [ 'Normalization Test Book', 'Test Author', 1, 'TEST-ISBN-NORM', 'Test Description', 'default-book.jpg']);
if (!$bookId) { echo "Failed to create test book\n"; exit(1); }

// Insert an exemplaire with legacy statut 'emprunte'
$codeBar = uniqid('TEST-NORM-');
$exId = $db->insert("INSERT INTO exemplaires (livre_id, code_barre, etat, statut, localisation) VALUES (?, ?, ?, ?, ?)",
    [ $bookId, $codeBar, 'bon', 'emprunte', 'Bibliothèque Principale' ]);
if (!$exId) { echo "Failed to create test exemplaire with legacy statut\n"; exit(1); }

// Get exemplaires and verify normalization
$exs = $bookModel->getExemplaires($bookId, true);
$found = false;
foreach ($exs as $e) {
    if ($e['id'] == $exId) {
        $found = true;
        if ($e['statut'] !== 'emprunté') {
            echo "ERROR: Expected statut to be normalized to 'emprunté' but got '{$e['statut']}'\n";
            exit(1);
        }
        break;
    }
}

if (!$found) { echo "ERROR: Created exemplaire not returned\n"; exit(1); }

// Cleanup
$db->delete("DELETE FROM exemplaires WHERE id = ?", [$exId]);
$db->delete("DELETE FROM livres WHERE id = ?", [$bookId]);
$db->delete("DELETE FROM users WHERE id = ?", [$testUserId]);

echo "getExemplaires normalization test passed.\n";
exit(0);
?>

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../utils/Session.php';

$db = Database::getInstance();
$bookModel = new Book();
// Ensure a session user exists for logBookActivity
Session::start();
$dummyPassword = password_hash('password', PASSWORD_BCRYPT);
$uemail = 'testadmin_' . uniqid() . '@example.com';
$testUserId = $db->insert("INSERT INTO users (uuid, nom, prenom, email, password, role) VALUES (?, ?, ?, ?, ?, ?)", [uniqid('TMP_'), 'TestAdmin', 'User', $uemail, $dummyPassword, 'admin']);
Session::setUser(['id' => $testUserId, 'uuid' => uniqid(), 'nom' => 'TestAdmin', 'prenom' => 'User', 'email' => $uemail, 'role' => 'admin', 'filiere_departement' => null]);

echo "Running soft-delete exemplaires test...\n";

// 1) Create a temporary book
$bookId = $db->insert("INSERT INTO livres (titre, auteur, category_id, isbn, description, image_couverture) VALUES (?, ?, ?, ?, ?, ?)",
    [ 'Test Book SoftDelete', 'Test Author', 1, 'TEST-ISBN-SOFT', 'Test Description', 'default-book.jpg']);
if (!$bookId) { echo "Failed to create test book\n"; exit(1); }

// 2) Add exemplaire
$codeBar = uniqid('TEST-SOFT-');
$exId = $db->insert("INSERT INTO exemplaires (livre_id, code_barre, etat, statut, localisation) VALUES (?, ?, ?, ?, ?)",
    [ $bookId, $codeBar, 'bon', 'disponible', 'Bibliothèque Principale' ]);
if (!$exId) { echo "Failed to create test exemplaire\n"; exit(1); }

// 3) Delete soft
$result = $bookModel->deleteExemplaire($exId);
if (!$result['success']) { echo "deleteExemplaire failed: " . ($result['error'] ?? 'unknown') . "\n"; exit(1); }
echo "Soft delete completed.\n";

// 4) Verify not returned by default getExemplaires
$listDefault = $bookModel->getExemplaires($bookId, false);
$foundDefault = false;
foreach ($listDefault as $e) { if ($e['id'] == $exId) { $foundDefault = true; break; } }
if ($foundDefault) { echo "ERROR: Soft deleted exemplaire is returned in default list\n"; exit(1); }
echo "Default list excludes deleted exemplaire.\n";

// 5) Verify returned with includeDeleted=true
$listWithDeleted = $bookModel->getExemplaires($bookId, true);
$foundDeleted = false; $deletedAt = null;
foreach ($listWithDeleted as $e) { if ($e['id'] == $exId) { $foundDeleted = true; $deletedAt = $e['deleted_at']; break; } }
if (!$foundDeleted) { echo "ERROR: Soft deleted exemplaire not found when includeDeleted=true\n"; exit(1); }
echo "Include deleted list shows the deleted exemplaire (deleted_at: $deletedAt).\n";

// 6) Restore
$res = $bookModel->restoreExemplaire($exId);
if (!$res['success']) { echo "ERROR: restoreExemplaire failed: " . ($res['error'] ?? 'unknown') . "\n"; exit(1); }
echo "Restore completed.\n";

// 7) Verify visible again in default list
$listDefaultAfter = $bookModel->getExemplaires($bookId, false);
$foundAfter = false;
foreach ($listDefaultAfter as $e) { if ($e['id'] == $exId) { $foundAfter = true; break; } }
if (!$foundAfter) { echo "ERROR: Restored exemplaire still not visible in default list\n"; exit(1); }
echo "Restored exemplaire visible in default list.\n";

// Cleanup
// Cleanup using model methods where possible (soft delete + book deletion handled by Book::delete)
$bookModel->delete($bookId);


echo "Soft delete test passed.\n";
// cleanup test user
$db->delete("DELETE FROM users WHERE id = ?", [$testUserId]);
exit(0);

?>

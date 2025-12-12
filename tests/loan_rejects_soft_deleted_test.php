<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Loan.php';
require_once __DIR__ . '/../models/User.php';

$db = Database::getInstance();
$bookModel = new Book();
$loanModel = new Loan();
$userModel = new User();

echo "Running Loan reject soft-deleted exemplaire test...\n";

// 1) Create an etudiant user
// UUID must be 5..15 chars after sanitization; create a compact one
// Generate short unique UUID
$studentData = [
    'uuid' => 'TSTSTU' . mt_rand(10000, 99999),
    'nom' => 'Test',
    'prenom' => 'Student',
    'email' => 'test_student_' . uniqid() . '@example.org',
    'password' => 'password123',
    'role' => 'etudiant',
    'filiere_departement' => 'Test-Filiere'
];
$studentCreate = $userModel->create($studentData);
if (!$studentCreate['success']) { echo "Failed to create student: "; print_r($studentCreate); echo "\n"; exit(1); }
$studentId = $studentCreate['user_id'];

// 2) Create an admin user to perform the validation
$adminData = [
    'uuid' => 'TSTADM' . mt_rand(10000, 99999),
    'nom' => 'Test',
    'prenom' => 'Admin',
    'email' => 'test_admin_' . uniqid() . '@example.org',
    'password' => 'password123',
    'role' => 'admin',
    'filiere_departement' => 'Admin'
];
$adminCreate = $userModel->create($adminData);
if (!$adminCreate['success']) { echo "Failed to create admin: "; print_r($adminCreate); echo "\n"; exit(1); }
$adminId = $adminCreate['user_id'];

// 3) Create a book and an exemplaire
$bookId = $db->insert("INSERT INTO livres (titre, auteur, category_id, isbn, description, image_couverture) VALUES (?, ?, ?, ?, ?, ?)",
    [ 'Loan Test Book', 'Test Author', 1, 'TEST-ISBN-LOAN', 'Loan Test Description', 'default-book.jpg']);
if (!$bookId) { echo "Failed to create test book\n"; exit(1); }

$randBarcode = 'IUC' . rand(100000, 999999);
$addRes = $bookModel->addExemplaire($bookId, ['code_barre' => $randBarcode, 'etat' => 'bon', 'localisation' => 'Bibliothèque Principale']);
if (!$addRes['success']) { echo "Failed to add exemplaire: " . ($addRes['error'] ?? 'unknown') . "\n"; exit(1); }
$exId = $addRes['exemplaire_id'];

// 4) Soft-delete the exemplaire using model
$delRes = $bookModel->deleteExemplaire($exId);
if (!$delRes['success']) { echo "Failed to soft-delete exemplaire: " . ($delRes['error'] ?? 'unknown') . "\n"; exit(1); }
echo "Exemplaire soft-deleted.\n";

// 5) Try to validate a loan: should fail because exemplaire is deleted
$res = $loanModel->validateLoan($studentData['uuid'], $randBarcode, $adminId);
if ($res['success']) { echo "ERROR: Loan was validated against a soft-deleted exemplaire\n"; exit(1); }
echo "Loan validation correctly failed against deleted exemplaire (message: " . ($res['error'] ?? 'none') . ").\n";

// 6) Restore exemplaire, and retry: should succeed
$restoreRes = $bookModel->restoreExemplaire($exId);
if (!$restoreRes['success']) { echo "Failed to restore exemplaire: " . ($restoreRes['error'] ?? 'unknown') . "\n"; exit(1); }
echo "Exemplaire restored.\n";

$res2 = $loanModel->validateLoan($studentData['uuid'], $randBarcode, $adminId);
if (!$res2['success']) { echo "ERROR: Loan validation failed after restoring: " . ($res2['error'] ?? 'unknown') . "\n"; exit(1); }
echo "Loan validated after restore (loan id: " . ($res2['loan_id'] ?? 'unknown') . ").\n";

// Cleanup
if (isset($res2['loan_id'])) {
    $db->delete("DELETE FROM emprunts WHERE id = ?", [$res2['loan_id']]);
}

$bookModel->delete($bookId);
$userModel->delete($studentId);
$userModel->delete($adminId);

echo "Loan reject soft-delete test passed.\n";
exit(0);

?>

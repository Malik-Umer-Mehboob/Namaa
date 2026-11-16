<?php
/**
 * Changes the super admin's sign-in email and password (run from the command line only):
 *   C:\xampp\php\php.exe C:\xampp\htdocs\Pos\tools\set_superadmin.php new@email.com "NewPassword"
 * The first super admin account is updated; the old email stops working at once.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

[$script, $email, $password] = $argv + [null, '', ''];
$email = strtolower(trim((string) $email));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 8) {
    fwrite(STDERR, "Usage: php tools/set_superadmin.php new@email.com \"NewPassword\" (password at least 8 characters)\n");
    exit(1);
}
$pdo = \App\Core\Database::pdo();
$id = (int) $pdo->query('SELECT id FROM super_admins ORDER BY id LIMIT 1')->fetchColumn();
if ($id === 0) {
    fwrite(STDERR, "No super admin account found.\n");
    exit(1);
}
$pdo->prepare('UPDATE super_admins SET email = ?, password_hash = ?, must_change_password = 0, updated_at = NOW() WHERE id = ?')
    ->execute([$email, password_hash((string) $password, PASSWORD_DEFAULT), $id]);
echo "Super admin updated: $email\n";

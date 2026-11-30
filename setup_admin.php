<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/services/LogService.php';
require_once __DIR__ . '/controllers/AuthController.php';

Middleware::guestOnly();

$access = AuthController::isSetupAllowed();
if (!$access['allowed']) {
    Flash::add('warning', $access['reason']);
    redirect('login.php');
}

AuthController::handleSetupAdmin();

$pdo = Database::getConnection();
$adminAccounts = $pdo->query("SELECT id_user, username, nama_lengkap, status FROM users WHERE role = 'admin' ORDER BY id_user ASC")->fetchAll();

render_view('layouts/auth', [
    'pageTitle' => 'Setup Akun Admin',
    'adminAccounts' => $adminAccounts,
    'isReset' => (bool) ($access['is_reset'] ?? false),
    'authView' => 'setup',
]);

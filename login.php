<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/services/LogService.php';
require_once __DIR__ . '/controllers/AuthController.php';

Middleware::guestOnly();
AuthController::handleLogin();

$hasConfiguredAdmin = Auth::hasConfiguredAdmin();

render_view('layouts/auth', [
    'pageTitle' => 'Masuk Sistem',
    'hasConfiguredAdmin' => $hasConfiguredAdmin,
    'authView' => 'login',
]);

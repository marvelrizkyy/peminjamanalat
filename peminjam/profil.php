<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../services/LogService.php';
require_once __DIR__ . '/../controllers/ProfilController.php';

Middleware::requireRole([Auth::ROLE_PEMINJAM]);
ProfilController::handleRequest('peminjam');

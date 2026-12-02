<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';
require_once __DIR__ . '/../services/PeminjamanService.php';
require_once __DIR__ . '/../controllers/PeminjamanOfflineController.php';

Middleware::requireRole([Auth::ROLE_PETUGAS]);
PeminjamanOfflineController::handleRequest();

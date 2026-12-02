<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AlatModel.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../services/PeminjamanService.php';
require_once __DIR__ . '/../controllers/PeminjamanController.php';

Middleware::requireRole([Auth::ROLE_PETUGAS]);
PeminjamanController::handleRequest('petugas');

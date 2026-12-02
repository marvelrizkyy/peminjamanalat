<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../models/PengembalianModel.php';
require_once __DIR__ . '/../services/PengembalianService.php';
require_once __DIR__ . '/../controllers/PengembalianController.php';

Middleware::requireRole([Auth::ROLE_PETUGAS]);
PengembalianController::handleRequest('petugas');

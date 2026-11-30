<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/KategoriModel.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';
require_once __DIR__ . '/../models/AlatModel.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../models/PengembalianModel.php';
require_once __DIR__ . '/../services/LogService.php';
require_once __DIR__ . '/../services/PeminjamanService.php';
require_once __DIR__ . '/../services/PengembalianService.php';
require_once __DIR__ . '/../controllers/AlatController.php';

Middleware::requireRole([Auth::ROLE_ADMIN]);
AlatController::handleRequest();

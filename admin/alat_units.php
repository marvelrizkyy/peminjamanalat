<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/AlatModel.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';
require_once __DIR__ . '/../services/LogService.php';
require_once __DIR__ . '/../controllers/AlatUnitController.php';

Middleware::requireRole([Auth::ROLE_ADMIN]);
AlatUnitController::handleRequest();

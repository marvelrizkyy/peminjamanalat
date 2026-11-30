<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/DashboardModel.php';
require_once __DIR__ . '/../controllers/DashboardController.php';

Middleware::requireRole([Auth::ROLE_ADMIN]);
DashboardController::index();

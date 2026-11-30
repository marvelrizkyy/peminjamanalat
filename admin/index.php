<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
Middleware::requireRole([Auth::ROLE_ADMIN]);
redirect('admin/dashboard.php');

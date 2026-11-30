<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/UserModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN], true);

$id = (int) ($_GET['id'] ?? 0);
$user = UserModel::findById($id);
if (!$user) {
    json_response(['ok' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
}

$rel = UserModel::countRelatedTransactions($id);
$recentLoans = UserModel::recentLoansByUser($id, 5);

json_response([
    'ok' => true,
    'user' => $user,
    'relations' => $rel,
    'recent_loans' => $recentLoans,
]);

<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

if (Auth::check() && Auth::refreshFromDatabase()) {
    redirect(Auth::homePathForRole((string) Auth::role()));
}

render_view('welcome');

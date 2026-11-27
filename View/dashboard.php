<?php
// Legacy entry point: send each user to the dashboard for their role.
require_once __DIR__ . '/../Controllers/auth_guard.php';

$user = requireLogin();
redirect(home_for($user["role"]));

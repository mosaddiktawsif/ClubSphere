<?php
require_once __DIR__ . '/Controllers/auth_guard.php';

$user = currentUser();
redirect($user ? home_for($user["role"]) : '/View/login.php');

<?php
require_once __DIR__ . '/Controllers/helpers.php';

// Wipe all session data and issue a brand-new session id (old id is destroyed).
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('/View/login.php');

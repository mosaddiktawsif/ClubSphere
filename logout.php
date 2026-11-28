<?php
require_once __DIR__ . '/Controllers/helpers.php';

// Wipe all session data 
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('/View/login.php');

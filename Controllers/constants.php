<?php


if (!defined('BASE_URL')) {
   
   
    $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $doc  = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    if ($doc !== '' && strpos($root, $doc) === 0) {
        define('BASE_URL', rtrim(substr($root, strlen($doc)), '/'));
    } else {
        define('BASE_URL', '/clubsphere'); // fallback; edit if your folder name differs
    }
}

define('APP_ROOT', str_replace('\\', '/', (string) realpath(__DIR__ . '/..')));
define('UPLOAD_DIR', APP_ROOT . '/uploads/proofs');
define('UPLOAD_URL', BASE_URL . '/uploads/proofs');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);
define('MIN_PASSWORD_LENGTH', 8);
define('ROLES', ['admin', 'moderator', 'captain', 'member']);

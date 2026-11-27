<?php
// Header for public/auth pages (login, register). Set $pageTitle before including.
require_once __DIR__ . '/../../Controllers/helpers.php';
$pageTitle = $pageTitle ?? 'ClubSphere';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> - ClubSphere</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/Assets/css/style.css">
</head>
<body>
<div class="page">
    <div class="logo-bar">ClubSphere</div>

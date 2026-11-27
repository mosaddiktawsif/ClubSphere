<?php
// Page frame for every logged-in page:
//   layout_start('Title', 'activeNavKey');  ... page content ...  layout_end();
require_once __DIR__ . '/../../Controllers/auth_guard.php';

function layout_start(string $title, string $activeNav = ''): void {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($title); ?> - ClubSphere</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/Assets/css/style.css">
</head>
<body>
<div class="page">
    <div class="admin-layout">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <div class="admin-main">
            <?php render_flash(); ?>
    <?php
}

function layout_end(): void {
    ?>
        </div>
    </div>
</div>
</body>
</html>
    <?php
}

/** Colored status badge. */
function status_badge(string $status): string {
    $class = strtolower(str_replace(' ', '-', $status));
    return '<span class="badge ' . e($class) . '">' . e(ucfirst($status)) . '</span>';
}

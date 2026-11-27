<?php
// Moderator actions: verify match results, manage inventory, broadcast announcements.
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../Model/MatchModel.php';
require_once __DIR__ . '/../Model/ScoreSubmission.php';
require_once __DIR__ . '/../Model/Inventory.php';
require_once __DIR__ . '/../Model/Announcement.php';

require_post();
$me = requireRole(['moderator', 'admin']);   // admins may also moderate
csrf_verify();

$db = db();
$action = $_POST["action"] ?? "";

if ($action === 'verify_match') {

    $subs = new ScoreSubmission($db);
    $sub = $subs->getById((int) ($_POST['submission_id'] ?? 0));
    $decision = $_POST['decision'] ?? '';

    if (!$sub || $sub['status'] !== 'pending') {
        flash('error', 'That submission was already processed.');
    } elseif ($decision === 'rejected') {
        $subs->setStatus($sub['id'], 'rejected', $me['id']);
        flash('success', 'Submission rejected. The captain can resubmit.');
    } elseif ($decision === 'approved') {
        // The moderator may correct the scores before finalizing.
        $s1 = $_POST['score1'] ?? '';
        $s2 = $_POST['score2'] ?? '';
        if (!ctype_digit((string) $s1) || !ctype_digit((string) $s2)) {
            flash('error', 'Enter both final scores as whole numbers.');
        } else {
            try {
                (new MatchModel($db))->recordResult((int) $sub['match_id'], (int) $s1, (int) $s2);
                $subs->setStatus($sub['id'], 'approved', $me['id']);
                $subs->rejectOtherPending((int) $sub['match_id'], (int) $sub['id'], $me['id']);
                flash('success', 'Result finalized. The bracket and leaderboard are updated.');
            } catch (InvalidArgumentException $e) {
                flash('error', $e->getMessage());
            }
        }
    } else {
        flash('error', 'Invalid decision.');
    }
    redirect('/View/moderatorDashboard.php');

} elseif ($action === 'add_inventory') {

    $inv = new Inventory($db);
    $name = trim($_POST['item_name'] ?? '');
    $serial = trim($_POST['serial_number'] ?? '');
    $cond = $_POST['condition'] ?? '';
    if ($name === '' || $serial === '' || strlen($name) > 100 || strlen($serial) > 100 || !in_array($cond, Inventory::CONDITIONS, true)) {
        flash('error', 'Enter an item name, a serial number and a valid condition.');
    } elseif ($inv->serialExists($serial)) {
        flash('error', 'An item with that serial number already exists.');
    } else {
        $inv->add($name, $serial, $cond);
        flash('success', 'Equipment added.');
    }
    redirect('/View/moderatorDashboard.php#inventory');

} elseif ($action === 'assign_inventory') {

    $userId = (int) ($_POST['user_id'] ?? 0);
    (new Inventory($db))->assign((int) ($_POST['item_id'] ?? 0), $userId > 0 ? $userId : null);
    flash('success', $userId > 0 ? 'Item assigned.' : 'Item returned to storage.');
    redirect('/View/moderatorDashboard.php#inventory');

} elseif ($action === 'update_condition') {

    $cond = $_POST['condition'] ?? '';
    if (in_array($cond, Inventory::CONDITIONS, true)) {
        (new Inventory($db))->updateCondition((int) ($_POST['item_id'] ?? 0), $cond);
        flash('success', 'Condition updated.');
    } else {
        flash('error', 'Invalid condition.');
    }
    redirect('/View/moderatorDashboard.php#inventory');

} elseif ($action === 'post_announcement') {

    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if ($title === '' || $content === '' || strlen($title) > 150) {
        flash('error', 'Announcements need a title (max 150 chars) and some content.');
    } else {
        (new Announcement($db))->create($title, $content, $me['id']);
        flash('success', 'Announcement broadcast to all members.');
    }
    redirect('/View/moderatorDashboard.php#announcements');

} elseif ($action === 'delete_announcement') {

    (new Announcement($db))->delete((int) ($_POST['announcement_id'] ?? 0));
    flash('success', 'Announcement removed.');
    redirect('/View/moderatorDashboard.php#announcements');
}

redirect('/View/moderatorDashboard.php');

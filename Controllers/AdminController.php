<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/../Model/ClubFund.php';
require_once __DIR__ . '/../Model/Tournament.php';
require_once __DIR__ . '/../Model/MatchModel.php';

require_post();
$admin = requireRole('admin');
csrf_verify();

$db = db();
$action = $_POST["action"] ?? "";
$userId = (int) ($_POST["user_id"] ?? 0);

function valid_role($r) { return in_array($r, ROLES, true); }

if ($action === "approve_user") {

    $role = $_POST["role"] ?? "";
    if (!valid_role($role) || !$userId) {
        flash('error', 'Invalid role or user.');
    } else {
        (new User($db))->approveUser($userId, $role);
        flash('success', 'Member approved.');
    }
    redirect('/View/admin/members.php');

} elseif ($action === "reject_user") {

    (new User($db))->rejectUser($userId);
    flash('success', 'Request rejected.');
    redirect('/View/admin/members.php');

} elseif ($action === "update_role") {

    $role = $_POST["role"] ?? "";
    $users = new User($db);
    $target = $users->findById($userId);
    if (!valid_role($role) || !$target) {
        flash('error', 'Invalid role or user.');
    } elseif ($target["role"] === 'admin' && $role !== 'admin' && $users->countAdmins() <= 1) {
        flash('error', 'You cannot demote the last remaining admin.');
    } else {
        $users->updateRole($userId, $role);
        flash('success', 'Role updated for ' . $target["username"] . '.');
    }
    redirect('/View/admin/members.php');

} elseif ($action === "reset_password") {

    $users = new User($db);
    $target = $users->findById($userId);
    if (!$target) {
        flash('error', 'User not found.');
    } else {
        $temp = bin2hex(random_bytes(5)) . 'A1';   // e.g. 9f3c2a71beA1
        $users->setPassword($userId, $temp);
        flash('success', 'Temporary password for ' . $target["username"] . ': ' . $temp . '  (share it securely; they should change it after logging in).');
    }
    redirect('/View/admin/members.php');

} elseif ($action === "add_transaction") {

    $type = $_POST["type"] ?? "";
    $description = trim($_POST["description"] ?? "");
    $amount = $_POST["amount"] ?? "";
    if (!in_array($type, ['income', 'expense'], true) || $description === '' || strlen($description) > 255
        || !is_numeric($amount) || (float) $amount <= 0 || (float) $amount > 99999999) {
        flash('error', 'Enter a type, a description and an amount greater than zero.');
    } else {
        (new ClubFund($db))->addTransaction($type, $description, round((float) $amount, 2), $admin["id"]);
        flash('success', 'Transaction recorded.');
    }
    redirect('/View/admin/fund.php');

} elseif ($action === "create_tournament") {

    $title = trim($_POST["title"] ?? "");
    $game = trim($_POST["game_type"] ?? "");
    $start = $_POST["start_date"] ?? "";
    $end = $_POST["end_date"] ?? "";
    $prize = $_POST["prize_pool"] ?? "";
    $region = trim($_POST["region"] ?? "");
    $rules = trim($_POST["rules"] ?? "");

    $dateOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end);
    if ($title === '' || $game === '' || $region === '' || strlen($title) > 150 || strlen($game) > 50 || strlen($region) > 50) {
        flash('error', 'Title, game and region are required (and must not be too long).');
    } elseif (!$dateOk || $end < $start) {
        flash('error', 'Please provide valid dates; the end date cannot be before the start date.');
    } elseif (!is_numeric($prize) || (float) $prize < 0) {
        flash('error', 'Prize pool must be zero or more.');
    } else {
        (new Tournament($db))->createTournament($title, $game, $start, $end, round((float) $prize, 2), $region, $rules, $admin["id"]);
        flash('success', 'Tournament created. Teams can now register.');
    }
    redirect('/View/admin/tournaments.php');

} elseif ($action === "update_tournament_status") {

    $status = $_POST["status"] ?? "";
    if (!in_array($status, Tournament::STATUSES, true)) {
        flash('error', 'Invalid status.');
    } else {
        (new Tournament($db))->updateStatus((int) ($_POST["tournament_id"] ?? 0), $status);
        flash('success', 'Tournament status updated.');
    }
    redirect('/View/admin/tournaments.php');

} elseif ($action === "review_registration") {

    $tournaments = new Tournament($db);
    $tid = (int) ($_POST["tournament_id"] ?? 0);
    $status = $_POST["status"] ?? "";
    $matches = new MatchModel($db);
    if (!in_array($status, ['approved', 'rejected'], true)) {
        flash('error', 'Invalid decision.');
    } elseif ($matches->hasBracket($tid)) {
        flash('error', 'The bracket already exists. Registrations are locked.');
    } else {
        $tournaments->setRegistrationStatus((int) ($_POST["registration_id"] ?? 0), $status);
        flash('success', 'Registration ' . $status . '.');
    }
    redirect('/View/admin/tournaments.php?manage=' . $tid);

} elseif ($action === "generate_bracket") {

    $tid = (int) ($_POST["tournament_id"] ?? 0);
    $tournaments = new Tournament($db);
    try {
        if (!$tournaments->getById($tid)) {
            throw new InvalidArgumentException("Tournament not found.");
        }
        $teamIds = $tournaments->getApprovedTeamIds($tid);
        (new MatchModel($db))->generate($tid, $teamIds);
        flash('success', 'Knockout bracket generated with ' . count($teamIds) . ' teams. The tournament is now ongoing.');
    } catch (InvalidArgumentException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/View/admin/tournaments.php?manage=' . $tid);
}

redirect('/View/admin/panel.php');

<?php
// Member-side team actions: apply to a team, leave a team.
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../Model/TeamModel.php';

require_post();
$me = requireRole('member');
csrf_verify();

$teams = new TeamModel(db());
$action = $_POST["action"] ?? "";

if ($action === "apply_team") {
    $teamId = (int) ($_POST["team_id"] ?? 0);

    if (!$teams->getTeamById($teamId)) {
        flash('error', 'That team does not exist.');
    } elseif ($teams->getUserTeam($me["id"])) {
        flash('error', 'You are already on a team. Leave it before applying to another.');
    } elseif ($teams->getApplicationStatus($me["id"], $teamId) === 'pending') {
        flash('error', 'You have already applied to this team.');
    } else {
        // A previously rejected player may re-apply; accepted players are caught above.
        $teams->applyToTeam($me["id"], $teamId);
        flash('success', "Application sent. Waiting for the captain's decision.");
    }
} elseif ($action === "leave_team") {
    $teams->leaveTeam($me["id"]);
    flash('success', 'You left the team.');
}

redirect('/View/teams_list.php');

<?php
// Team captain actions: create team, manage roster, enroll in tournaments, submit score proof.
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../Model/TeamModel.php';
require_once __DIR__ . '/../Model/Tournament.php';
require_once __DIR__ . '/../Model/MatchModel.php';
require_once __DIR__ . '/../Model/ScoreSubmission.php';

require_post();
$me = requireRole('captain');
csrf_verify();

$db = db();
$teams = new TeamModel($db);
$team = $teams->getTeamByCaptain($me["id"]);
$action = $_POST["action"] ?? "";

if ($action === "create_team") {

    $name = trim($_POST["name"] ?? "");
    if ($team) {
        flash('error', 'You already captain a team.');
    } elseif ($name === '' || mb_strlen($name) > 100) {
        flash('error', 'Enter a team name (max 100 characters).');
    } elseif ($teams->nameExists($name)) {
        flash('error', 'A team with that name already exists.');
    } else {
        $teams->createTeam($name, $me["id"]);
        flash('success', 'Team created. Members can now apply to join.');
    }
    redirect('/View/captaindashboard.php');
}

// Everything below needs a team.
if (!$team) {
    flash('error', 'Create your team first.');
    redirect('/View/captaindashboard.php');
}

if ($action === "respond_application") {

    $appId = (int) ($_POST["application_id"] ?? 0);
    $decision = $_POST["decision"] ?? "";
    $app = $teams->getApplication($appId, $team["id"]);

    if (!$app || $app["status"] !== 'pending' || !in_array($decision, ['accepted', 'rejected'], true)) {
        flash('error', 'That application can no longer be processed.');
    } elseif ($decision === 'accepted' && $teams->getUserTeam($app["user_id"])) {
        $teams->respondToApplication($appId, $team["id"], 'rejected');
        flash('error', 'That player already joined another team; the application was closed.');
    } else {
        $teams->respondToApplication($appId, $team["id"], $decision);
        flash('success', 'Application ' . $decision . '.');
    }
    redirect('/View/captaindashboard.php');

} elseif ($action === "remove_member") {

    $teams->removeMember($team["id"], (int) ($_POST["user_id"] ?? 0));
    flash('success', 'Player removed from the roster.');
    redirect('/View/captaindashboard.php');

} elseif ($action === "enroll_tournament") {

    $tid = (int) ($_POST["tournament_id"] ?? 0);
    $tournaments = new Tournament($db);
    $t = $tournaments->getById($tid);

    if (!$t || $t["status"] !== 'upcoming') {
        flash('error', 'That tournament is not open for registration.');
    } elseif ($tournaments->getRegistration($tid, $team["id"])) {
        flash('error', 'Your team is already registered for this tournament.');
    } elseif (count($teams->getMembers($team["id"])) < 1) {
        flash('error', 'Your roster needs at least one accepted player besides you before enrolling.');
    } else {
        $tournaments->registerTeam($tid, $team["id"]);
        flash('success', 'Roster submitted. Waiting for admin approval.');
    }
    redirect('/View/captain_tournaments.php');

} elseif ($action === "withdraw_tournament") {

    $tid = (int) ($_POST["tournament_id"] ?? 0);
    (new Tournament($db))->withdrawRegistration($tid, $team["id"]);
    flash('success', 'Registration withdrawn.');
    redirect('/View/captain_tournaments.php');

} elseif ($action === "submit_score") {

    $matches = new MatchModel($db);
    $subs = new ScoreSubmission($db);
    $matchId = (int) ($_POST["match_id"] ?? 0);
    $mine = $_POST["my_score"] ?? "";
    $theirs = $_POST["opponent_score"] ?? "";

    $match = $matches->getById($matchId);
    $open = array_column($matches->getOpenMatchesForTeam($team["id"]), 'id');

    if (!$match || !in_array($matchId, array_map('intval', $open), true)) {
        flash('error', 'That match is not available for score submission.');
    } elseif (!ctype_digit((string) $mine) || !ctype_digit((string) $theirs) || (int) $mine > 999 || (int) $theirs > 999) {
        flash('error', 'Enter both scores as whole numbers.');
    } elseif ((int) $mine === (int) $theirs) {
        flash('error', 'Knockout matches cannot end in a draw.');
    } elseif ($subs->hasPending($matchId, $team["id"])) {
        flash('error', 'You already have a pending submission for this match.');
    } elseif (!isset($_FILES['screenshot']) || $_FILES['screenshot']['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Please attach a screenshot (PNG or JPG, max 5 MB).');
    } else {
        $file = $_FILES['screenshot'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg'];

        if ($file['size'] > MAX_UPLOAD_BYTES) {
            flash('error', 'The screenshot is larger than 5 MB.');
        } elseif (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
            flash('error', 'Only genuine PNG or JPG images are accepted.');
        } else {
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }
            $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];   // never trust the client filename
            if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
                // Store scores in match orientation (team1 - team2).
                $isTeam1 = (int) $match["team1_id"] === (int) $team["id"];
                $s1 = $isTeam1 ? (int) $mine : (int) $theirs;
                $s2 = $isTeam1 ? (int) $theirs : (int) $mine;
                $subs->create($matchId, $team["id"], $me["id"], $s1, $s2, $name);
                flash('success', 'Proof uploaded. A moderator will review it.');
            } else {
                flash('error', 'Could not save the uploaded file.');
            }
        }
    }
    redirect('/View/captain_scores.php');
}

redirect('/View/captaindashboard.php');

<div align="center">

# 🎮 ClubSphere - Esports Club Management System

  <p><b>A web-based MVC application designed to centralize and manage university esports club activities, including member registration, team formation, tournament tracking, and financial records.</b></p>

  <p>
    <img src="https://img.shields.io/badge/PHP-7.4%2B%20%7C%208.x-777BB4?style=flat-square&logo=php&logoColor=white" />
    <img src="https://img.shields.io/badge/Architecture-MVC-blue?style=flat-square" />
    <img src="https://img.shields.io/badge/Database-MySQL%20%2F%20PDO-4479A1?style=flat-square&logo=mysql&logoColor=white" />
    <img src="https://img.shields.io/badge/Frontend-HTML5%20%7C%20CSS3%20%7C%20JS-E34F26?style=flat-square&logo=html5&logoColor=white" />
    <img src="https://img.shields.io/badge/Course-CSC%203215%3A%20Web%20Technologies-orange?style=flat-square" />
  </p>
</div>

---

## 📖 About The Project

Managing competitive gaming events and club operations on university campuses currently involves a scattered approach utilizing social media, messaging apps, and spreadsheets. **ClubSphere** solves this by providing a unified, role-based platform to handle all esports activities in one place

Built strictly using the **MVC (Model-View-Controller)** architecture, the system cleanly separates database operations (Models) from the user interface (Views) and logic routing (Controllers). This ensures scalable management of teams, events, and club resources, providing a structured environment tailored specifically for university esports communities.

---

## 🏛️ Academic Context & Team Details

* **Institution:** American International University-Bangladesh (AIUB)
* **Faculty:** Faculty of Science and Technology
* **Department:** Department of Computer Science
* **Course:** CSC 3215: Web Technologies
* **Semester:** Summer 2025-26
* **Group No:** 1
* **Section:** F

### Project Team Members
| SL | Student ID | Name | Role |
| :--- | :--- | :--- | :--- |
| 1 | `22-46726-1` | Mosaddik Al Tawsif | Group Leader |
| 2 | `23-51517-1` | MD Tasnim Ul Islam | Member |
| 3 | `22-46057-1` | Rezuanul Islam Fahim | Member |
| 4 | `23-54248-3	`|  ARITRA DEY | Member |

---

## 🛡️ System Features & User Roles

The platform has four roles: **Admin**, **Moderator**, **Team Captain** and **General Member**. New users register as pending members; an admin approves them and assigns the real role.

### 🌐 Common
* Login / logout (session id regenerated on login, brute-force lockout, CSRF protection on every form)
* Register, **change password**, edit profile, delete account (the last admin cannot delete/demote themselves)
* Role-aware dashboard and navigation, announcement board

### 1. 👑 Administrator
* **Membership approval & role assignment**, plus temporary-password reset for members who forgot theirs
* **Financial ledger**: income/expense entries, totals, monthly summary
* **Tournament engine**: create events (game, dates, prize, region, ruleset), approve team registrations, **generate the automated single-elimination bracket** (byes handled automatically), manage status

### 2. 🛡️ Moderator
* **Match result verification**: review screenshot proof, correct the score if needed, approve/reject. Approval finalizes the match, advances the winner, updates W/L stats and crowns the champion when the final ends
* **Inventory tracking**: add equipment, assign to members, update condition
* **Announcement broadcasting** to every dashboard

### 3. ⚔️ Team Captain
* Create a team, **accept/decline join requests**, remove players
* **Enroll the roster** in an upcoming tournament (withdraw while pending)
* **Submit score proof** (scores + PNG/JPG screenshot, validated and stored under random names)

### 4. 👤 General Member
* Gaming profile (preferences, rankings, social links)
* Browse teams, apply to join one, leave a team
* Live tournament details, read-only bracket, team fixtures/results, leaderboard

---

## 🚀 Setup

1. Copy the `clubsphere` folder into your web root (XAMPP: `htdocs/`). The base URL is auto-detected, so any folder name works.
2. In phpMyAdmin run `database.sql`, then (optionally) `clubsphere_test_seed.sql` for demo data. **The seed wipes all data - dev only.**
3. Edit DB credentials in `Controllers/database.php` if needed.
4. Make sure `uploads/proofs/` is writable by the web server.
5. Open `http://localhost/clubsphere/`.

**Demo accounts** (after the seed): `admin1` / `Admin@123`; `moderator1`, `captain1`, `captain2`, `captain3`, `member1`, `member2` / `Member@123`.

### Suggested demo flow
`captain1-3` enroll in *Winter Valorant Cup* -> `admin1` approves them and generates the bracket -> a captain uploads a screenshot on **Submit Score Proof** -> `moderator1` approves -> the bracket and leaderboard update.

---

## 📁 Project Structure

```text
clubsphere/
├── Assets/css/style.css          # Global theme
├── Controllers/
│   ├── AuthController.php        # register / login
│   ├── AdminController.php       # approvals, roles, fund, tournaments, brackets
│   ├── CaptainController.php     # team, roster, enrollment, score proof upload
│   ├── moderatorController.php   # verification, inventory, announcements
│   ├── ProfileController.php     # profile, password, delete account
│   ├── TeamActionController.php  # member apply / leave team
│   ├── auth_guard.php            # DB-backed login + role checks
│   ├── helpers.php               # CSRF, flash messages, escaping, redirects
│   ├── constants.php / database.php
├── Model/
│   ├── User, TeamModel, Tournament, MatchModel, ScoreSubmission,
│   ├── Inventory, Announcement, ClubFund
│   └── BracketPlanner.php        # pure bracket logic
├── View/
│   ├── admin/ (panel, members, fund, tournaments)
│   ├── partials/ (header, footer, layout, sidebar, bracket, widgets)
│   ├── captaindashboard, captain_tournaments, captain_scores
│   ├── moderatorDashboard, memberDashboard, teams_list
│   ├── member_tournaments, tournament_details, edit_profile, login, register
├── uploads/proofs/               # score screenshots (script execution disabled)
├── database.sql                  # full schema (safe to re-run)
└── clubsphere_test_seed.sql      # demo data
```

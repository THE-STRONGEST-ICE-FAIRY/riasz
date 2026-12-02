<?php
require_once __DIR__ . '/auth.php';
requireProgramDirector();
if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">
    <title>Student Requirements Checklist - Program Director</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="Programdistyle.css">
    <style>
        .requirements-page .requirements-summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; margin-bottom: 25px; }
        .requirements-page .page-header { align-items: flex-end; gap: 16px; }
        .requirements-page .page-header h1 { margin: 0; }
        .requirements-page .page-header p { margin: 8px 0 0; color: #66717d; font-size: 13px; }
        .requirements-page .requirements-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 20px; border-bottom: 1px solid #eee; }
        .requirements-page .requirements-toolbar h2 { margin: 0; color: #1e3b99; font-size: 16px; }
        .requirements-page .requirements-controls { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .requirements-page .requirements-controls select,
        .requirements-page .requirements-controls input { min-height: 36px; border: 1px solid #d5dce5; border-radius: 4px; padding: 6px 10px; color: #475365; font: inherit; font-size: 13px; }
        .requirements-page .requirements-controls input { width: min(220px, 100%); }
        .requirements-page .requirements-message { margin: 0 20px 12px; padding: 10px 12px; border: 1px solid #d5dce5; background: #f8fafc; color: #475365; font-size: 13px; }
        .requirements-page .requirements-message--error { border-color: #dfb2af; background: #fff5f4; color: #9c3430; }
        .requirements-page .requirements-table-wrap { padding: 10px; }
        .requirements-page .requirements-student-name { font-weight: 500; }
        .requirements-page .requirements-student-details { display: block; margin-top: 4px; color: #737d89; font-size: 11px; line-height: 1.5; }
        .requirements-page .requirements-status { color: #475365; white-space: nowrap; }
        .requirements-page .requirements-status--error { color: #a4262c; }
        .requirements-page .requirements-status--warning { color: #91620d; }
        .requirements-page .requirements-status--success { color: #216e39; }
        .requirements-page .requirements-notify { border: 1px solid #29429c; border-radius: 3px; padding: 7px 10px; background: #fff; color: #29429c; font: inherit; font-size: 11px; font-weight: 600; cursor: pointer; }
        .requirements-page .requirements-notify:hover:not(:disabled) { background: #29429c; color: #fff; }
        .requirements-page .requirements-notify:disabled { cursor: not-allowed; opacity: .55; }
        @media (max-width: 1050px) {
            .requirements-page .requirements-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .requirements-page.main-content { padding-right: 22px; padding-left: 22px; }
        }
        @media (max-width: 620px) {
            .requirements-page .requirements-summary-grid { grid-template-columns: 1fr; gap: 12px; }
            .requirements-page .page-header { align-items: flex-start; flex-direction: column; }
            .requirements-page .requirements-controls { width: 100%; }
            .requirements-page .requirements-controls select,
            .requirements-page .requirements-controls input { flex: 1 1 100%; width: 100%; }
        }
    </style>
</head>
<body>
    <header class="top-nav">
        <div class="logo-section">
            <div class="logo-rias">RIAS</div>
            <div class="logo-text"><span>Rams</span><span>Internship</span><span>Assessment System</span></div>
        </div>
        <div class="top-nav-right">
            <span class="role-text">PROGRAM DIRECTOR</span>
            <div class="bell-wrapper">
                <svg class="nav-icon" id="bellIcon" viewBox="0 0 24 24">
                    <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                </svg>
                <span id="notifBadge" class="notif-badge" style="display: none;">0</span>
            </div>
            <div class="notification-dropdown" id="notifDropdown">
                <div class="notif-header">Recent Notifications</div>
                <div id="noNotifMsg" style="padding: 15px; font-size: 13px; color: #999; text-align: center;">No new notifications</div>
            </div>
            <!-- Notification Detail Panel -->
            <div class="notif-detail-panel" id="notifDetailPanel" style="display: none;">
                <h4 style="margin-bottom: 15px; color: #1e3b99; font-size: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;">Notification Details</h4>
                <div id="detailBody" style="font-size: 13px; color: #555; line-height: 1.6;"></div>
            </div>
            <details class="profile-menu">
                <summary class="profile-circle" aria-label="Account options"></summary>
                <div class="profile-panel">
                    <a class="logout-menu-item" href="../login/logout.php">Log out</a>
                </div>
            </details>
        </div>
    </header>

     <div class="layout-container">
        <aside class="sidebar" id="sidebar">
            <div class="nav-item" id="menuToggle">
                <svg viewBox="0 0 24 24"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
                <span class="nav-label">Menu</span>
            </div>
            <div class="nav-item" onclick="window.location.href='_index.php'">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span class="nav-label">Home</span>
            </div>
            <div class="nav-item" onclick="window.location.href='master_list.php'">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="nav-label">Master List</span>
            </div>
            <div class="nav-item" onclick="window.location.href='mapping.php'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                <span class="nav-label">Rubrics &amp; Outcomes</span>
            </div>
            <div class="nav-item active" onclick="window.location.href='requirements.php'">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                <span class="nav-label">Progress</span>
            </div>
        </aside>

    <main class="main-content requirements-page">
        <div class="page-header">
            <div>
                <h1 class="huge-date">Student Requirements Checklist</h1>
                <p id="requirementsScope">Loading your assigned programs...</p>
            </div>
            <div class="header-right">
                <button class="btn-action" id="refreshRequirementsBtn" type="button" style="background-color: #29429c; color: white; padding: 8px 16px; border-radius: 4px; font-weight: 500;">
                    Refresh Checklist
                </button>
            </div>
        </div>

        <div class="requirements-summary-grid">
            <div class="panel stat-panel-accent">
                <div class="stat-label">Monthly Attendance Reports</div>
                <div class="stat-main">
                    <span class="stat-number" id="attendance-submitted">—</span>
                    <span class="stat-total">/ <span id="attendance-due">—</span></span>
                </div>
                <div class="stat-subtext" id="attendance-completion">Loading...</div>
            </div>

            <div class="panel stat-panel-accent">
                <div class="stat-label">Monthly Accomplishment Reports</div>
                <div class="stat-main">
                    <span class="stat-number" id="accomplishment-submitted">—</span>
                    <span class="stat-total">/ <span id="accomplishment-due">—</span></span>
                </div>
                <div class="stat-subtext" id="accomplishment-completion">Loading...</div>
            </div>

            <div class="panel stat-panel-accent" style="border-left-color: #27bda1;">
                <div class="stat-label">Final Report + Narrative</div>
                <div class="stat-main">
                    <span class="stat-number" id="final-submitted">—</span>
                    <span class="stat-total">/ <span id="final-due">—</span></span>
                </div>
                <div class="stat-subtext" id="final-completion">Required at internship end</div>
            </div>

            <div class="panel stat-panel-accent" style="border-left-color: #f1b347;">
                <div class="stat-label">Internship Status</div>
                <div class="stat-main">
                    <span class="stat-number" id="student-count">—</span>
                    <span class="stat-total">interns</span>
                </div>
                <div class="stat-subtext" id="status-breakdown">Loading...</div>
            </div>
        </div>

        <section class="panel" aria-labelledby="requirementsHeading">
            <div class="requirements-toolbar">
                <h2 id="requirementsHeading">Student Submissions</h2>
                <div class="requirements-controls">
                    <select id="statusFilter" aria-label="Filter student requirements">
                        <option value="all">All Submissions</option>
                        <option value="attendance">Submitted Attendance</option>
                        <option value="accomplishment">Submitted Accomplishment</option>
                        <option value="final">Complete Final Report + Narrative</option>
                        <option value="incomplete">Incomplete Only</option>
                    </select>
                    <input type="search" id="studentSearch" placeholder="Search students..." aria-label="Search students">
                </div>
            </div>
            <div id="requirementsMessage" class="requirements-message" role="status" aria-live="polite" hidden></div>
            <div class="table-responsive requirements-table-wrap">
                <table class="excel-mapping-table">
                    <thead>
                        <tr>
                            <th style="width: 250px;">Student Name</th>
                            <th>Monthly Attendance</th>
                            <th>Monthly Accomplishment</th>
                            <th>Final Report + Narrative</th>
                            <th>Internship Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="requirements-list">
                        <tr><td colspan="6" style="text-align: center; padding: 24px;">Loading student requirements...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a></div>
        <div class="footer-copy">Copyright © <span id="current-year"></span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>

    <script src="script.js"></script>
    <script src="requirements.js"></script>
    <script src="../login/login-date.js"></script>
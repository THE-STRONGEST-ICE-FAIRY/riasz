<?php
require_once __DIR__ . '/auth.php';
requireExecutiveDirector();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RIAS Executive Director Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="ExecDistyle.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body class="pd-dashboard">
    <header class="top-nav">
        <div class="logo-section">
            <div class="logo-rias">RIAS</div>
            <div class="logo-text"><span>Rams</span><span>Internship</span><span>Assessment System</span></div>
        </div>
        <div class="top-nav-right">
            <span class="role-text">EXECUTIVE DIRECTOR</span>
            <div class="bell-wrapper">
                <button class="bell-button" id="bellIcon" type="button" aria-label="Notifications">
                    <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                    </svg>
                    <span id="notifBadge" class="notif-badge" hidden>0</span>
                </button>
            </div>
            <div class="notification-dropdown" id="notifDropdown">
                <div class="notif-header">Recent Notifications</div>
                <div id="noNotifMsg" class="empty-notifications">No new notifications</div>
            </div>
            <div class="notif-detail-panel" id="notifDetailPanel" hidden>
                <h4>Notification Details</h4>
                <div id="detailBody"></div>
            </div>
            <details class="profile-menu">
                <summary class="profile-circle" id="headerProfile" aria-label="Account options"><span id="headerInitials">ED</span></summary>
                <div class="profile-panel">
                    <a class="logout-menu-item" href="../login/logout.php">Log out</a>
                </div>
            </details>
        </div>
    </header>

    <div class="layout-container">
        <aside class="sidebar" id="sidebar">
            <div class="nav-item" id="menuToggle">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
                <span class="nav-label">Menu</span>
            </div>
            <div class="nav-item active" onclick="window.location.href='_index.php'">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span class="nav-label">Home</span>
            </div>
            <div class="nav-item" onclick="window.location.href='master_list.php'">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="nav-label">Master List</span>
            </div>
            <div class="nav-item" onclick="window.location.href='mapping.php'">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                <span class="nav-label">Mapping</span>
            </div>
            <div class="nav-item" onclick="window.location.href='requirements.php'">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                <span class="nav-label">Progress</span>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header pd-page-header">
                <div class="pd-welcome">
                    <div class="pd-date-line">
                        <div class="huge-date" id="real-time-date"></div>
                        <div class="live-time" id="real-time-clock"></div>
                    </div>
                    <h1 id="dashboardGreeting">Welcome</h1>
                    <p>Here is the latest internship overview across all programs in your school.</p>
                </div>
                <div class="header-links">
                    <span>You previously logged in on <span id="login-date">Loading...</span> ⟲</span>
                    <a href="#" id="last-visited-link" hidden>Go to your last visited page ↩</a>
                </div>
            </div>

            <p class="dashboard-error" id="dashboardError" role="alert" hidden></p>

            <section class="stats-row pd-stats-row" aria-label="School summary">
                <div class="stat-card"><span class="stat-label">School Interns</span><span class="stat-value" id="statInterns">—</span></div>
                <div class="stat-card"><span class="stat-label">Deployed</span><span class="stat-value" id="statDeployed">—</span></div>
                <div class="stat-card"><span class="stat-label">Waiting</span><span class="stat-value" id="statWaiting">—</span></div>
                <div class="stat-card"><span class="stat-label">Rubrics Scored</span><span class="stat-value" id="statAssessed">—</span></div>
            </section>

            <div class="pd-dashboard-grid">
                <section class="panel pd-calendar-panel">
                    <div class="panel-header">
                        <div>
                            <div class="panel-title" id="calendarTitle">Upcoming Internship Events</div>
                            <p class="panel-subtitle" id="calendarSubtitle">Events for your school, programs, and direct notifications</p>
                        </div>
                        <svg class="calendar-heading-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                    </div>
                    <div class="table-responsive">
                        <table class="calendar-table">
                            <thead><tr><th>Date</th><th>Event</th></tr></thead>
                            <tbody id="calendar-events-tbody">
                                <tr><td colspan="2">Loading events...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="panel-footer pd-calendar-footer">
                        <span id="calendarRangeSummary">Showing upcoming events</span>
                        <div class="pd-year-control">
                            <button class="action-btn" id="changeYearBtn" type="button" aria-expanded="false" aria-controls="yearDropdown">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                    <line x1="16" y1="2" x2="16" y2="6"/>
                                    <line x1="8" y1="2" x2="8" y2="6"/>
                                    <line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                Change Academic Year
                            </button>
                            <div class="year-dropdown" id="yearDropdown" hidden>
                                <div class="year-dropdown-title">Set Academic Year</div>
                                <label for="acadStartDate">Start Date</label>
                                <input type="date" id="acadStartDate" class="input-box">
                                <label for="acadEndDate">End Date</label>
                                <input type="date" id="acadEndDate" class="input-box">
                                <p class="year-range-error" id="yearRangeError" role="alert" hidden></p>
                                <div class="pd-year-actions">
                                    <button class="pd-year-clear" id="clearYearBtn" type="button">Clear</button>
                                    <button class="pd-year-apply" id="applyAcadYearBtn" type="button">Apply</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <aside class="panel pd-profile-panel">
                    <div class="panel-header">
                        <div class="panel-title">Executive Director</div>
                    </div>
                    <div class="pd-profile-content">
                        <div class="pd-profile-avatar" id="profileAvatar" aria-hidden="true">ED</div>
                        <h2 id="profileName">Loading profile...</h2>
                        <p class="pd-profile-role">Executive Director</p>
                        <dl>
                            <div><dt>School</dt><dd id="profileSchools">Loading...</dd></div>
                            <div><dt>Programs</dt><dd id="profilePrograms">Loading...</dd></div>
                            <div><dt>Email</dt><dd id="profileEmail">Loading...</dd></div>
                        </dl>
                    </div>
                </aside>
            </div>

            <div class="bottom-grid pd-insights-grid">
                <section class="panel pd-insight-panel">
                    <div class="panel-title">Internship Status</div>
                    <p class="panel-subtitle">Current placement status across your school</p>
                    <div class="pd-status-grid">
                        <div><span class="pd-status-dot deployed"></span><span>Deployed</span><strong id="statusDeployed">—</strong></div>
                        <div><span class="pd-status-dot waiting"></span><span>Waiting</span><strong id="statusWaitingDetail">—</strong></div>
                        <div><span class="pd-status-dot undeployed"></span><span>Undeployed</span><strong id="statusUndeployed">—</strong></div>
                        <div><span class="pd-status-dot unlisted"></span><span>Unlisted</span><strong id="statusUnlisted">—</strong></div>
                    </div>
                </section>
                <section class="panel pd-insight-panel">
                    <div class="panel-title">Assessment Progress</div>
                    <p class="panel-subtitle">Internships with submitted rubric scores</p>
                    <div class="pd-progress-summary">
                        <strong id="assessmentProgress">—</strong>
                        <span id="assessmentCounts">Loading...</span>
                    </div>
                    <div class="pd-progress-track" role="progressbar" aria-label="Assessment completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                        <span id="assessmentProgressBar"></span>
                    </div>
                    <div class="pd-average-grade"><span>Average overall grade</span><strong id="averageGrade">—</strong></div>
                </section>
            </div>
        </main>
    </div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a></div>
        <div class="footer-copy">Copyright © <span id="current-year"></span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>

    <script src="script.js"></script>
    <script src="../login/login-date.js"></script>
</body>
</html>

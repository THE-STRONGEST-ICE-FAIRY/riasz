<?php
require_once __DIR__ . '/auth.php';
requireExecutiveDirector();
$executiveViews = ['overview', 'masterlist', 'rubrics', 'reports', 'profile'];
$executiveView = $_GET['view'] ?? 'overview';
if (!is_string($executiveView) || !in_array($executiveView, $executiveViews, true)) {
    $executiveView = 'overview';
}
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
    <link rel="stylesheet" href="../Programdi/Programdistyle.css">
    <link rel="stylesheet" href="../Programdi/dashboard.css">
    <link rel="stylesheet" href="executive.css">
</head>
<body class="pd-dashboard executive-dashboard" data-view="<?= htmlspecialchars($executiveView, ENT_QUOTES, 'UTF-8') ?>">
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
            <button class="nav-item" id="menuToggle" type="button" aria-expanded="false" aria-controls="sidebar">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
                <span class="nav-label">Menu</span>
            </button>
            <a class="nav-item<?= $executiveView === 'overview' ? ' active' : '' ?>" href="?view=overview" data-view-link="overview"<?= $executiveView === 'overview' ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span class="nav-label">Overview</span>
            </a>
            <a class="nav-item<?= $executiveView === 'masterlist' ? ' active' : '' ?>" href="?view=masterlist" data-view-link="masterlist"<?= $executiveView === 'masterlist' ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16M4 12h16M4 19h16"/><circle cx="2" cy="5" r="1"/><circle cx="2" cy="12" r="1"/><circle cx="2" cy="19" r="1"/></svg>
                <span class="nav-label">Master List</span>
            </a>
            <a class="nav-item<?= $executiveView === 'rubrics' ? ' active' : '' ?>" href="?view=rubrics" data-view-link="rubrics"<?= $executiveView === 'rubrics' ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                <span class="nav-label">Rubrics &amp; Outcomes</span>
            </a>
            <a class="nav-item<?= $executiveView === 'reports' ? ' active' : '' ?>" href="?view=reports" data-view-link="reports"<?= $executiveView === 'reports' ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/></svg>
                <span class="nav-label">Reports</span>
            </a>
            <a class="nav-item<?= $executiveView === 'profile' ? ' active' : '' ?>" href="?view=profile" data-view-link="profile"<?= $executiveView === 'profile' ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                <span class="nav-label">Profile</span>
            </a>
        </aside>

        <main class="main-content">
            <section class="exd-page" data-view-content="overview"<?= $executiveView !== 'overview' ? ' hidden' : '' ?>>
            <div class="page-header pd-page-header">
                <div class="pd-welcome">
                    <div class="pd-date-line">
                        <div class="huge-date" id="real-time-date"></div>
                        <div class="live-time" id="real-time-clock"></div>
                    </div>
                    <h1 id="dashboardGreeting">Executive Director Overview</h1>
                    <p>Read-only monitoring across programs assigned to your school.</p>
                </div>
                <div class="exd-reporting-year">
                    <label for="academicYearFilter">Reporting year</label>
                    <select class="select-box" id="academicYearFilter" aria-label="Reporting academic year">
                        <option value="">Loading years...</option>
                    </select>
                </div>
            </div>

            <p class="dashboard-error" id="dashboardError" role="alert" hidden></p>

            <section class="stats-row pd-stats-row exd-stats-row" aria-label="School-wide summary">
                <div class="stat-card"><span class="stat-label">Programs</span><span class="stat-value" id="statPrograms">—</span></div>
                <div class="stat-card"><span class="stat-label">Program Interns</span><span class="stat-value" id="statInterns">—</span></div>
                <div class="stat-card"><span class="stat-label">Deployed</span><span class="stat-value" id="statDeployed">—</span></div>
                <div class="stat-card"><span class="stat-label">Assessment Progress</span><span class="stat-value" id="statAssessmentProgress">—</span></div>
            </section>

            <div class="pd-dashboard-grid exd-overview-grid">
                <section class="panel exd-program-panel" aria-labelledby="programOverviewTitle">
                    <div class="panel-header">
                        <div>
                            <div class="panel-title" id="programOverviewTitle">Program Overview</div>
                            <p class="panel-subtitle">Deployment and assessment status by program</p>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="calendar-table exd-table">
                            <thead>
                                <tr>
                                    <th scope="col">Program</th>
                                    <th scope="col">Program Director</th>
                                    <th scope="col">Interns</th>
                                    <th scope="col">Deployed</th>
                                    <th scope="col">Assessment</th>
                                    <th scope="col">Average Grade</th>
                                </tr>
                            </thead>
                            <tbody id="programTableBody">
                                <tr><td colspan="6">Loading program data...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="panel-footer exd-panel-footer">
                        <span id="programRangeSummary">Programs within your assigned school scope</span>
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
                            <div><dt>Email</dt><dd id="profileEmail">Loading...</dd></div>
                        </dl>
                    </div>
                </aside>
            </div>

            <div class="bottom-grid pd-insights-grid exd-insights-grid">
                <section class="panel pd-insight-panel">
                    <div class="panel-title">Internship Status</div>
                    <p class="panel-subtitle">Placement status across your programs</p>
                    <div class="pd-status-grid exd-status-grid">
                        <div><span class="exd-status-mark exd-status-mark--deployed" aria-hidden="true"></span><span>Deployed</span><strong id="statusDeployed">—</strong></div>
                        <div><span class="exd-status-mark exd-status-mark--waiting" aria-hidden="true"></span><span>Waiting</span><strong id="statusWaiting">—</strong></div>
                        <div><span class="exd-status-mark exd-status-mark--placement" aria-hidden="true"></span><span>Needs placement</span><strong id="statusNeedsPlacement">—</strong></div>
                        <div><span class="exd-status-mark exd-status-mark--other" aria-hidden="true"></span><span>Completed / other</span><strong id="statusOther">—</strong></div>
                    </div>
                </section>
                <section class="panel pd-insight-panel">
                    <div class="panel-title">Assessment Coverage</div>
                    <p class="panel-subtitle">Internships with recorded rubric scores</p>
                    <div class="pd-progress-summary">
                        <strong id="assessmentProgress">—</strong>
                        <span id="assessmentCounts">Loading...</span>
                    </div>
                    <div class="pd-progress-track" role="progressbar" aria-label="Assessment coverage" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                        <span id="assessmentProgressBar"></span>
                    </div>
                    <div class="pd-average-grade"><span>Average overall grade</span><strong id="averageGrade">—</strong></div>
                </section>
            </div>

            <section class="panel exd-intern-panel" id="internMonitoringPanel" aria-labelledby="internMonitoringTitle">
                <div class="panel-header exd-intern-header">
                    <div>
                        <div class="panel-title" id="internMonitoringTitle">Intern Monitoring</div>
                        <p class="panel-subtitle">Limited placement and assessment status; personal records are not editable here.</p>
                    </div>
                    <div class="exd-intern-filters">
                        <label class="sr-only" for="programFilter">Filter by program</label>
                        <select class="select-box" id="programFilter">
                            <option value="">All programs</option>
                        </select>
                        <label class="sr-only" for="internSearch">Search interns</label>
                        <input class="input-box" id="internSearch" type="search" placeholder="Search interns">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="calendar-table exd-table">
                        <thead>
                            <tr>
                                <th scope="col">Student Intern</th>
                                <th scope="col">Program</th>
                                <th scope="col">Placement Status</th>
                                <th scope="col">Assessment Status</th>
                                <th scope="col">Reporting Year</th>
                            </tr>
                        </thead>
                        <tbody id="internTableBody">
                            <tr><td colspan="5">Loading intern status...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="panel-footer exd-panel-footer">
                    <span id="internRangeSummary">Loading intern records...</span>
                    <span>Historical years include interns with a placement record for that year.</span>
                </div>
            </section>
            </section>

            <section class="exd-page" data-view-content="masterlist"<?= $executiveView !== 'masterlist' ? ' hidden' : '' ?>>
                <div class="page-header exd-masterlist-page-header">
                    <div class="date-container">
                        <div class="huge-date">Master List</div>
                    </div>
                    <div class="exd-masterlist-header-right">
                        <div class="header-links">
                            <span>You previously logged in on <span id="login-date">Loading...</span> ⟲</span>
                            <a href="?view=overview" id="last-visited-link" hidden>Go to your last visited page ↩</a>
                        </div>
                        <div class="exd-masterlist-year">
                            <label for="masterListYearFilter">Reporting year</label>
                            <select class="select-box" id="masterListYearFilter" aria-label="Master list reporting year">
                                <option value="">Loading years...</option>
                            </select>
                        </div>
                    </div>
                </div>
                <p class="dashboard-error" id="masterListError" role="alert" hidden></p>
                <section class="panel exd-masterlist-panel">
                    <div class="panel-header exd-masterlist-panel-header">
                        <div class="panel-title">Master List Directory</div>
                        <div class="search-filter-container exd-masterlist-controls">
                            <div class="search-box">
                                <svg class="search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                <label class="sr-only" for="masterInternSearch">Search directory</label>
                                <input class="search-input" id="masterInternSearch" type="search" placeholder="Search directory...">
                            </div>
                            <button class="filter-btn" id="masterInternSort" type="button" aria-label="Sort interns by name">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                                <span id="masterInternSortLabel">Filter</span>
                            </button>
                            <label class="sr-only" for="masterProgramFilter">Filter by program</label>
                            <select class="select-box" id="masterProgramFilter"><option value="">All programs</option></select>
                        </div>
                        <div class="tabs-container exd-masterlist-tabs">
                            <div class="list-tab active" aria-current="page">Student Intern</div>
                        </div>
                    </div>
                    <div class="tab-content active table-responsive">
                        <table class="master-table exd-master-table">
                            <thead><tr><th scope="col">Name</th><th scope="col">Program</th><th scope="col">Placement Status</th><th scope="col">Assessment Status</th><th scope="col">Reporting Year</th><th scope="col">Info</th></tr></thead>
                            <tbody id="masterInternTableBody"><tr><td colspan="6">Loading assigned interns...</td></tr></tbody>
                        </table>
                    </div>
                    <div class="panel-footer exd-panel-footer">
                        <span id="masterInternRangeSummary">Loading intern records...</span>
                        <span>Read-only directory for programs in your assigned school scope.</span>
                    </div>
                </section>
            </section>

            <section class="exd-page" data-view-content="rubrics"<?= $executiveView !== 'rubrics' ? ' hidden' : '' ?>>
                <div class="page-header pd-page-header">
                    <div class="pd-welcome">
                        <h1>Rubrics &amp; Outcomes</h1>
                        <p>View the current outcomes and assessment mappings for programs in your school.</p>
                    </div>
                    <div class="exd-reporting-year">
                        <label for="rubricProgramFilter">Program</label>
                        <select class="select-box" id="rubricProgramFilter" aria-label="Select program outcomes">
                            <option value="">Loading programs...</option>
                        </select>
                    </div>
                </div>
                <p class="dashboard-error" id="rubricsError" role="alert" hidden></p>
                <section class="panel exd-rubric-panel">
                    <div class="panel-header">
                        <div><div class="panel-title" id="rubricProgramTitle">Program outcomes</div><p class="panel-subtitle" id="rubricVersionSummary">Read-only current versions</p></div>
                    </div>
                    <div class="exd-rubric-grid">
                        <section class="exd-rubric-section" aria-labelledby="studentOutcomesTitle">
                            <h2 id="studentOutcomesTitle">Student Outcomes</h2>
                            <ol id="studentOutcomeList" class="exd-outcome-list"><li>Loading outcomes...</li></ol>
                        </section>
                        <section class="exd-rubric-section" aria-labelledby="courseOutcomesTitle">
                            <h2 id="courseOutcomesTitle">Course Outcomes &amp; Assessment Criteria</h2>
                            <div id="courseOutcomeList" class="exd-course-outcomes"><p>Loading outcomes...</p></div>
                        </section>
                    </div>
                </section>
            </section>

            <section class="exd-page" data-view-content="reports"<?= $executiveView !== 'reports' ? ' hidden' : '' ?>>
                <div class="page-header pd-page-header">
                    <div class="pd-welcome">
                        <h1>School Reports</h1>
                        <p>Read-only deployment and assessment summaries across your programs, including archived academic years.</p>
                    </div>
                    <div class="exd-reporting-year">
                        <label for="reportsYearFilter">Reporting year</label>
                        <select class="select-box" id="reportsYearFilter" aria-label="Report academic year">
                            <option value="">Loading years...</option>
                        </select>
                    </div>
                </div>
                <p class="dashboard-error" id="reportsError" role="alert" hidden></p>
                <section class="stats-row pd-stats-row exd-stats-row" aria-label="Report summary">
                    <div class="stat-card"><span class="stat-label">Programs</span><span class="stat-value" id="reportProgramCount">—</span></div>
                    <div class="stat-card"><span class="stat-label">Program Interns</span><span class="stat-value" id="reportInternCount">—</span></div>
                    <div class="stat-card"><span class="stat-label">Deployed</span><span class="stat-value" id="reportDeployedCount">—</span></div>
                    <div class="stat-card"><span class="stat-label">Assessment Coverage</span><span class="stat-value" id="reportAssessmentCoverage">—</span></div>
                </section>
                <section class="panel">
                    <div class="panel-header"><div><div class="panel-title">Program Performance Summary</div><p class="panel-subtitle">Deployment, assessment completion, and available grade averages by program.</p></div></div>
                    <div class="table-responsive">
                        <table class="calendar-table exd-table">
                            <thead><tr><th scope="col">Program</th><th scope="col">Interns</th><th scope="col">Deployed</th><th scope="col">Assessment Coverage</th><th scope="col">Average Grade</th></tr></thead>
                            <tbody id="reportProgramTableBody"><tr><td colspan="5">Loading report data...</td></tr></tbody>
                        </table>
                    </div>
                    <div class="panel-footer exd-panel-footer"><span id="reportRangeSummary">School-scoped report</span><span>Individual assessment records are not exposed in this report.</span></div>
                </section>
            </section>

            <section class="exd-page" data-view-content="profile"<?= $executiveView !== 'profile' ? ' hidden' : '' ?>>
                <div class="page-header pd-page-header">
                    <div class="pd-welcome"><h1>Executive Director Profile</h1><p>Account information and assigned school scope.</p></div>
                </div>
                <p class="dashboard-error" id="profileError" role="alert" hidden></p>
                <section class="panel exd-profile-page">
                    <div class="pd-profile-content">
                        <div class="pd-profile-avatar" id="profilePageAvatar" aria-hidden="true">ED</div>
                        <h2 id="profilePageName">Loading profile...</h2>
                        <p class="pd-profile-role">Executive Director</p>
                        <dl>
                            <div><dt>School</dt><dd id="profilePageSchools">Loading...</dd></div>
                            <div><dt>Email</dt><dd id="profilePageEmail">Loading...</dd></div>
                        </dl>
                    </div>
                </section>
            </section>
        </main>
    </div>

    <div class="modal-overlay exd-master-info-overlay" id="masterInfoModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="masterInfoTitle">
        <div class="task-modal exd-master-info-modal">
            <button class="modal-close" id="masterInfoClose" type="button" aria-label="Close intern information">&times;</button>
            <h2 id="masterInfoTitle">Intern Information</h2>
            <p class="exd-master-info-subtitle">Read-only placement and assessment details.</p>
            <dl class="exd-master-info-grid">
                <div><dt>Name</dt><dd id="masterInfoName">—</dd></div>
                <div><dt>Student ID</dt><dd id="masterInfoStudentId">—</dd></div>
                <div><dt>Program</dt><dd id="masterInfoProgram">—</dd></div>
                <div><dt>Placement Status</dt><dd id="masterInfoPlacement">—</dd></div>
                <div><dt>Assessment Status</dt><dd id="masterInfoAssessment">—</dd></div>
                <div><dt>Reporting Year</dt><dd id="masterInfoYear">—</dd></div>
            </dl>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a></div>
        <div class="footer-copy">Copyright © <span id="current-year"></span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>

    <script src="../login/login-date.js"></script>
    <script src="dashboard.js"></script>
</body>
</html>

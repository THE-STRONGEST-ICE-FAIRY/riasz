<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RIAS Internship Officer Dashboard</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="adminstyle.css">
    <link rel="stylesheet" href="admin_app.css">
</head>
<body>

    <header class="top-nav">
        <div class="logo-section">
            <div class="logo-rias">RIAS</div>
            <div class="logo-text"><span>Rams</span><span>Internship</span><span>Assessment System</span></div>
        </div>
        <div class="top-nav-right">
            <span class="role-text">ADMINISTRATOR</span>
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
            <div class="nav-item active" onclick="window.location.href='_index.php'">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span class="nav-label">Home</span>
            </div>
            <div class="nav-item" onclick="window.location.href='master_list.php'">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="nav-label">Master List</span>
            </div>
            <div class="nav-item" onclick="window.location.href='database.php'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                <span class="nav-label">Database</span>
            </div>
            <div class="nav-item" onclick="window.location.href='log_activity.php'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                <span class="nav-label">Log Activity</span>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <div class="date-container">
                    <div class="huge-date" id="real-time-date">03/12/2025</div>
                    <div class="live-time" id="real-time-clock"></div>
                </div>
                <div class="header-links" style="display: flex; align-items: center; gap: 20px;">
                    <div>
                        <span>You previously logged in on <span id="login-date">Loading...</span> ⟲</span>
                        <a href="#" id="last-visited-link" style="display: block; margin-top: 3px;">Go to your last visited page: Master List ↩</a>
                    </div>
                    
                    <!-- Scope Management (Moved to Upper Right as per spec) -->
                    <span class="action-btn" id="changeYearBtn" style="position: relative; display: flex; align-items: center; gap: 8px; cursor: pointer; padding: 10px 15px; border-radius: 6px; background: #fff; border: 1px solid #eaeaea; font-weight: bold; color: #1e3b99; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                        <svg style="width: 16px; height: 16px; stroke: #1e3b99; fill: none; stroke-width: 2;" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        AY: <b id="display-acad-year">2024-2025</b> ▾
                        <div class="year-dropdown" id="yearDropdown">
                            <div style="margin-bottom: 10px; font-weight: bold; color: #333; font-size: 14px;">Set Academic Year</div>
                            <div style="margin-bottom: 10px;">
                                <label style="font-size: 11px; color: #666; display: block; margin-bottom: 3px;">Start Date</label>
                                <input type="date" id="acadStartDate" class="input-box" style="padding: 6px 10px;">
                            </div>
                            <div style="margin-bottom: 10px;">
                                <label style="font-size: 11px; color: #666; display: block; margin-bottom: 3px;">End Date</label>
                                <input type="date" id="acadEndDate" class="input-box" style="padding: 6px 10px;">
                            </div>
                            <button id="applyAcadYearBtn" class="add-btn" style="width: 100%; color: #1e3b99; font-weight: bold;">Apply</button>
                        </div>
                    </span>
                </div>
            </div>

            <div class="be-admin">
<section id="dashboard" class="active">
            <div class="page-head"><h1>Dashboard Overview</h1><button class="btn btn-outline" type="button" onclick="loadAdminDashboard()">Refresh</button></div>
            <p class="system-muted">A live summary of RIAS records and recent system activity.</p>
            <div class="stats-grid admin-overview-grid">
                <div class="stat-card"><p class="stat-label">Active users</p><h3 class="stat-value" id="dashUsers">—</h3><p class="stat-sub">Non-archived accounts</p></div>
                <div class="stat-card"><p class="stat-label">Interns</p><h3 class="stat-value" id="dashInterns">—</h3><p class="stat-sub">Registered intern profiles</p></div>
                <div class="stat-card"><p class="stat-label">Active internships</p><h3 class="stat-value" id="dashInternships">—</h3><p class="stat-sub">No end date or end date not passed</p></div>
                <div class="stat-card"><p class="stat-label">Schools / Programs</p><h3 class="stat-value" id="dashSchoolsPrograms">—</h3><p class="stat-sub">Configured academic structure</p></div>
                <div class="stat-card"><p class="stat-label">Archived users</p><h3 class="stat-value" id="dashArchived">—</h3><p class="stat-sub">Accounts retained in the system</p></div>
            </div>
            <div class="dash-grid admin-dash-panels">
                <div class="panel"><div class="panel-head"><h3>Users by role</h3></div><div id="dashRoles" class="admin-data-list">Loading…</div></div>
                <div class="panel"><div class="panel-head"><h3>Recently created accounts</h3><button class="btn btn-outline btn-sm" type="button" onclick="showPage('masterlist')">Open Masterlist</button></div><div id="dashRecentUsers" class="admin-data-list">Loading…</div></div>
            </div>
            <div class="panel"><div class="panel-head"><h3>Recent activity</h3><button class="btn btn-outline btn-sm" type="button" onclick="showPage('log-activity')">View all activity</button></div><div id="dashRecentLogs" class="admin-data-list">Loading…</div></div>
        </section>
            </div>
        </main>
    </div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a></div>
        <div class="footer-copy">Copyright © <span id="current-year"></span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>

    <!-- Load Chart.js for Pie Graph & SheetJS for parsing CSV/Excel -->
    <script src="adminscript.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="../../backend/admin/datatable.js"></script>
    <script src="admin_app.js"></script>
<script src="../login/login-date.js"></script>
    <script src="../rias-header.js"></script>
</body>
</html>
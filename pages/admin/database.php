<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database - Admin Dashboard</title>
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
            <span class="role-text">ADMIN</span>
            <div class="bell-wrapper">
                <svg class="nav-icon" id="bellIcon" viewBox="0 0 24 24"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
                <span id="notifBadge" class="notif-badge" style="display: none;">0</span>
            </div>
            <div class="notification-dropdown" id="notifDropdown">
                <div class="notif-header">Recent Notifications</div>
                <div id="noNotifMsg" style="padding: 15px; font-size: 13px; color: #999; text-align: center;">No new notifications</div>
            </div>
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
            <div class="nav-item active" onclick="window.location.href='database.php'">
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
                    <div class="huge-date">Database &amp; System</div>
                </div>
            </div>

            <div class="be-admin">
<section id="database" class="active">
            <div class="page-head"><h1>System &amp; Data Maintenance</h1><button class="btn btn-outline" type="button" onclick="loadSystemOverview()">Refresh overview</button></div>
            <div class="system-card-grid">
                <article class="panel system-card"><div class="panel-head"><h3>Database backup</h3><i data-lucide="download"></i></div><p>Generate and download a complete SQL backup of the current database, including table structures and records.</p><button class="btn btn-primary" id="downloadBackupBtn" type="button" onclick="downloadDatabaseBackup()">Download SQL backup</button><p class="system-muted" id="backupStatus">A backup is generated when requested; no backup history is stored.</p></article>
                <article class="panel system-card"><div class="panel-head"><h3>Housekeeping</h3><i data-lucide="trash-2"></i></div><p>Preview expired password resets, expired one-time passwords, and rate-limit entries older than 30 days before removing them.</p><button class="btn btn-outline" type="button" onclick="previewSystemCleanup()">Preview cleanup</button><div id="cleanupPreview" class="system-result"></div></article>
                <article class="panel system-card"><div class="panel-head"><h3>Account security</h3><i data-lucide="shield-check"></i></div><p>Revoke all outstanding password-reset links or clear stored rate-limit entries. These actions cannot be undone.</p><div class="system-button-row"><button class="btn btn-outline" type="button" onclick="revokeResetLinks()">Revoke reset links</button><button class="btn btn-outline" type="button" onclick="clearRateLimits()">Clear rate limits</button></div></article>
            </div>
            <div class="panel system-health-panel"><div class="panel-head"><h3>Data health check</h3><button class="btn btn-outline btn-sm" type="button" onclick="loadDataHealth()">Run checks</button></div><p class="system-muted">Read-only checks for missing role assignments, missing directors, duplicate given IDs, and interns without internship records.</p><div id="dataHealthResults">Run the checks to inspect potential data issues.</div></div>
            <div class="panel"><div class="panel-head"><h3>Database overview</h3><div class="system-muted" id="dbOverviewSummary">Loading…</div></div><div id="dbTableOverview">Loading table information…</div></div>
        </section>
            <div class="panel">
                <div class="panel-head"><h3>Live data viewer</h3><div class="system-muted">First 50 rows of any table. Password, token and code columns are hidden.</div></div>
                <div id="tableViewerTabs" class="tv-tabs">Loading tables…</div>
                <div id="tableViewerBody">Pick a table.</div>
            </div>
            </div>
        </main>
    </div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a></div>
        <div class="footer-copy">Copyright © <span id="current-year"></span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>
    
    <script src="adminscript.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="../../backend/admin/datatable.js"></script>
    <script src="admin_app.js"></script>
    <script src="../rias-header.js"></script>
</body>
</html>
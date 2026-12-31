<!DOCTYPE html>
<html lang="en" class="auth-pending">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>html.auth-pending body { visibility: hidden; }</style>
    <title>RIAS Admin</title>
    <link rel="icon" type="image/png" href="../../../assets/rias_icon.png">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="../../assets/admin/css/styles.css">
    <link rel="stylesheet" href="../../assets/admin/css/masterlist.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <a href="../login.php" class="logo-container">
                <img src="../../../assets/header_apclogo2.png" alt="Logo">
            </a>
        </div>

        <div class="header-actions">
            <span class="admin-label">ADMIN</span>
            <div class="header-divider"></div>
            <button class="notification-btn" type="button">
                <i data-lucide="bell" style="width: 20px; height: 20px;"></i>
            </button>
            <div class="profile-container" id="profileMenu">
                <div class="profile-circle" id="profileTrigger"></div>
                <div class="profile-panel" id="profilePanel">
                    <button class="logout-btn" onclick="handleLogout()">
                        <i data-lucide="log-out" style="width: 16px; height: 16px;"></i>
                        log out
                    </button>
                </div>
            </div>
        </div>
    </header>

    <aside id="sidebar" class="sidebar-collapsed">
        <div style="display: flex; flex-direction: column; height: 100%;">
            <div class="toggle-container">
                <button id="sidebarToggle" class="sidebar-toggle-btn">
                    <i data-lucide="menu" style="width: 24px; height: 24px;"></i>
                </button>
            </div>

            <nav id="mainNav">
                <button data-page="dashboard" class="sidebar-item nav-active">
                    <div class="icon-container"><i data-lucide="layout-dashboard" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text">Dashboard</span>
                </button>
                <button data-page="masterlist" class="sidebar-item">
                    <div class="icon-container"><i data-lucide="users" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text">Masterlist</span>
                </button>
                <button data-page="database" class="sidebar-item">
                    <div class="icon-container"><i data-lucide="database" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text">Database</span>
                </button>
                <button data-page="log-activity" class="sidebar-item">
                    <div class="icon-container"><i data-lucide="history" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text">Log Activity</span>
                </button>
            </nav>

            <div class="sidebar-footer">
                <button class="sidebar-item" style="color: #6c757d;">
                    <div class="icon-container"><i data-lucide="help-circle" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text" style="font-size: 13px;">Support</span>
                </button>
            </div>
        </div>
    </aside>

    <main id="mainContent">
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

        <section id="masterlist">
            <div class="ml-view active" id="ml-home">
                <h1>Masterlist</h1>

                <div class="quick-actions">
                    <button type="button" class="btn btn-primary" data-act="add-school">+ Add school</button>
                    <button type="button" class="btn btn-primary" data-act="add-program">+ Add program</button>
                    <button type="button" class="btn btn-primary" data-act="add-user">+ Add user</button>
                    <button type="button" class="btn btn-outline" data-ml-view="bulk-add">
                        <i data-lucide="table-2" style="width: 16px; height: 16px;"></i> Bulk Add
                    </button>
                </div>

                <div class="stats-grid four">
                    <div class="stat-card">
                        <p class="stat-label">Schools</p>
                        <p class="stat-value" id="statSchools">—</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Programs</p>
                        <p class="stat-value" id="statPrograms">—</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Users</p>
                        <p class="stat-value" id="statUsers">—</p>
                        <p class="stat-sub" id="statUsersSub">Loading…</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Schools needing setup</p>
                        <p class="stat-value" id="statAttention">—</p>
                        <p class="stat-sub" id="statAttentionSub">Loading…</p>
                    </div>
                </div>

                <div class="dash-grid">
                    <div class="panel">
                        <div class="panel-head">
                            <h3>Schools and programs</h3>
                            <button type="button" class="btn btn-outline btn-sm" data-ml-view="schools">View all</button>
                        </div>
                        <div id="homeSchools"></div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <h3>Recently added users</h3>
                            <button type="button" class="btn btn-outline btn-sm" data-ml-view="users">View all</button>
                        </div>
                        <div id="homeUsers"></div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head"><h3>Users by role</h3></div>
                    <div id="roleBreakdown"></div>
                </div>
            </div>

            <div class="ml-view" id="ml-schools">
                <div class="page-head">
                    <button type="button" class="btn btn-outline" data-ml-view="home">&larr; Back to Masterlist</button>
                    <h1>Schools and Programs</h1>
                    <div class="head-actions">
                        <button type="button" class="btn btn-primary" data-act="add-school">+ Add school</button>
                        <button type="button" class="btn btn-primary" data-act="add-program">+ Add program</button>
                        <button type="button" class="btn btn-outline" onclick="openBulkAddModal('schools')">
                            <i data-lucide="table-2" style="width: 15px; height: 15px;"></i> Bulk Add
                        </button>
                    </div>
                </div>
                <div id="schoolTableMount"></div>
            </div>

            <div class="ml-view" id="ml-users">
                <div class="page-head">
                    <button type="button" class="btn btn-outline" data-ml-view="home">&larr; Back to Masterlist</button>
                    <h1>User Masterlist</h1>
                    <div class="head-actions">
                        <button type="button" class="btn btn-outline" onclick="openMyProfile()" title="View your own account">
                            <i data-lucide="user-circle" style="width: 15px; height: 15px;"></i> My Profile
                        </button>
                        <button type="button" class="btn btn-primary" data-act="add-user">+ Add user</button>
                        <button type="button" class="btn btn-outline" onclick="openBulkAddModal('users')">
                            <i data-lucide="table-2" style="width: 15px; height: 15px;"></i> Bulk Add
                        </button>
                    </div>
                </div>
                <div id="userTableMount"></div>
            </div>

            <div class="ml-view" id="ml-bulk-add">
                <div class="page-head">
                    <button type="button" class="btn btn-outline" data-ml-view="home">&larr; Back to Masterlist</button>
                    <h1>Bulk Add Entries</h1>
                    <div class="head-actions">
                        <div class="bulk-mode-toggle" role="tablist">
                            <button type="button" class="btn btn-sm btn-primary" id="bulkModeSchools" onclick="setBulkMode('schools')">Schools &amp; Programs</button>
                            <button type="button" class="btn btn-sm btn-outline" id="bulkModeUsers" onclick="setBulkMode('users')">Users</button>
                        </div>
                    </div>
                </div>

                <div class="panel bulk-container">
                    <div class="bulk-toolbar">
                        <div class="bulk-toolbar-left">
                            <span class="bulk-mode-title" id="bulkTitle">Bulk Add Schools &amp; Programs</span>
                            <span class="muted small">Fields marked with <span class="required">*</span> are required.</span>
                        </div>
                        <div class="bulk-toolbar-right">
                            <button type="button" class="btn btn-outline btn-sm" id="bulkViewToggleBtn" onclick="toggleBulkTextEditor()">
                                <i data-lucide="file-code" style="width: 15px; height: 15px;"></i> Text Editor (CSV)
                            </button>
                            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('bulkFileInput').click()">
                                <i data-lucide="upload" style="width: 15px; height: 15px;"></i> Import CSV / Excel
                            </button>
                            <input type="file" id="bulkFileInput" accept=".csv, .txt, .tsv, .xlsx, .xls" style="display:none" onchange="handleBulkFileImport(event)">
                            <button type="button" class="btn btn-primary btn-sm" onclick="submitBulkData()">
                                <i data-lucide="check" style="width: 15px; height: 15px;"></i> Save All Rows
                            </button>
                        </div>
                    </div>

                    <div class="bulk-subbar">
                        <div class="bulk-note">
                            <i data-lucide="info" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
                            <span>A new blank row is automatically added at the bottom as soon as you type into the last row. You can also paste directly from Excel or select rows and press <strong>Delete</strong> to clear.</span>
                        </div>
                        <div class="bulk-import-controls">
                            <span class="muted small" id="bulkHeaderHint">Expected columns: School Name, Program Name</span>
                        </div>
                    </div>

                    <div id="bulkTableViewWrap" class="dt-wrap" style="max-height: 62vh;">
                        <table class="dt-table dt-standard bulk-grid-table" id="bulkTable">
                            <thead>
                                <tr id="bulkTheadRow"></tr>
                            </thead>
                            <tbody id="bulkTbody"></tbody>
                        </table>
                    </div>

                    <div id="bulkTextViewWrap" style="display:none; padding: 16px 20px;">
                        <div class="small muted" style="margin-bottom: 8px;" id="bulkCsvHelpText">
                            Edit comma-separated values directly. Keep the first line as column headers for reference.
                        </div>
                        <textarea id="bulkTextarea" class="mono-editor" rows="15" oninput="syncBulkFromText()"></textarea>
                    </div>

                    <div class="bulk-footer-bar">
                        <span class="small muted" id="bulkStatusMsg">0 valid rows ready</span>
                        <button type="button" class="btn btn-outline btn-sm" onclick="resetBulkTable()">Clear Table</button>
                    </div>
                </div>
            </div>
        </section>

        <section id="database">
            <div class="page-head"><h1>System &amp; Data Maintenance</h1><button class="btn btn-outline" id="refreshOverviewBtn" type="button" onclick="loadSystemOverview()">Refresh overview</button></div>
            <div class="system-card-grid">
                <article class="panel system-card"><div class="panel-head"><h3>Database backup</h3><i data-lucide="download"></i></div><p>Generate and download a complete SQL backup of the current database, including table structures and records.</p><button class="btn btn-primary" id="downloadBackupBtn" type="button" onclick="downloadDatabaseBackup()">Download SQL backup</button><p class="system-muted" id="backupStatus">A backup is generated when requested; no backup history is stored.</p></article>
                <article class="panel system-card"><div class="panel-head"><h3>Housekeeping</h3><i data-lucide="trash-2"></i></div><p>Preview expired password resets, expired one-time passwords, and rate-limit entries older than 30 days before removing them.</p><button class="btn btn-outline" type="button" onclick="previewSystemCleanup()">Preview cleanup</button><div id="cleanupPreview" class="system-result"></div></article>
                <article class="panel system-card"><div class="panel-head"><h3>Account security</h3><i data-lucide="shield-check"></i></div><p>Revoke all outstanding password-reset links or clear stored rate-limit entries. These actions cannot be undone.</p><div class="system-button-row"><button class="btn btn-outline" type="button" onclick="revokeResetLinks()">Revoke reset links</button><button class="btn btn-outline" type="button" onclick="clearRateLimits()">Clear rate limits</button></div></article>
            </div>
            <div class="panel system-health-panel"><div class="panel-head"><h3>Data health check</h3><button class="btn btn-outline btn-sm" type="button" onclick="loadDataHealth()">Run checks</button></div><p class="system-muted">Read-only checks for missing role assignments, missing directors, duplicate given IDs, and interns without internship records.</p><div id="dataHealthResults">Run the checks to inspect potential data issues.</div></div>
            <div class="panel"><div class="panel-head"><h3>Database overview</h3><div class="system-muted" id="dbOverviewSummary">Loading…</div></div><div id="dbTableOverview">Loading table information…</div></div>
        </section>

        <section id="log-activity">
            <div class="page-head"><h1>Activity Logs</h1><button class="btn btn-outline" type="button" onclick="loadActivityLogs()">Refresh</button></div>
            <p class="system-muted">Audit records from the existing userlogs table, newest first.</p>
            <div class="panel log-filter-panel"><div class="log-filter-row"><input type="search" id="activitySearch" placeholder="Search user, event, IP address, or details"><input type="text" id="activityType" placeholder="Filter event type"><button class="btn btn-primary" type="button" onclick="loadActivityLogs(1)">Search</button><button class="btn btn-outline" type="button" onclick="resetActivityFilters()">Clear</button></div></div>
            <div class="panel"><div id="activityLogTable">Loading activity…</div><div class="log-pagination"><span id="activityLogCount"></span><div><button class="btn btn-outline btn-sm" id="activityPrev" type="button" onclick="changeActivityPage(-1)">Previous</button><button class="btn btn-outline btn-sm" id="activityNext" type="button" onclick="changeActivityPage(1)">Next</button></div></div></div>
        </section>

    </main>

    <div class="modal-backdrop" id="addSchoolModal" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="addSchoolTitle">
            <div class="modal-head">
                <h3 id="addSchoolTitle">Add school</h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="schoolForm" class="stacked-form">
                    <label for="school_name_input">School name <span class="required">*</span></label>
                    <input type="text" id="school_name_input" name="school_name" placeholder="Enter school name" required>

                    <div id="optionalProgramsContainer" style="margin-top: 4px;">
                        <label>Programs under this school (optional)</label>
                        <div class="optional-program-row">
                            <input type="text" name="optional_programs[]" placeholder="Program name (optional)">
                            <button type="button" class="btn btn-outline btn-sm" onclick="addOptionalProgramInput()" title="Add another program">+</button>
                        </div>
                    </div>

                    <div class="modal-checkbox-row">
                        <input type="checkbox" id="openUserAfterSchool" name="open_user_after" value="1">
                        <label for="openUserAfterSchool">Create executive director for this school immediately afterwards</label>
                    </div>

                    <input type="hidden" name="action" value="add_school">

                    <div class="modal-links">
                        <a href="#" onclick="openBulkAddModal('schools'); return false;" class="modal-bulk-link">Open Bulk Add for Schools &amp; Programs &rarr;</a>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                        <button type="submit" class="btn btn-primary">Add school</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="addProgramModal" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="addProgramTitle">
            <div class="modal-head">
                <h3 id="addProgramTitle">Add program</h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="programForm" class="stacked-form">
                    <label for="program_name_input">Program name <span class="required">*</span></label>
                    <input type="text" id="program_name_input" name="program_name" placeholder="Enter program name" required>

                    <label for="schoolDropdown">School <span class="required">*</span></label>
                    <select name="school_id" id="schoolDropdown" required>
                        <option value="">Loading schools...</option>
                    </select>

                    <div class="modal-checkbox-row">
                        <input type="checkbox" id="openUserAfterProgram" name="open_user_after" value="1">
                        <label for="openUserAfterProgram">Create program director for this program immediately afterwards</label>
                    </div>

                    <input type="hidden" name="action" value="add_program">

                    <div class="modal-links">
                        <a href="#" onclick="openBulkAddModal('schools'); return false;" class="modal-bulk-link">Open Bulk Add for Schools &amp; Programs &rarr;</a>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                        <button type="submit" class="btn btn-primary">Add program</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="addUserModal" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="addUserTitle">
            <div class="modal-head">
                <h3 id="addUserTitle">Add user</h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <!-- action="handlers/users.php" left as-is; it is JS-intercepted via handleFormSubmit. Flagged for verification against admin_users.js. -->
                <form id="userForm" class="stacked-form" action="handlers/users.php" method="POST" onsubmit="handleFormSubmit(event)">
                    <label for="user_first_name">First Name <span class="required">*</span></label>
                    <input type="text" id="user_first_name" name="user_first_name" required>

                    <label for="user_last_name">Last Name <span class="required">*</span></label>
                    <input type="text" id="user_last_name" name="user_last_name" required>

                    <label for="user_email">Email <span class="required">*</span></label>
                    <input type="email" id="user_email" name="user_email" required>

                    <label for="schooluser_given_id">Given ID <span class="required">*</span></label>
                    <input type="text" id="schooluser_given_id" name="schooluser_given_id" required>

                    <label for="user_role">Role <span class="required">*</span></label>
                    <select id="user_role" name="user_role" required>
                        <option value="officer">Officer</option>
                        <option value="program">Program Director</option>
                        <option value="executive">Executive Director</option>
                        <option value="admin">Admin (full access)</option>
                    </select>

                    <div id="schoolDropdownContainer" style="display: none;">
                        <label for="school_id">School <span class="required">*</span></label>
                        <select id="school_id" name="school_id" disabled></select>
                    </div>

                    <div id="programDropdownContainer" style="display: none;">
                        <label for="program_id">Program <span class="required">*</span></label>
                        <select id="program_id" name="program_id" disabled></select>
                    </div>

                    <div class="modal-links">
                        <a href="#" onclick="openBulkAddModal('users'); return false;" class="modal-bulk-link">Open Bulk Add for Users &rarr;</a>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                        <input type="submit" value="Create User" class="btn btn-primary">
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="dynModal" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="dynTitle">
            <div class="modal-head">
                <h3 id="dynTitle"></h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="modal-body" id="dynBody"></div>
        </div>
    </div>

    <div id="toastHost" aria-live="polite"></div>

    <footer>
        <div class="footer-left">
            Copyright &copy; 2026 <a href="https://www.apc.edu.ph" target="_blank" class="footer-link-apc">Asia Pacific College</a>. All rights reserved.
        </div>
        <div class="footer-right">
            <a href="#" class="footer-nav-link">ABOUT US</a>
            <a href="#" class="footer-nav-link">PRIVACY POLICY</a>
            <a href="#" class="footer-nav-link">TERMS OF USE</a>
            <a href="#" class="footer-nav-link">CONTACT US</a>
        </div>
    </footer>

<script src="../../assets/shared/js/datatable.js"></script>
<script src="../../assets/admin/js/core.js"></script>
<script src="../../assets/admin/js/tables.js"></script>
<script src="../../assets/admin/js/schools.js"></script>
<script src="../../assets/admin/js/users.js"></script>
<script src="../../assets/admin/js/masterlist.js"></script>
<script src="../../assets/admin/js/bulk.js"></script>
<script src="../../assets/admin/js/system.js"></script>
<script src="../../assets/admin/js/layout.js"></script>
<script src="../../assets/admin/js/init.js"></script>
</body>
</html>
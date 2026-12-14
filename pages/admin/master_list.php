<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master List - Admin Dashboard</title>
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
                <svg class="nav-icon" id="bellIcon" viewBox="0 0 24 24">
                    <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                </svg>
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
            <div class="nav-item active" onclick="window.location.href='master_list.php'">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="nav-label">Master List</span>
            </div>
            <div class="nav-item" onclick="window.location.href='database.php'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                <span class="nav-label">Database</span>
            </div>
            <div class="nav-item" onclick="window.location.href='log_activity.php'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                <span class="nav-label">Log Activity</span>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <div class="date-container">
                    <div class="huge-date">Master List</div>
                </div>
                <div class="header-links">
                    <span>You previously logged in on <span id="login-date">Loading...</span> ⟲</span>
                    <a href="#" id="last-visited-link" style="display: none;">Go to your last visited page: ↩</a>
                </div>
            </div>

            <div class="be-admin">
<section id="masterlist" class="active">
            <!-- ===== Front page: overview ===== -->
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

            <!-- ===== Schools and programs page ===== -->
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

            <!-- ===== User masterlist page ===== -->
            <div class="ml-view" id="ml-users">
                <div class="page-head">
                    <button type="button" class="btn btn-outline" data-ml-view="home">&larr; Back to Masterlist</button>
                    <h1>User Masterlist</h1>
                    <div class="head-actions">
                        <button type="button" class="btn btn-primary" data-act="add-user">+ Add user</button>
                        <button type="button" class="btn btn-outline" onclick="openBulkAddModal('users')">
                            <i data-lucide="table-2" style="width: 15px; height: 15px;"></i> Bulk Add
                        </button>
                    </div>
                </div>
                <div id="userTableMount"></div>
            </div>

            <!-- ===== Bulk Add page ===== -->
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

                    <!-- Spreadsheet Table View -->
                    <div id="bulkTableViewWrap" class="dt-wrap" style="max-height: 62vh;">
                        <table class="dt-table dt-standard bulk-grid-table" id="bulkTable">
                            <thead>
                                <tr id="bulkTheadRow"></tr>
                            </thead>
                            <tbody id="bulkTbody"></tbody>
                        </table>
                    </div>

                    <!-- Plaintext Monospaced Editor View -->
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
            </div>
        </main>
    </div>

    <div class="be-admin be-admin-overlays">
    <!-- Modals -->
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
                <form id="userForm" class="stacked-form" action="createuser.php" method="POST" onsubmit="handleFormSubmit(event)">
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

    <!-- Generic dialog (view details, edit, manage programs) -->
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
    </div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a></div>
        <div class="footer-copy">Copyright © <span id="current-year"></span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>
    <script src="adminscript.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="../../backend/admin/datatable.js"></script>
    <script src="admin_app.js"></script>
<script src="../login/login-date.js"></script>
    <script src="../rias-header.js"></script>
</body>
</html>
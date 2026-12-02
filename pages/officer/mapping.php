<?php
session_start();
$sessionRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if (!in_array($sessionRole, ['officer', 'internship officer'], true)) {
    header('Location: ../login/login.php');
    exit;
}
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
    <title>Mapping - RIAS Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="adminstyle.css">
    <style>
        .io-proposal-panel { margin: 0 20px 16px; padding: 12px 14px; border: 1px solid #dfe5ed; border-radius: 4px; background: #f8fafc; }
        .io-proposal-panel__summary { cursor: pointer; color: #29429c; font-size: 14px; font-weight: 600; }
        .io-proposal-panel__content { padding-top: 10px; }
        .io-proposal-panel__header { display: flex; align-items: center; justify-content: flex-end; gap: 12px; flex-wrap: wrap; }
        .io-proposal-panel p { margin: 7px 0 0; color: #596575; font-size: 13px; line-height: 1.5; }
        .io-proposal-refresh { border: 1px solid #c8d1df; border-radius: 5px; padding: 7px 10px; background: #fff; color: #34445c; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; }
        .io-proposal-refresh:disabled { cursor: wait; opacity: .6; }
        .io-proposal-lock { margin-top: 12px !important; padding: 10px 12px; border-left: 3px solid #d4942b; border-radius: 3px; background: #fff7e8; color: #71521e !important; }
        .io-proposal-list { display: grid; gap: 7px; margin: 12px 0 0; padding: 0; list-style: none; }
        .io-proposal-item { display: grid; grid-template-columns: auto minmax(0, 1fr); align-items: start; gap: 10px; padding: 9px 10px; border: 1px solid #e3e8ef; border-radius: 5px; background: #fff; }
        .io-proposal-state { min-width: 76px; padding: 4px 7px; border: 1px solid #d5dce5; border-radius: 2px; background: #edf1f6; color: #586474; font-size: 10px; font-weight: 700; text-align: center; text-transform: uppercase; }
        .io-proposal-state--pending { border-color: #e4c675; background: #fff1d2; color: #79550e; }
        .io-proposal-state--approved { border-color: #a9cfb2; background: #e4f3e8; color: #28643a; }
        .io-proposal-state--rejected, .io-proposal-state--stale { border-color: #dfb2af; background: #fdebea; color: #9c3430; }
        .io-proposal-item__detail { color: #475365; font-size: 12px; line-height: 1.5; }
        .io-proposal-item__review { display: block; margin-top: 3px; color: #6a7482; }
        .io-mapping-save-status { flex: 1 1 100%; color: #596575; font-size: 13px; line-height: 1.45; }
        .io-mapping-save-status--success { color: #216e39; }
        .io-mapping-save-status--error { color: #a4262c; }
        .io-mapping-save-status--info { color: #294a79; }
        .panel-footer-actions button:disabled { cursor: not-allowed; opacity: .55; }
        .add-btn-box:disabled { cursor: not-allowed; opacity: .55; }
    </style>
</head>
<body>
    <header class="top-nav">
        <div class="logo-section">
            <div class="logo-rias">RIAS</div>
            <div class="logo-text"><span>Rams</span><span>Internship</span><span>Assessment System</span></div>
        </div>
        <div class="top-nav-right">
            <span class="role-text">INTERNSHIP OFFICER</span>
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
            <div class="nav-item" onclick="window.location.href='master_list.php'">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="nav-label">Master List</span>
            </div>
            <div class="nav-item" onclick="window.location.href='reports.php'">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                <span class="nav-label">Reports</span>
            </div>
            <div class="nav-item" onclick="window.location.href='progress.php'">
                <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                <span class="nav-label">Progress</span>
            </div>
            <div class="nav-item active" onclick="window.location.href='mapping.php'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                <span class="nav-label">Mapping</span>
            </div>
            <div class="nav-item" onclick="window.location.href='requirements.php'">
               <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                <span class="nav-label">Intern Feedback and Submissions</span>

            </div>
        </aside>

        <main class="main-content mapping-page">
            <div class="page-header">
                <div class="date-container">
                    <div class="huge-date">Evaluation Forms and Outcomes Mapping</div>
                </div>
            </div>

            <!-- STAGE 1: Shown first on load -->
            <div id="stageOneView" class="mapping-stage">
                <div class="initial-card-grid">
                    <button type="button" id="btnMappingEntry" class="initial-action-card initial-action-card--primary" onclick="openStageTwo()">
                        <svg class="initial-card-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="5" cy="12" r="2.5"></circle>
                            <path d="M7.5 12h3l3-5h4"></path>
                            <circle cx="19" cy="7" r="2.5"></circle>
                            <path d="M10.5 12l3 5h4"></path>
                            <circle cx="19" cy="17" r="2.5"></circle>
                            <path d="M14 12h3"></path>
                            <circle cx="19" cy="12" r="2.5"></circle>
                            <path d="M16 6l1.5 1-1.5 1"></path>
                            <path d="M16 11l1.5 1-1.5 1"></path>
                            <path d="M16 16l1.5 1-1.5 1"></path>
                        </svg>
                        <span class="initial-card-title">MAPPING</span>
                    </button>

                    <!-- Inside #stageOneView (.initial-card-grid) -->
                    <button type="button" class="initial-action-card" onclick="openViewEdit('Ongoing')">
                        <svg class="initial-card-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span class="initial-card-title">VIEW AND EDIT (Ongoing)</span>
                    </button>

                    <button type="button" class="initial-action-card" onclick="openViewEdit('Previous Years')">
                        <svg class="initial-card-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span class="initial-card-title">VIEW PREVIOUS YEARS</span>
                    </button>
                </div>
            </div>

            <!-- STAGE 2: Shown after clicking MAPPING -->
            <div id="stageTwoView" class="mapping-stage" style="display: none;">
                <div class="header-actions">
                    <button type="button" class="back-btn-box" onclick="backToStageOne()">&larr; BACK</button>
                    <button type="button" id="newMappingBtn" class="add-btn-box" onclick="openNewFileModal()">
                        + NEW FILE
                    </button>
                </div>

                <div id="selectionGrid" class="card-grid">
                    <div class="landing-box">
                        <h2>School Of Engineering</h2>
                        <button type="button" class="view-btn" onclick="showMapping('SOE')">VIEW OUTCOMES</button>
                    </div>

                    <div class="landing-box" onclick="showMapping('SOMA')">
                        <h2>School Of Multimedia And Arts</h2>
                        <button type="button" class="view-btn">VIEW OUTCOMES</button>
                    </div>

                    <div class="landing-box" onclick="showMapping('EvalForm')">
                        <h2>2025 Evaluation Form</h2>
                        <button type="button" class="view-btn">VIEW FORM</button>
                    </div>
                </div>
            </div>

            <!-- VIEW & EDIT STAGE (Hardcoded Read-Only) -->
<div id="viewEditStage" class="mapping-stage" style="display: none;">
    <div class="header-actions">
        <button type="button" id="viewEditTopBackBtn" class="back-btn-box" onclick="backToStageOne()">&larr; BACK</button>
        <span id="viewEditContextLabel" class="view-only-badge">VIEW ONLY — ONGOING</span>
    </div>

    <!-- School Selector Cards -->
    <div id="viewEditSchoolGrid" class="card-grid">
        <div class="landing-box landing-box--readonly">
            <h2>School Of Engineering</h2>
            <button type="button" class="view-btn" onclick="showReadOnlySchool('SOE')">VIEW OUTCOMES</button>
        </div>

        <div class="landing-box landing-box--readonly">
            <h2>School Of Multimedia And Arts</h2>
            <button type="button" class="view-btn" onclick="showReadOnlySchool('SOMA')">VIEW OUTCOMES</button>
        </div>
    </div>

    <!-- Read-Only SOE Outcomes -->
    <div id="readOnlySOE" class="readonly-school-view" style="display: none;">
        <div class="panel view-only-panel">
            <div class="panel-header">
                <div class="panel-title">School Of Engineering — Outcomes (View Only)</div>
                <span class="view-only-badge">READ ONLY</span>
            </div>

            <div class="view-header-actions" style="padding: 0 20px;">
                <button type="button" onclick="backToViewEditSchools()" class="back-btn-box">&larr; BACK TO SCHOOLS</button>
            </div>

            <div class="evaluation-container">
                <div class="table-responsive">
                    <table class="excel-mapping-table view-only-table">
                        <thead>
                            <tr>
                                <th rowspan="2" class="criteria-col">Course Learning Outcomes</th>
                                <th colspan="8" class="so-header">Student Outcomes (SO)</th>
                            </tr>
                            <tr>
                                <th>SO1</th><th>SO2</th><th>SO3</th><th>SO4</th>
                                <th>SO5</th><th>SO6</th><th>SO7</th><th>SO8</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="criteria-text">
                                    <span class="criteria-text-content">Accomplishment of tasks/projects assigned by their respective internship companies.</span>
                                </td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                            </tr>
                            <tr>
                                <td class="criteria-text">
                                    <span class="criteria-text-content">Development of acceptable workplace behavior.</span>
                                </td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                            </tr>
                            <tr>
                                <td class="criteria-text">
                                    <span class="criteria-text-content">Absorption and Employment.</span>
                                </td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Read-Only SOMA Outcomes -->
    <div id="readOnlySOMA" class="readonly-school-view" style="display: none;">
        <div class="panel view-only-panel">
            <div class="panel-header">
                <div class="panel-title">School Of Multimedia And Arts — Outcomes (View Only)</div>
                <span class="view-only-badge">READ ONLY</span>
            </div>

            <div class="view-header-actions" style="padding: 0 20px;">
                <button type="button" onclick="backToViewEditSchools()" class="back-btn-box">&larr; BACK TO SCHOOLS</button>
            </div>

            <div class="evaluation-container">
                <div class="table-responsive">
                    <table class="excel-mapping-table view-only-table">
                        <thead>
                            <tr>
                                <th rowspan="2" class="criteria-col">Course Learning Outcomes</th>
                                <th colspan="8" class="so-header">Student Outcomes (SO)</th>
                            </tr>
                            <tr>
                                <th>SO1</th><th>SO2</th><th>SO3</th><th>SO4</th>
                                <th>SO5</th><th>SO6</th><th>SO7</th><th>SO8</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="criteria-text">
                                    <span class="criteria-text-content">Apply knowledge of mathematics and science to solve engineering problems.</span>
                                </td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                                <td class="cell-center"><input type="checkbox" disabled tabindex="-1"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

            <!-- STAGE 3: Detail Views (SOE, SOMA, EvalForm) -->
            <div id="SOEContent" class="mapping-view" style="display: none;">
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">SOE Mapping</div>
                    </div>

                    <div class="view-header-actions" style="padding: 0 20px;">
                        <button type="button" onclick="showGrid()" class="back-btn-box">&larr; BACK TO MENU</button>
                        <button type="button" class="add-btn-box" style="background-color: #28a745; margin-left: 10px;" onclick="openOutcomeModal()">
                            + ADD COURSE OUTCOME
                        </button>
                    </div>

                    <div class="evaluation-container">
                        <div class="table-responsive">
                            <table class="excel-mapping-table">
                                <thead>
                                    <tr>
                                        <th rowspan="2" class="criteria-col">Course Learning Outcomes</th>
                                        <th colspan="8" class="so-header">Student Outcomes (SO)</th>
                                    </tr>
                                    <tr>
                                        <th>SO1</th><th>SO2</th><th>SO3</th><th>SO4</th>
                                        <th>SO5</th><th>SO6</th><th>SO7</th><th>SO8</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="criteria-text">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                                <span class="criteria-text-content">Accomplishment of tasks/projects assigned by their respective internship companies.</span>
                                                <div class="row-actions" style="display: flex; gap: 5px; margin-left: 10px;">
                                                    <button type="button" onclick="openOutcomeModal(true, this)" style="color: #29429c; font-size: 10px; font-weight: bold;">EDIT</button>
                                                    <button type="button" onclick="deleteRow(this)" style="color: #e74c3c; font-size: 10px; font-weight: bold;">DEL</button>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                    </tr>
                                    <tr>
                                        <td class="criteria-text">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                                <span class="criteria-text-content">Development of acceptable workplace behavior.</span>
                                                <div class="row-actions" style="display: flex; gap: 5px; margin-left: 10px;">
                                                    <button type="button" onclick="openOutcomeModal(true, this)" style="color: #29429c; font-size: 10px; font-weight: bold;">EDIT</button>
                                                    <button type="button" onclick="deleteRow(this)" style="color: #e74c3c; font-size: 10px; font-weight: bold;">DEL</button>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                    </tr>
                                    <tr>
                                        <td class="criteria-text">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                                <span class="criteria-text-content">Absorption and Employment.</span>
                                                <div class="row-actions" style="display: flex; gap: 5px; margin-left: 10px;">
                                                    <button type="button" onclick="openOutcomeModal(true, this)" style="color: #29429c; font-size: 10px; font-weight: bold;">EDIT</button>
                                                    <button type="button" onclick="deleteRow(this)" style="color: #e74c3c; font-size: 10px; font-weight: bold;">DEL</button>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="panel-footer-actions">
                        <button type="button" class="btn-cancel" onclick="showGrid()">CANCEL CHANGES</button>
                        <button type="button" class="btn-save" onclick="saveMapping()">SAVE CHANGES</button>
                        <button type="button" class="btn-submit" onclick="submitMapping()">SUBMIT</button>
                    </div>
                </div>
            </div>

            <div id="SOMAContent" class="mapping-view" style="display: none;">
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">SOMA Mapping</div>
                    </div>

                    <div class="view-header-actions" style="padding: 0 20px;">
                        <button type="button" onclick="showGrid()" class="back-btn-box">&larr; BACK TO MENU</button>
                        <button type="button" class="add-btn-box" style="background-color: #28a745; margin-left: 10px;" onclick="openOutcomeModal()">
                            + ADD COURSE OUTCOME
                        </button>
                    </div>

                    <div class="evaluation-container">
                        <div class="table-responsive">
                            <table class="excel-mapping-table">
                                <thead>
                                    <tr>
                                        <th rowspan="2" class="criteria-col">Course Learning Outcomes</th>
                                        <th colspan="8" class="so-header">Student Outcomes (SO)</th>
                                    </tr>
                                    <tr>
                                        <th>SO1</th><th>SO2</th><th>SO3</th><th>SO4</th>
                                        <th>SO5</th><th>SO6</th><th>SO7</th><th>SO8</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="criteria-text">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                                <span class="criteria-text-content">Apply knowledge of mathematics and science to solve engineering problems.</span>
                                                <div class="row-actions" style="display: flex; gap: 5px; margin-left: 10px;">
                                                    <button type="button" onclick="openOutcomeModal(true, this)" style="color: #29429c; font-size: 10px; font-weight: bold;">EDIT</button>
                                                    <button type="button" onclick="deleteRow(this)" style="color: #e74c3c; font-size: 10px; font-weight: bold;">DEL</button>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                        <td class="cell-center"><input type="checkbox"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="panel-footer-actions">
                        <button type="button" class="btn-cancel" onclick="showGrid()">CANCEL CHANGES</button>
                        <button type="button" class="btn-save" onclick="saveMapping()">SAVE CHANGES</button>
                        <button type="button" class="btn-submit" onclick="submitMapping()">SUBMIT</button>
                    </div>
                </div>
            </div>

            <div id="EvalFormContent" class="mapping-view" style="display: none;">
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">Industry Partner Evaluation Form Builder</div>
                    </div>

                    <div class="view-header-actions" style="padding: 0 20px;">
                        <button type="button" onclick="showGrid()" class="back-btn-box">&larr; BACK TO MENU</button>
                        <button type="button" class="add-btn-box" onclick="openOutcomeModal()">+ ADD COURSE OUTCOME</button>
                        <button type="button" class="add-btn-box" style="background-color: #28a745; margin-left: 10px;" onclick="openEvalModal()">+ ADD EVALUATION CRITERIA</button>
                    </div>

                    <div class="evaluation-container">
                        <div class="table-responsive">
                            <table class="excel-mapping-table" id="evalTable">
                                <thead>
                                    <tr>
                                        <th>Evaluation Item / Criteria</th>
                                        <th>Response / Weight</th>
                                        <th>Notes / Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="criteria-text">
                                            <strong>Overall Performance Improvement</strong><br>
                                            <small>Since previous evaluation, did the Intern’s over-all performance improve?</small>
                                        </td>
                                        <td class="cell-center">
                                            <label><input type="radio" name="improve" value="yes"> YES</label>
                                            <label style="margin-left:10px;"><input type="radio" name="improve" value="no"> NO</label>
                                        </td>
                                        <td>
                                            <textarea class="input-box" rows="2" placeholder="Provide justification & indicate strong/weak points"></textarea>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="criteria-text">
                                            <strong>Continued Employment/Internship</strong><br>
                                            <small>Would you be willing to let the Intern continue or absorb them as an employee?</small>
                                        </td>
                                        <td class="cell-center">
                                            <label><input type="radio" name="continue" value="yes"> YES</label>
                                            <label style="margin-left:10px;"><input type="radio" name="continue" value="no"> NO</label>
                                        </td>
                                        <td>
                                            <textarea class="input-box" rows="2" placeholder="Provide justification"></textarea>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="panel-footer-actions">
                        <button type="button" class="btn-cancel" onclick="showGrid()">CANCEL</button>
                        <button type="button" class="btn-save" onclick="saveFormToDB()">SAVE FORM STRUCTURE</button>
                        <button type="button" class="btn-save"
                                style="background-color: #29429c; color: white; margin-right: 10px;"
                                onclick="openPreview()">
                            PREVIEW FINAL LOOK
                        </button>
                    </div>
                </div>
            </div>

            <div id="outcomeModal" class="modal-overlay">
                <div class="task-modal">
                    <span class="modal-close" onclick="closeOutcomeModal()">&times;</span>
                    <h2 id="modalTitle">Add Course Outcome</h2>
                    <input type="hidden" id="editRowIndex">

                    <div class="form-row">
                        <label>Outcome Description:</label>
                        <textarea id="outcomeDesc" class="input-box" rows="4" placeholder="Enter course learning outcome..."></textarea>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 10px;">
                        <button type="button" class="btn-cancel" onclick="closeOutcomeModal()">Cancel</button>
                        <button type="button" class="btn-submit" id="saveOutcomeBtn" onclick="saveOutcome()">Save Outcome</button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <footer class="footer">
        <div class="footer-links">
            <a href="#">About Us</a>
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Use</a>
        </div>
        <div class="footer-copy">
            &copy; 2026 <a href="#">RIAS</a>. All rights reserved.
        </div>
    </footer>
    <script src="adminscript.js"></script>
    <script src="mapping.js"></script>
</body>
</html>
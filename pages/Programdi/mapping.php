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
    <title>Program Outcomes Mapping - Program Director</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Programdistyle.css">
    <style>
        .mapping-intro { max-width: 920px; margin: -8px 0 24px; color: #555; line-height: 1.6; }
        .mapping-status { margin: 0 0 18px; padding: 12px 16px; border-radius: 6px; line-height: 1.5; }
        .mapping-status--error { background: #fdecea; color: #a4262c; }
        .mapping-status--success { background: #e8f5e9; color: #216e39; }
        .proposal-inbox { margin-top: 26px; }
        .proposal-inbox h2 { margin: 0 0 6px; color: #303943; font-size: 19px; }
        .proposal-intro { max-width: 980px; margin: 0 0 14px; color: #66717d; line-height: 1.5; }
        .proposal-notice { margin: 0 0 14px; padding: 11px 14px; border-left: 4px solid #e19a27; background: #fff8eb; color: #493b22; line-height: 1.5; }
        .proposal-toolbar { display: flex; align-items: center; gap: 12px; margin: 0 0 14px; }
        .proposal-refresh { min-height: 36px; padding: 7px 12px; border: 1px solid #cbd3de; border-radius: 5px; background: #fff; color: #34445c; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; }
        .proposal-refresh:disabled { cursor: wait; opacity: .6; }
        .proposal-updated { color: #66717d; font-size: 12px; }
        .proposal-status { margin: 0 0 14px; padding: 12px 16px; border-radius: 6px; line-height: 1.5; }
        .proposal-status--error { background: #fdecea; color: #a4262c; }
        .proposal-status--success { background: #e8f5e9; color: #216e39; }
        .proposal-status--info { background: #eef3fb; color: #294a79; }
        .proposal-card { margin-bottom: 16px; overflow: hidden; }
        .proposal-card-header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; padding: 16px 18px; border-bottom: 1px solid #e4e8ee; }
        .proposal-card-header h2 { margin: 0 0 6px; color: #303943; font-size: 18px; }
        .proposal-card-meta { color: #66717d; font-size: 13px; line-height: 1.5; }
        .proposal-card-body { padding: 16px 18px 18px; }
        .proposal-history { margin-top: 12px; padding: 12px 14px; border: 1px solid #e4e8ee; border-radius: 7px; background: #f8fafc; }
        .proposal-history summary { cursor: pointer; color: #34445c; font-weight: 600; }
        .proposal-history__items { margin-top: 12px; }
        .proposal-state { align-self: flex-start; padding: 5px 9px; border-radius: 14px; background: #eef1f5; color: #45515e; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .proposal-state--pending { background: #fff3d8; color: #7a5200; }
        .proposal-state--approved { background: #e2f4e7; color: #216e39; }
        .proposal-state--rejected, .proposal-state--stale { background: #fdecea; color: #a4262c; }
        .proposal-note { margin: 0 0 15px; padding: 11px 13px; border-left: 3px solid #d59a2a; background: #fffaf0; color: #4a4030; white-space: pre-wrap; }
        .proposal-review-section { min-width: 0; }
        .proposal-review-section h3 { margin: 0 0 8px; color: #303943; font-size: 15px; }
        .proposal-diff-summary { margin: 0 0 12px; color: #475365; font-size: 13px; font-weight: 600; }
        .proposal-table-wrap { overflow-x: auto; margin-bottom: 14px; }
        .proposal-table { width: 100%; min-width: 620px; border-collapse: collapse; }
        .proposal-table th, .proposal-table td { border: 1px solid #dfe3e9; padding: 9px 10px; text-align: left; vertical-align: top; }
        .proposal-table th { background: #f3f5f8; color: #303943; font-size: 12px; }
        .proposal-table td:first-child { width: 36%; }
        .proposal-matrix { min-width: 780px; }
        .proposal-matrix th:not(:first-child), .proposal-matrix-cell { min-width: 50px; text-align: center !important; vertical-align: middle !important; }
        .proposal-matrix td:first-child { min-width: 240px; white-space: normal; }
        .proposal-matrix-cell--added { background: #e8f4eb; }
        .proposal-matrix-cell--removed { background: #fbeceb; }
        .proposal-matrix-check { width: 17px; height: 17px; margin: 0; accent-color: #29429c; vertical-align: middle; }
        .proposal-matrix-check--requested { opacity: .42; }
        .proposal-matrix-legend { display: flex; flex-wrap: wrap; gap: 8px 16px; margin: 0 0 10px; color: #586474; font-size: 12px; }
        .proposal-matrix-legend span { padding: 4px 7px; border-radius: 4px; background: #f3f5f8; }
        .proposal-so-key { margin: 0 0 10px; color: #536071; font-size: 12px; }
        .proposal-so-key summary { width: fit-content; cursor: pointer; color: #29429c; font-weight: 600; }
        .proposal-so-key ul { display: grid; gap: 5px; margin: 8px 0 0; padding-left: 20px; line-height: 1.45; }
        .proposal-review-form { display: grid; gap: 9px; margin-top: 16px; }
        .proposal-review-form label { color: #4a535e; font-weight: 500; }
        .proposal-review-form textarea { width: 100%; max-width: 780px; min-height: 70px; padding: 9px 10px; border: 1px solid #cbd1d9; border-radius: 5px; font: inherit; resize: vertical; }
        .proposal-actions { display: flex; flex-wrap: wrap; gap: 9px; }
        .proposal-actions button { min-height: 38px; padding: 8px 14px; border: 0; border-radius: 4px; cursor: pointer; font: inherit; font-weight: 600; }
        .proposal-approve { background: #29429c; color: #fff; }
        .proposal-reject { background: #fff; border: 1px solid #b43a3a !important; color: #a4262c; }
        .proposal-actions button:disabled { cursor: wait; opacity: .6; }
        .proposal-empty { padding: 16px 18px; border: 1px solid #e4e8ee; border-radius: 7px; background: #f8fafc; color: #515b66; line-height: 1.5; }
        .mapping-stage[hidden], [hidden] { display: none !important; }
        .mapping-stage-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .mapping-stage-title { margin: 0; color: #333; font-size: 22px; font-weight: 400; }
        .mapping-page .initial-card-grid, .mapping-page .mapping-stage .card-grid { display: flex; flex-wrap: wrap; justify-content: flex-start; align-items: stretch; }
        .mapping-page .initial-card-grid { gap: 24px; }
        .mapping-page .initial-action-card { flex: 0 1 260px; width: 260px; min-width: 0; max-width: 100%; }
        .mapping-page .initial-card-title { min-width: 0; overflow-wrap: anywhere; }
        .mapping-page .mapping-stage .card-grid > .landing-box { flex: 0 1 220px; width: 220px; min-width: 0; max-width: 100%; height: auto; min-height: 150px; box-sizing: border-box; padding: 18px; justify-content: space-between; }
        .mapping-page .mapping-stage .card-grid > .landing-box h2 { overflow-wrap: anywhere; line-height: 1.3; }
        .mapping-page .mapping-stage .card-grid > .landing-box p { margin: 8px 0; line-height: 1.4; overflow-wrap: anywhere; text-align: center; }
        .mapping-page .mapping-stage .card-grid > .landing-box .view-btn { max-width: 100%; white-space: normal; }
        .mapping-page .page-header, .mapping-page .date-container { min-width: 0; }
        .mapping-page .huge-date { font-size: clamp(28px, 4vw, 42px); line-height: 1.2; }
        .mapping-empty-state { padding: 18px; border: 1px solid #e4e8ee; border-radius: 8px; background: #f8fafc; color: #515b66; line-height: 1.5; }
        .mapping-editor-panel { padding-bottom: 4px; }
        .mapping-editor-section { margin: 0 20px 22px; }
        .mapping-editor-section h3 { margin: 0 0 8px; color: #303943; font-size: 17px; font-weight: 500; }
        .mapping-help { margin: 0 0 14px; color: #66717d; font-size: 13px; line-height: 1.5; }
        .mapping-version-picker { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 0 0 14px; }
        .mapping-version-picker label { color: #4a535e; font-size: 13px; font-weight: 500; }
        .mapping-version-picker select { min-width: 190px; padding: 7px 10px; border: 1px solid #cbd1d9; border-radius: 5px; background: #fff; font: inherit; }
        .mapping-meta { padding: 0 20px 18px; color: #5b6470; font-size: 13px; }
        .so-editor-list { display: grid; gap: 10px; }
        .so-editor-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: start; gap: 10px; }
        .so-editor-row label { display: block; color: #4a535e; font-size: 12px; font-weight: 500; }
        .so-editor-row textarea { width: 100%; min-height: 64px; margin-top: 5px; padding: 9px 10px; border: 1px solid #cbd1d9; border-radius: 5px; resize: vertical; font: inherit; }
        .so-remove-button { align-self: end; min-height: 36px; border: 1px solid #d5d9df; border-radius: 5px; background: #fff; color: #9c2f35; cursor: pointer; }
        .mapping-section-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        .mapping-table-wrap { max-width: 100%; min-width: 0; margin-top: 14px; }
        .pd-mapping-table { width: max-content; min-width: 100%; table-layout: fixed; }
        .pd-mapping-table th:first-child, .pd-mapping-table td:first-child { width: 280px; min-width: 280px; max-width: 280px; box-sizing: border-box; text-align: left; overflow-wrap: anywhere; }
        .pd-mapping-table th:not(:first-child), .pd-mapping-table td:not(:first-child) { width: 160px; min-width: 160px; max-width: 160px; box-sizing: border-box; }
        .pd-mapping-table .mapping-so-heading { display: block; width: 100%; max-width: none; margin-top: 4px; white-space: normal; overflow-wrap: anywhere; font-size: 11px; font-weight: 400; line-height: 1.35; }
        .pd-mapping-table td.mapping-checkbox-cell { text-align: center; }
        .pd-mapping-table input[type="checkbox"] { width: 18px; height: 18px; accent-color: #29429c; }
        .mapping-outcome-legend { margin-top: 14px; padding: 12px 14px; border: 1px solid #e4e8ee; border-radius: 7px; background: #f8fafc; }
        .mapping-outcome-legend h4 { margin: 0 0 8px; color: #303943; font-size: 13px; }
        .mapping-outcome-legend ol { display: grid; gap: 6px; margin: 0; padding-left: 20px; color: #515b66; font-size: 13px; line-height: 1.5; }
        .mapping-editor-actions { justify-content: flex-end; flex-wrap: wrap; }
        .mapping-history-version { margin-top: 18px; }
        .mapping-history-version h3 { margin: 0 0 10px; color: #303943; font-size: 16px; }
        .mapping-readonly-note { margin: 0 20px 18px; padding: 12px 14px; border-left: 3px solid #29429c; background: #f3f6fc; color: #4c5664; font-size: 13px; line-height: 1.5; }
        @media (max-width: 700px) {
            .main-content { padding: 24px 16px; }
            .huge-date { font-size: 32px; }
            .mapping-stage-header { align-items: flex-start; flex-direction: column; }
            .so-editor-row { grid-template-columns: minmax(0, 1fr); }
            .so-remove-button { justify-self: start; }
            .proposal-toolbar { align-items: flex-start; flex-direction: column; }
            .proposal-card-header, .proposal-card-body { padding: 15px; }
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
            <div class="nav-item active" onclick="window.location.href='mapping.php'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                <span class="nav-label">Rubrics &amp; Outcomes</span>
            </div>
            <div class="nav-item" onclick="window.location.href='requirements.php'">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                <span class="nav-label">Progress</span>
            </div>
        </aside>

        <main class="main-content mapping-page">
            <div class="page-header">
                <div class="date-container">
                    <h1 class="huge-date">Program Outcomes Mapping</h1>
                </div>
            </div>
            <p class="mapping-intro">
                Select current or previous Student Outcomes in CLO-to-SO Mapping. Previous outcomes are copied into the current version when you save, leaving archived records unchanged.
            </p>
            <div id="mappingStatus" class="mapping-status" role="status" aria-live="polite" hidden></div>

            <section id="stageOneView" class="mapping-stage">
                <div class="initial-card-grid">
                    <button type="button" class="initial-action-card initial-action-card--primary" id="openMappingButton">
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
                    <button type="button" class="initial-action-card" id="openOngoingButton">
                        <svg class="initial-card-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span class="initial-card-title">VIEW AND EDIT (Ongoing)</span>
                    </button>
                    <button type="button" class="initial-action-card" id="openPreviousButton">
                        <svg class="initial-card-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span class="initial-card-title">VIEW PREVIOUS YEARS</span>
                    </button>
                </div>
            </section>

            <section id="stageTwoView" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <h2 class="mapping-stage-title">Mapping</h2>
                    <button type="button" class="back-btn-box" data-back-home>&larr; BACK</button>
                </div>
                <p class="mapping-help">Choose an assigned program, then select Student Outcomes or CLO-to-SO Mapping on the next screen.</p>
                <div id="mappingProgramCards" class="card-grid"></div>
            </section>

            <section id="viewEditStage" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <h2 class="mapping-stage-title">View and Edit (Ongoing)</h2>
                    <button type="button" class="back-btn-box" data-back-home>&larr; BACK</button>
                </div>
                <div id="ongoingProgramCards" class="card-grid"></div>
            </section>

            <section id="previousYearsStage" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <h2 class="mapping-stage-title">Previous Years</h2>
                    <button type="button" class="back-btn-box" data-back-home>&larr; BACK</button>
                </div>
                <div id="previousProgramCards" class="card-grid"></div>
            </section>

            <section id="programActionsStage" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <div>
                        <h2 class="mapping-stage-title" id="programActionsTitle">Program Mapping</h2>
                        <span id="programActionsBadge" class="view-only-badge"></span>
                    </div>
                    <button type="button" class="back-btn-box" id="programActionsBack">&larr; BACK</button>
                </div>
                <p class="mapping-help" id="programActionsProgramLabel"></p>
                <div class="mapping-meta" id="programActionsMeta"></div>
                <div class="card-grid">
                    <div class="landing-box">
                        <h2>Student Outcomes</h2>
                        <p id="studentOutcomeActionDescription">Create or update this program's Student Outcomes.</p>
                        <button type="button" class="view-btn" id="manageStudentOutcomesButton">MANAGE OUTCOMES</button>
                    </div>
                    <div class="landing-box">
                        <h2>CLO-to-SO Mapping</h2>
                        <p id="outcomeMappingActionDescription">Select saved Student Outcomes for each Course Learning Outcome.</p>
                        <button type="button" class="view-btn" id="openCloMappingButton">OPEN MAPPING</button>
                    </div>
                </div>
            </section>

            <section id="studentOutcomesStage" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <div>
                        <h2 class="mapping-stage-title" id="studentOutcomesPageTitle">Student Outcomes</h2>
                        <span id="studentOutcomesBadge" class="view-only-badge"></span>
                    </div>
                    <button type="button" class="back-btn-box" id="studentOutcomesBack">&larr; BACK</button>
                </div>
                <div class="panel mapping-editor-panel">
                    <div class="panel-header">
                        <div class="panel-title" id="studentOutcomesProgram"></div>
                    </div>
                    <div class="mapping-meta" id="studentOutcomesMeta"></div>
                    <div class="mapping-readonly-note" id="studentOutcomesNote" hidden></div>
                    <section class="mapping-editor-section" aria-labelledby="studentOutcomesHeading">
                        <h3 id="studentOutcomesHeading">Student Outcomes</h3>
                        <p class="mapping-help" id="studentOutcomesHelp">
                            Enter and save the program's approved Student Outcomes here.
                        </p>
                        <div id="studentOutcomeEditor"></div>
                        <div class="mapping-section-actions" id="studentOutcomeActions">
                            <button type="button" class="add-btn-box" id="addStudentOutcomeButton">+ ADD STUDENT OUTCOME</button>
                            <button type="button" class="btn-save" id="saveStudentOutcomesButton" disabled>SAVE STUDENT OUTCOMES</button>
                        </div>
                    </section>
                    <div class="panel-footer-actions mapping-editor-actions" id="mappingVersionActions">
                        <button type="button" class="btn-save" data-create-next-version>CREATE NEXT VERSION</button>
                        <button type="button" class="btn-submit" id="submitMappingVersionButton">SUBMIT VERSION</button>
                    </div>
                </div>
            </section>

            <section id="mappingEditorStage" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <div>
                        <h2 class="mapping-stage-title" id="mappingEditorTitle">CLO-to-SO Mapping</h2>
                        <span id="mappingEditorBadge" class="view-only-badge"></span>
                    </div>
                    <button type="button" class="back-btn-box" id="mappingEditorBack">&larr; BACK</button>
                </div>
                <div class="panel mapping-editor-panel" id="mappingEditorWorkspace">
                    <div class="panel-header">
                        <div class="panel-title" id="mappingEditorProgram"></div>
                    </div>
                    <div class="mapping-meta" id="mappingVersionSummary"></div>
                    <div class="mapping-readonly-note" id="mappingEditorNote" hidden></div>
                    <section class="mapping-editor-section" aria-labelledby="courseOutcomesHeading">
                        <h3 id="courseOutcomesHeading">Course Learning Outcomes to Student Outcomes</h3>
                        <p class="mapping-help" id="courseOutcomesHelp">
                            Choose a Student Outcome version to map. Previous versions show only their own outcomes; selected older outcomes are copied into the current version when you save.
                        </p>
                        <div class="mapping-version-picker" id="previousOutcomeVersionChooser" hidden>
                            <label for="mappingPreviousVersion">Student Outcome version to map:</label>
                            <select id="mappingPreviousVersion">
                                <option value="">Current Student Outcomes</option>
                            </select>
                        </div>
                        <div id="courseOutcomeMapping"></div>
                        <div class="mapping-section-actions" id="mappingActions">
                            <button type="button" class="btn-save" data-create-next-version>CREATE NEXT VERSION</button>
                            <button type="button" class="btn-save" id="saveMappingButton" disabled>SAVE MAPPING</button>
                        </div>
                    </section>
                </div>
                <section class="proposal-inbox" aria-labelledby="mappingProposalsHeading">
                    <h2 id="mappingProposalsHeading">PD Mapping Requests</h2>
                    <p class="proposal-intro">Review the current request here. Resolved requests are kept under Past Requests.</p>
                    <div class="proposal-toolbar">
                        <button type="button" class="proposal-refresh" id="refreshProposals">REFRESH REQUESTS</button>
                        <span class="proposal-updated" id="proposalUpdated" role="status" aria-live="polite">Open this mapping to load requests.</span>
                    </div>
                    <div id="proposalStatus" class="proposal-status proposal-status--info" role="status" aria-live="polite" hidden></div>
                    <div id="proposalLockNotice" class="proposal-notice" role="status" hidden></div>
                    <div id="proposalList"></div>
                </section>
            </section>
        </main>
    </div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a> <a href="#">CONTACT US</a></div>
        <div class="footer-copy">Copyright © <span id="current-year">2024</span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>

    <script src="script.js"></script>
    <script src="mapping.js"></script>
    <script src="mapping_proposals.js"></script>
</body>
</html>

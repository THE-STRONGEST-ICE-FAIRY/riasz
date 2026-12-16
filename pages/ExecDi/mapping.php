<?php
require_once __DIR__ . '/auth.php';
requireExecutiveDirector();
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
    <title>Program Outcomes Mapping - Executive Director</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="ExecDistyle.css">
    <style>
        .mapping-intro { max-width: 920px; margin: -8px 0 24px; color: #555; line-height: 1.6; }
        .mapping-status { margin: 0 0 18px; padding: 12px 16px; border-radius: 6px; line-height: 1.5; }
        .mapping-status--error { background: #fdecea; color: #a4262c; }
        .mapping-status--success { background: #e8f5e9; color: #216e39; }
        .mapping-stage[hidden], [hidden] { display: none !important; }
        .mapping-stage-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .mapping-stage-title { margin: 0; color: #333; font-size: 22px; font-weight: 400; }

        /* Landing cards matching screenshot 2 without MAPPING */
        .mapping-page .initial-card-grid, .mapping-page .mapping-stage .card-grid { display: flex; flex-wrap: wrap; justify-content: flex-start; align-items: stretch; }
        .mapping-page .initial-card-grid { gap: 24px; }
        .mapping-page .initial-action-card {
            flex: 0 1 260px;
            width: 260px;
            min-height: 135px;
            padding: 24px 28px;
            border-radius: 14px;
            background-color: #ececec;
            color: #222;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 16px;
            text-align: left;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .mapping-page .initial-action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        }
        .mapping-page .initial-card-title { min-width: 0; overflow-wrap: anywhere; font-size: 14px; font-weight: 700; letter-spacing: 0.4px; text-transform: uppercase; }

        .mapping-page .mapping-stage .card-grid > .landing-box {
            flex: 0 1 260px;
            width: 260px;
            min-width: 0;
            max-width: 100%;
            height: auto;
            min-height: 170px;
            box-sizing: border-box;
            padding: 18px;
            background-color: #f4f5f7;
            border: 1px solid #e2e5ea;
            justify-content: space-between;
        }
        .mapping-page .mapping-stage .card-grid > .landing-box h2 { overflow-wrap: anywhere; line-height: 1.3; font-size: 18px; color: #333; }
        .mapping-page .mapping-stage .card-grid > .landing-box p { margin: 8px 0; line-height: 1.4; overflow-wrap: anywhere; text-align: center; font-size: 13px; color: #666; }
        .mapping-page .mapping-stage .card-grid > .landing-box .view-btn { max-width: 100%; white-space: normal; }

        .mapping-page .page-header, .mapping-page .date-container { min-width: 0; }
        .mapping-page .huge-date { font-size: clamp(28px, 4vw, 42px); line-height: 1.2; }
        .mapping-empty-state { padding: 18px; border: 1px solid #e4e8ee; border-radius: 8px; background: #f8fafc; color: #515b66; line-height: 1.5; }

        /* Grayed-out read-only matrix view matching screenshot 1 */
        .mapping-editor-panel--readonly {
            background-color: #fafafa;
            border-color: #e2e5ea;
            opacity: 0.94;
        }
        .mapping-editor-panel { padding-bottom: 12px; }
        .mapping-editor-section { margin: 0 20px 22px; }
        .mapping-editor-section h3 { margin: 0 0 8px; color: #3b424c; font-size: 17px; font-weight: 500; }
        .mapping-help { margin: 0 0 14px; color: #6c7582; font-size: 13px; line-height: 1.5; }
        .mapping-meta { padding: 0 20px 18px; color: #6c7582; font-size: 13px; }
        .mapping-table-wrap { max-width: 100%; min-width: 0; margin-top: 14px; }
        .pd-mapping-table { width: max-content; min-width: 100%; table-layout: fixed; background-color: #f5f6f8; }
        .pd-mapping-table th:first-child, .pd-mapping-table td:first-child {
            width: 280px;
            min-width: 280px;
            max-width: 280px;
            box-sizing: border-box;
            text-align: left;
            overflow-wrap: anywhere;
            background-color: #eceef2;
            color: #555c66;
        }
        .pd-mapping-table th:not(:first-child) {
            width: 160px;
            min-width: 160px;
            max-width: 160px;
            box-sizing: border-box;
            background-color: #e6e8ec;
            color: #4f5660;
        }
        .pd-mapping-table td:not(:first-child) {
            width: 160px;
            min-width: 160px;
            max-width: 160px;
            box-sizing: border-box;
            background-color: #f8f9fa;
        }
        .pd-mapping-table .mapping-so-heading {
            display: block;
            width: 100%;
            max-width: none;
            margin-top: 4px;
            white-space: normal;
            overflow-wrap: anywhere;
            font-size: 11px;
            font-weight: 400;
            line-height: 1.35;
            color: #6c7582;
        }
        .pd-mapping-table td.mapping-checkbox-cell { text-align: center; }
        .pd-mapping-table input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #7c8798;
            opacity: 0.65;
            cursor: not-allowed;
        }
        .mapping-outcome-legend { margin-top: 14px; padding: 12px 14px; border: 1px solid #e4e8ee; border-radius: 7px; background: #f2f4f7; }
        .mapping-outcome-legend ol { display: grid; gap: 6px; margin: 0; padding-left: 20px; color: #5b6470; font-size: 13px; line-height: 1.5; }
        .mapping-history-version { margin-top: 18px; }
        .mapping-history-version h3 { margin: 0 0 10px; color: #3b424c; font-size: 16px; }
        .mapping-readonly-note {
            margin: 0 20px 18px;
            padding: 12px 14px;
            border-left: 3px solid #9aa3b2;
            background: #eef1f5;
            color: #5b6470;
            font-size: 13px;
            line-height: 1.5;
        }
        .view-only-badge {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 9px;
            border-radius: 12px;
            background: #e4e7ec;
            color: #5c6573;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.4px;
        }
        @media (max-width: 700px) {
            .main-content { padding: 24px 16px; }
            .huge-date { font-size: 32px; }
            .mapping-stage-header { align-items: flex-start; flex-direction: column; }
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
            <span class="role-text">EXECUTIVE DIRECTOR</span>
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
                <span class="nav-label">Mapping</span>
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
                View ongoing and previous Student Outcome to Course Learning Outcome mappings across all programs under your assigned school.
            </p>
            <div id="mappingStatus" class="mapping-status" role="status" aria-live="polite" hidden></div>

            <section id="stageOneView" class="mapping-stage">
                <div class="initial-card-grid">
                    <button type="button" class="initial-action-card" id="openOngoingButton">
                        <svg class="initial-card-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span class="initial-card-title">VIEW ONGOING MAPPING</span>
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

            <section id="viewEditStage" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <h2 class="mapping-stage-title">Ongoing Mapping</h2>
                    <button type="button" class="back-btn-box" data-back-home>&larr; BACK</button>
                </div>
                <p class="mapping-help">All programs under your assigned school and their Program Directors' current CLO-to-SO mappings.</p>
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
                        <span id="programActionsBadge" class="view-only-badge">VIEW ONLY</span>
                    </div>
                    <button type="button" class="back-btn-box" id="programActionsBack">&larr; BACK</button>
                </div>
                <p class="mapping-help" id="programActionsProgramLabel"></p>
                <div class="mapping-meta" id="programActionsMeta"></div>
                <div class="card-grid">
                    <div class="landing-box">
                        <h2>Student Outcomes</h2>
                        <p id="studentOutcomeActionDescription">View this program's Student Outcomes.</p>
                        <button type="button" class="view-btn" id="manageStudentOutcomesButton">VIEW OUTCOMES</button>
                    </div>
                    <div class="landing-box">
                        <h2>CLO-to-SO Mapping</h2>
                        <p id="outcomeMappingActionDescription">View the Course Learning Outcome to Student Outcome mapping.</p>
                        <button type="button" class="view-btn" id="openCloMappingButton">VIEW MAPPING</button>
                    </div>
                </div>
            </section>

            <section id="studentOutcomesStage" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <div>
                        <h2 class="mapping-stage-title" id="studentOutcomesPageTitle">Student Outcomes</h2>
                        <span id="studentOutcomesBadge" class="view-only-badge">VIEW ONLY</span>
                    </div>
                    <button type="button" class="back-btn-box" id="studentOutcomesBack">&larr; BACK</button>
                </div>
                <div class="panel mapping-editor-panel mapping-editor-panel--readonly">
                    <div class="panel-header">
                        <div class="panel-title" id="studentOutcomesProgram"></div>
                    </div>
                    <div class="mapping-meta" id="studentOutcomesMeta"></div>
                    <div class="mapping-readonly-note" id="studentOutcomesNote">View-only mode for Executive Director.</div>
                    <section class="mapping-editor-section" aria-labelledby="studentOutcomesHeading">
                        <h3 id="studentOutcomesHeading">Student Outcomes</h3>
                        <p class="mapping-help" id="studentOutcomesHelp">
                            Student Outcomes configured for this program.
                        </p>
                        <div id="studentOutcomeEditor"></div>
                    </section>
                </div>
            </section>

            <section id="mappingEditorStage" class="mapping-stage" hidden>
                <div class="mapping-stage-header">
                    <div>
                        <h2 class="mapping-stage-title" id="mappingEditorTitle">CLO-to-SO Mapping</h2>
                        <span id="mappingEditorBadge" class="view-only-badge">VIEW ONLY</span>
                    </div>
                    <button type="button" class="back-btn-box" id="mappingEditorBack">&larr; BACK</button>
                </div>
                <div class="panel mapping-editor-panel mapping-editor-panel--readonly" id="mappingEditorWorkspace">
                    <div class="panel-header">
                        <div class="panel-title" id="mappingEditorProgram"></div>
                    </div>
                    <div class="mapping-meta" id="mappingVersionSummary"></div>
                    <div class="mapping-readonly-note" id="mappingEditorNote">View-only mode for Executive Director.</div>
                    <section class="mapping-editor-section" aria-labelledby="courseOutcomesHeading">
                        <h3 id="courseOutcomesHeading">Course Learning Outcomes to Student Outcomes</h3>
                        <p class="mapping-help" id="courseOutcomesHelp">
                            Read-only CLO-to-SO mapping matrix for this program.
                        </p>
                        <div id="courseOutcomeMapping"></div>
                    </section>
                </div>
            </section>
        </main>
    </div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a> <a href="#">CONTACT US</a></div>
        <div class="footer-copy">Copyright © <span id="current-year"></span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>

    <script src="script.js"></script>
    <script src="mapping.js"></script>
</body>
</html>

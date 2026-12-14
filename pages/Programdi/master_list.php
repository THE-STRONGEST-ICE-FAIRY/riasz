<?php
require_once __DIR__ . '/auth.php';
requireProgramDirector();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master List - Program Director</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Programdistyle.css">
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .ml-top-bar {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .ml-year-box {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 190px;
        }
        .ml-year-box label {
            font-size: 12px;
            font-weight: 500;
            color: #555;
        }
        .ml-select {
            height: 38px;
            padding: 0 12px;
            border: 1px solid #d0d5dd;
            border-radius: 6px;
            background: #fff;
            color: #1f2937;
            font-family: inherit;
            font-size: 14px;
        }
        .ml-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }
        .ml-card-title {
            margin: 0 0 16px;
            font-size: 17px;
            font-weight: 600;
            color: #111827;
        }
        .ml-filters-row {
            display: grid;
            grid-template-columns: minmax(220px, 2fr) repeat(2, minmax(170px, 1fr)) auto;
            gap: 12px;
            align-items: center;
            margin-bottom: 18px;
        }
        .ml-search-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .ml-search-icon {
            position: absolute;
            left: 12px;
            width: 16px;
            height: 16px;
            color: #6b7280;
            pointer-events: none;
        }
        .ml-search-input {
            width: 100%;
            height: 38px;
            padding: 0 12px 0 36px;
            border: 1px solid #d0d5dd;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            color: #1f2937;
        }
        .ml-clear-btn {
            height: 38px;
            padding: 0 14px;
            border: 1px solid #d0d5dd;
            border-radius: 6px;
            background: #f9fafb;
            color: #374151;
            font-family: inherit;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }
        .ml-clear-btn:hover {
            background: #f3f4f6;
        }
        .ml-tab {
            display: inline-block;
            padding: 8px 4px 10px;
            margin-bottom: 12px;
            font-size: 14px;
            font-weight: 500;
            color: #1d4ed8;
            border-bottom: 2px solid #1d4ed8;
        }
        .ml-table-wrap {
            overflow-x: auto;
        }
        .ml-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .ml-table th {
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #6b7280;
            padding: 12px 14px;
            border-bottom: 1px solid #e5e7eb;
            background: #fafafa;
        }
        .ml-table td {
            padding: 14px;
            border-bottom: 1px solid #f0f2f5;
            color: #1f2937;
            vertical-align: middle;
        }
        .ml-status-success { color: #15803d; font-weight: 500; }
        .ml-status-info { color: #2563eb; font-weight: 500; }
        .ml-status-danger { color: #dc2626; font-weight: 500; }
        .ml-status-muted { color: #6b7280; }
        .ml-info-btn {
            padding: 6px 12px;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            background: #eff6ff;
            color: #1d4ed8;
            font-family: inherit;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
        }
        .ml-info-btn:hover {
            background: #dbeafe;
        }
        .ml-footer-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 14px;
            padding-top: 12px;
            font-size: 13px;
            color: #6b7280;
        }
        .ml-modal-backdrop[hidden] { display: none; }
        .ml-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(17, 24, 39, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 1000;
        }
        .ml-modal {
            width: 100%;
            max-width: 440px;
            background: #fff;
            border-radius: 10px;
            padding: 20px 24px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.18);
        }
        .ml-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
        }
        .ml-modal-header h3 { margin: 0; font-size: 18px; color: #111827; }
        .ml-modal-close {
            border: none;
            background: transparent;
            font-size: 20px;
            line-height: 1;
            color: #6b7280;
            cursor: pointer;
        }
        .ml-modal dl {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 8px 12px;
            margin: 0;
            font-size: 14px;
        }
        .ml-modal dt { color: #6b7280; }
        .ml-modal dd { margin: 0; color: #111827; font-weight: 500; }
        @media (max-width: 820px) {
            .ml-filters-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="pd-dashboard">
    <header class="top-nav">
        <div class="logo-section">
            <div class="logo-rias">RIAS</div>
            <div class="logo-text"><span>Rams</span><span>Internship</span><span>Assessment System</span></div>
        </div>
        <div class="top-nav-right">
            <span class="role-text">PROGRAM DIRECTOR</span>
            <details class="profile-menu">
                <summary class="profile-circle" aria-label="Account options">PD</summary>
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
            <div class="nav-item" onclick="window.location.href='_index.php'">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span class="nav-label">Home</span>
            </div>
            <div class="nav-item active" onclick="window.location.href='master_list.php'">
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
            <div class="ml-top-bar">
                <div>
                    <h1 class="huge-date" style="margin: 0;">Master List</h1>
                    <p id="pdProgramSubtitle" style="margin: 6px 0 0; color: #6b7280; font-size: 14px;">Loading assigned program...</p>
                </div>
                <div class="ml-year-box">
                    <label for="reportingYearSelect">Reporting year</label>
                    <select id="reportingYearSelect" class="ml-select">
                        <option value="latest">AY 2026 (latest)</option>
                        <option value="all">All years</option>
                    </select>
                </div>
            </div>

            <p class="dashboard-error" id="masterListError" role="alert" hidden></p>

            <section class="ml-card" aria-label="Master List Directory">
                <h2 class="ml-card-title">Master List Directory</h2>

                <div class="ml-filters-row">
                    <div class="ml-search-wrap">
                        <svg class="ml-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input type="search" id="searchInput" class="ml-search-input" placeholder="Search directory...">
                    </div>

                    <select id="placementStatusFilter" class="ml-select" aria-label="Filter by placement status">
                        <option value="all">All placement statuses</option>
                        <option value="deployed">Deployed</option>
                        <option value="waiting">Waiting</option>
                        <option value="needs_placement">Needs placement</option>
                        <option value="unlisted">Unlisted</option>
                    </select>

                    <select id="assessmentStatusFilter" class="ml-select" aria-label="Filter by assessment status">
                        <option value="all">All assessment statuses</option>
                        <option value="assessed">Assessed</option>
                        <option value="pending">Pending</option>
                        <option value="no_record">No internship record</option>
                    </select>

                    <button type="button" id="clearFiltersBtn" class="ml-clear-btn">Reset</button>
                </div>

                <div class="ml-tab">Student Intern</div>

                <div class="ml-table-wrap">
                    <table class="ml-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Program</th>
                                <th>Placement Status</th>
                                <th>Assessment Status</th>
                                <th>Reporting Year</th>
                                <th>Info</th>
                            </tr>
                        </thead>
                        <tbody id="masterListTbody">
                            <tr><td colspan="6">Loading interns...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="ml-footer-meta">
                    <span id="masterListCount">Showing 0 of 0 interns</span>
                    <span id="masterListScopeNote">Scoped to your assigned program.</span>
                </div>
            </section>
        </main>
    </div>

    <div class="ml-modal-backdrop" id="internModal" hidden>
        <div class="ml-modal" role="dialog" aria-modal="true" aria-labelledby="internModalTitle">
            <div class="ml-modal-header">
                <h3 id="internModalTitle">Student Details</h3>
                <button type="button" class="ml-modal-close" id="closeInternModal" aria-label="Close">&times;</button>
            </div>
            <dl id="internModalBody"></dl>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-links"><a href="#">ABOUT US</a> <a href="#">PRIVACY POLICY</a> <a href="#">TERMS OF USE</a></div>
        <div class="footer-copy">Copyright © <span id="current-year"></span> <a href="#">Asia Pacific College</a>. All rights reserved.</div>
    </footer>

    <script src="master_list.js"></script>
</body>
</html>

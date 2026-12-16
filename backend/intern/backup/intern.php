<?php
require '../../utilities/database/database.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RIAS Student</title>
	<link rel="icon" type="image/png" href="../../assets/rias_icon.png">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* CSS Variables for easy maintenance */
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-light: #eff6ff;
            --bg-gray: #f9fafb;
            --bg-subtle: #f3f4f6;
            --border-gray: #e5e7eb;
            --border: #e5e7eb;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --white: #ffffff;
            --danger: #ef4444;

            /* User Requested Colors */
            --header-bg: #fbaf41;
            --sidebar-bg: #343a40;
            --footer-bg: #213b9a;

            --sidebar-width-collapsed: 80px;
            --sidebar-width-expanded: 256px;
            --header-height: 64px;
            --footer-height: 48px;
            --transition-speed: 0.3s;
            --transition-curve: cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Reset & Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-gray);
            color: var(--text-main);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Header Styles */
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--header-height);
            background: var(--header-bg);
            border-bottom: 1px solid rgba(0,0,0,0.1);
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            color: var(--white);
        }

        .logo-container {
            display: flex;
            align-items: left;
            gap: 8px;
            display: inline-block;
        }

        .logo-container img {
            width: 250px;
            height: auto;
            transition: transform 0.2s ease-in-out;
            transform-origin: left center;
        }

        .logo-container:hover img {
            transform: scale(1.1);
        }

        .logo-img {
            height: 32px;
            width: 32px;
            border-radius: 4px;
            object-fit: cover;
            background-color: rgba(255,255,255,0.5);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
        }

        .admin-label {
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .header-divider {
            width: 1px;
            height: 24px;
            background-color: rgba(255, 255, 255, 0.4);
            margin: 0 4px;
        }

        .notification-btn {
            position: relative;
            padding: 8px;
            color: var(--white);
            background: none;
            border: none;
            cursor: pointer;
            border-radius: 9999px;
            transition: background 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-btn:hover {
            background-color: rgba(255,255,255,0.2);
        }

        .notif-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            min-width: 16px;
            height: 16px;
            padding: 0 4px;
            border-radius: 9999px;
            background: #dc2626;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .notif-badge.show {
            display: flex;
        }

        .notif-popover {
            position: absolute;
            top: 48px;
            right: 48px;
            width: 360px;
            max-width: calc(100vw - 32px);
            background: var(--white);
            color: var(--text-main);
            border: 1px solid var(--border-gray);
            border-radius: 12px;
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.16);
            display: none;
            flex-direction: column;
            max-height: 440px;
            overflow: hidden;
            z-index: 90;
        }

        .notif-popover.open {
            display: flex;
        }

        .notif-pop-header {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-gray);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 600;
            font-size: 14px;
        }

        .notif-pop-tabs {
            display: flex;
            border-bottom: 1px solid var(--border-gray);
            background: var(--bg-gray);
        }

        .notif-pop-tab {
            flex: 1;
            padding: 8px;
            border: none;
            background: transparent;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            border-bottom: 2px solid transparent;
        }

        .notif-pop-tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: var(--white);
        }

        .notif-pop-list {
            overflow-y: auto;
            padding: 8px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .notif-pop-item {
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-gray);
            background: var(--white);
            cursor: pointer;
        }

        .notif-pop-item.unread {
            background: var(--primary-light);
            border-color: #bfdbfe;
        }

        .profile-container {
            position: relative;
            display: inline-block;
            padding-bottom: 12px;
            margin-bottom: -12px;
        }

        .profile-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: var(--white);
            border: none;
            flex-shrink: 0;
            cursor: pointer;
            transition: transform 0.2s;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--header-bg);
            font-weight: 700;
            font-size: 13px;
        }

        .profile-circle:active {
            transform: scale(0.95);
        }

        .profile-panel {
            position: absolute;
            top: 48px;
            right: 0;
            background: var(--white);
            border-radius: 8px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            padding: 8px;
            min-width: 140px;
            z-index: 100;
            display: none;
            border: 1px solid var(--border-gray);
        }

        .profile-panel.show {
            display: block;
        }

        .logout-btn {
            width: 100%;
            text-align: left;
            padding: 10px 16px;
            background: none;
            border: none;
            border-radius: 6px;
            color: #ef4444;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.2s;
        }

        .logout-btn:hover {
            background-color: #fef2f2;
        }

        /* Sidebar Styles */
        aside {
            position: fixed;
            left: 0;
            top: var(--header-height);
            bottom: var(--footer-height);
            background: var(--sidebar-bg);
            z-index: 40;
            transition: width var(--transition-speed) var(--transition-curve);
            overflow: hidden;
            border-top-right-radius: 24px;
            border-bottom-right-radius: 24px;
            color: #e9ecef;
        }

        .sidebar-collapsed {
            width: var(--sidebar-width-collapsed);
        }

        .sidebar-expanded {
            width: var(--sidebar-width-expanded);
        }

        .toggle-container {
            padding: 16px 28px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-toggle-btn {
            padding: 4px;
            background: none;
            border: none;
            cursor: pointer;
            border-radius: 6px;
            transition: background 0.2s;
            color: #ced4da;
        }

        .sidebar-toggle-btn:hover {
            background-color: rgba(255,255,255,0.1);
        }

        nav {
            flex: 1;
            margin-top: 16px;
        }

        .sidebar-item {
            display: flex;
            align-items: center;
            width: 100%;
            padding: 12px 28px;
            background: none;
            border: none;
            cursor: pointer;
            color: #adb5bd;
            transition: all 0.2s;
            text-align: left;
        }

        .sidebar-item:hover {
            background-color: rgba(255,255,255,0.05);
            color: var(--white);
        }

        .sidebar-item.nav-active {
            background-color: rgba(255,255,255,0.1);
            color: var(--header-bg);
            border-right: 4px solid var(--header-bg);
        }

        .icon-container {
            width: 24px;
            display: flex;
            justify-content: center;
            flex-shrink: 0;
        }

        .sidebar-text {
            margin-left: 16px;
            font-weight: 500;
            white-space: nowrap;
            transition: opacity 0.2s ease-in-out;
        }

        .sidebar-collapsed .sidebar-text {
            opacity: 0;
            pointer-events: none;
        }

        .sidebar-footer {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding: 16px 0;
        }

        /* Main Content Styles */
        main {
            flex: 1;
            padding: calc(var(--header-height) + 24px) 24px calc(var(--footer-height) + 24px);
            transition: transform var(--transition-speed) var(--transition-curve);
        }

        @media (min-width: 768px) {
            main {
                margin-left: var(--sidebar-width-collapsed);
            }
        }

        @media (max-width: 767px) {
            .sidebar-collapsed {
                width: 0;
            }
        }

        /* Dashboard Content Sections */
        section {
            display: none;
            min-height: 60vh;
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        section.active {
            display: block;
        }

        h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 1.5rem;
        }

        .card {
            background: var(--white);
            border: 1px solid var(--border-gray);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-bottom: 12px;
            margin-bottom: 16px;
            border-bottom: 1px solid var(--border-gray);
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
        }

        .info-item label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 3px;
        }

        .info-item span {
            font-size: 14px;
            font-weight: 500;
        }

        /* Masterlist Table Styles */
        .table-container {
            background: var(--white);
            border-radius: 12px;
            border: 1px solid var(--border-gray);
            overflow-x: auto;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .data-table th {
            background-color: #f8fafc;
            padding: 12px 24px;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            border-bottom: 1px solid var(--border-gray);
        }

        .data-table td {
            padding: 16px 24px;
            font-size: 14px;
            color: var(--text-main);
            border-bottom: 1px solid var(--border-gray);
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .data-table tr:hover {
            background-color: #f1f5f9;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-active { background-color: #dcfce7; color: #166534; }
        .badge-archived { background-color: #fef3c7; color: #92400e; }
        .badge-info { background-color: var(--primary-light); color: var(--primary); }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(1, 1fr);
            gap: 24px;
            margin-bottom: 20px;
        }

        @media (min-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        .stat-card {
            background: var(--white);
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            border: 1px solid var(--border-gray);
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 600;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            margin-top: 6px;
            color: var(--footer-bg);
        }

        .stat-sub {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            text-decoration: none;
            gap: 8px;
        }

        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-hover); }

        .btn-outline { background: white; border: 1px solid var(--border); color: var(--text-main); }
        .btn-outline:hover { background: var(--bg-subtle); }

        .btn-sm { padding: 4px 10px; font-size: 12px; }

        .btn-danger-text { color: var(--danger); background: transparent; }
        .btn-danger-text:hover { background: #fef2f2; }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 12px;
            margin-bottom: 12px;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        input, select, textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--border-gray);
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            background: var(--white);
            color: var(--text-main);
        }

        textarea {
            min-height: 80px;
            resize: vertical;
        }

        .subtabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 18px;
        }

        .subtab-btn {
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid var(--border-gray);
            background: var(--white);
            color: var(--text-muted);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .subtab-btn.active {
            background: var(--footer-bg);
            color: var(--white);
            border-color: var(--footer-bg);
        }

        .subtab-panel { display: none; }
        .subtab-panel.active { display: block; }

        .timeline {
            display: flex;
            flex-direction: column;
            gap: 12px;
            border-left: 2px solid var(--primary-light);
            padding-left: 16px;
            margin-left: 6px;
        }

        .timeline-item {
            background: var(--bg-gray);
            border: 1px solid var(--border-gray);
            border-radius: 8px;
            padding: 12px;
        }

        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 9999;
        }

        .modal-backdrop.open {
            display: flex;
        }

        .modal-box {
            background: var(--white);
            padding: 20px;
            border-radius: 12px;
            width: 100%;
            max-width: 460px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
        }

        .empty-state {
            font-style: italic;
            color: #9ca3af;
            padding: 12px 0;
            text-align: center;
        }

        .toast {
            position: fixed;
            bottom: 62px;
            right: 24px;
            background: var(--text-main);
            color: var(--white);
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s;
            z-index: 10000;
        }

        .toast.show { opacity: 1; }

        /* Footer Styles */
        footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: var(--footer-height);
            background: var(--footer-bg);
            border-top: 1px solid rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            font-size: 11px;
            color: rgba(255,255,255,0.8);
            z-index: 50;
        }

        .footer-left { display: flex; align-items: center; }
        .footer-link-apc {
            color: var(--white);
            text-decoration: underline;
            font-weight: 600;
            margin: 0 4px;
        }
        .footer-right { display: flex; gap: 16px; }
        .footer-nav-link {
            color: var(--white);
            text-decoration: none;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: opacity 0.2s;
            white-space: nowrap;
        }
        .footer-nav-link:hover { opacity: 0.7; }
    </style>
    <script>
        function getActiveTabId() {
            const params = new URLSearchParams(window.location.search);
            const t = params.get("tabId") || params.get("tab") || sessionStorage.getItem("tabId") || sessionStorage.getItem("rias_tab") || "";
            if (t) {
                sessionStorage.setItem("tabId", t);
                sessionStorage.setItem("rias_tab", t);
            }
            return t;
        }

        function getCurrentUser() {
            const tabId = getActiveTabId();

            return fetch("getusertab.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: new URLSearchParams({
                    action: "me",
                    tabId: tabId
                })
            })
            .then(res => res.json());
        }

        window.addEventListener("DOMContentLoaded", () => {
            getCurrentUser().then(data => {
                if (data.status === "success") {
                    console.log("EMAIL:", data.user.user_email);
                    console.log("ROLE:", data.user.user_role || data.user.role_id);
                } else {
                    console.warn("NOT LOGGED IN FOR THIS TAB");
                }
            }).catch(() => {
                console.warn("FAILED TO CHECK CURRENT USER SESSION");
            });
        });
    </script>
</head>
<body>

    <!-- Header -->
    <header>
        <div class="logo-container">
            <a href="../login/login.php" class="logo-container">
                <img src="../../assets/header_apclogo2.png" alt="Logo">
            </a>
        </div>

        <div class="header-actions">
            <span class="admin-label">INTERN</span>
            <div class="header-divider"></div>
            <button class="notification-btn" id="notifBellBtn" title="Notifications & Events" type="button">
                <i data-lucide="bell" style="width: 20px; height: 20px;"></i>
                <span class="notif-badge" id="notifBadge">0</span>
            </button>

            <div class="notif-popover" id="notifPopover">
                <div class="notif-pop-header">
                    <span>Alerts & Events</span>
                    <button type="button" class="btn btn-outline btn-sm" id="markAllReadBtn">Mark all read</button>
                </div>
                <div class="notif-pop-tabs">
                    <button type="button" class="notif-pop-tab active" data-ntab="notifs">Notifications (<span id="notifCountLabel">0</span>)</button>
                    <button type="button" class="notif-pop-tab" data-ntab="events">Events (<span id="eventCountLabel">0</span>)</button>
                </div>
                <div class="notif-pop-list" id="notifList"></div>
                <div class="notif-pop-list" id="eventList" style="display:none;"></div>
            </div>

            <div class="profile-container" id="profileMenu">
                <div class="profile-circle" id="profileTrigger">IN</div>
                <div class="profile-panel" id="profilePanel">
                    <button class="logout-btn" onclick="handleLogout()" type="button">
                        <i data-lucide="log-out" style="width: 16px; height: 16px;"></i>
                        log out
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar-collapsed">
        <div style="display: flex; flex-direction: column; height: 100%;">
            <div class="toggle-container">
                <button id="sidebarToggle" class="sidebar-toggle-btn" type="button">
                    <i data-lucide="menu" style="width: 24px; height: 24px;"></i>
                </button>
            </div>

            <nav id="mainNav">
                <button data-page="profile" class="sidebar-item nav-active" type="button">
                    <div class="icon-container"><i data-lucide="user" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text">Profile</span>
                </button>

                <button data-page="progress" class="sidebar-item" type="button">
                    <div class="icon-container"><i data-lucide="bar-chart-3" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text">Progress</span>
                </button>

                <button data-page="portfolio" class="sidebar-item" type="button">
                    <div class="icon-container"><i data-lucide="briefcase" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text">Portfolio</span>
                </button>

                <button data-page="evaluation" class="sidebar-item" type="button">
                    <div class="icon-container"><i data-lucide="clipboard-check" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text">Evaluation</span>
                </button>
            </nav>

            <div class="sidebar-footer">
                <button class="sidebar-item" style="color: #6c757d;" type="button" onclick="openOfficerModal()">
                    <div class="icon-container"><i data-lucide="help-circle" style="width: 20px; height: 20px;"></i></div>
                    <span class="sidebar-text" style="font-size: 13px;">Support</span>
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main id="mainContent">

        <!-- Profile Section -->
        <section id="profile" class="active">
            <div class="section-header">
                <div>
                    <h1>Profile</h1>
                    <h2 id="date" style="font-size: 15px; font-weight: 500; color: var(--text-muted);"></h2>
                    <h3 id="greeting" style="font-size: 18px; font-weight: 600; margin-top: 4px;"></h3>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="button" class="btn btn-outline" onclick="openOfficerModal()">Notify Internship Officer</button>
                    <button type="button" class="btn btn-primary" onclick="editProfile()">Edit Profile</button>
                </div>
            </div>

            <div class="card">
                <div style="display:flex; align-items:center; gap:20px; flex-wrap:wrap; margin-bottom:16px;">
                    <img
                        id="profilePhoto"
                        src="https://placehold.co/120x120?text=No+Image"
                        alt="Profile Photo"
                        width="120"
                        height="120"
                        style="border:1px solid var(--border-gray); border-radius:10px; object-fit:cover;"
                    >
                    <div>
                        <h3 id="fullname" style="font-size:20px; font-weight:700;">Loading...</h3>
                        <p id="givenid" style="font-size:14px; color:var(--text-muted); margin-top:2px;"></p>
                        <p id="schoolprogram" style="font-size:14px; color:var(--text-muted); margin-top:2px;">Loading...</p>
                    </div>
                </div>
                <div class="info-grid">
                    <div class="info-item"><label>Email</label><span id="infoEmail">—</span></div>
                    <div class="info-item"><label>Contact</label><span id="infoContact">—</span></div>
                    <div class="info-item"><label>Gender / Sex</label><span id="infoGender">—</span></div>
                    <div class="info-item"><label>Birthdate</label><span id="infoBirthdate">—</span></div>
                    <div class="info-item"><label>Address</label><span id="infoAddress">—</span></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Internship Placement Details</h3>
                    <span class="badge badge-archived" id="placementBadge">Pending Assignment</span>
                </div>
                <div class="info-grid">
                    <div class="info-item"><label>Company</label><span id="placeCompany">Not yet assigned</span></div>
                    <div class="info-item"><label>Department</label><span id="placeDepartment">—</span></div>
                    <div class="info-item"><label>Supervisor</label><span id="placeSupervisor">—</span></div>
                    <div class="info-item"><label>Supervisor Email</label><span id="placeSupervisorEmail">—</span></div>
                    <div class="info-item"><label>Job Role</label><span id="placeRole">—</span></div>
                    <div class="info-item"><label>Internship Year</label><span id="placeYear">—</span></div>
                    <div class="info-item"><label>Start Date</label><span id="placeStart">—</span></div>
                    <div class="info-item"><label>End Date</label><span id="placeEnd">—</span></div>
                </div>
            </div>

            <!-- Edit Profile Modal -->
            <div id="editProfileModal" class="modal-backdrop" hidden>
                <div class="modal-box">
                    <div class="card-header">
                        <h2 style="font-size:18px; font-weight:700;">Edit Profile</h2>
                        <button type="button" class="btn btn-outline btn-sm" onclick="closeEditProfileModal()">Close</button>
                    </div>

                    <form id="editProfileForm" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Profile Photo</label>
                            <input type="file" name="profile_photo" accept="image/*">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>First Name</label>
                                <input type="text" name="first_name" id="edit_first_name">
                            </div>
                            <div class="form-group">
                                <label>Last Name</label>
                                <input type="text" name="last_name" id="edit_last_name">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" id="edit_email">
                            </div>
                            <div class="form-group">
                                <label>Contact Number</label>
                                <input type="text" name="contact_num" id="edit_contact_num">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Birthdate</label>
                                <input type="date" name="birthdate" id="edit_birthdate">
                            </div>
                            <div class="form-group">
                                <label>School ID</label>
                                <input type="text" name="school_id" id="edit_school_id">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Year Level</label>
                                <input type="number" name="intern_year_level" id="edit_year_level" min="1" max="8" placeholder="e.g., 4">
                            </div>
                            <div class="form-group">
                                <label>Gender</label>
                                <select name="gender" id="edit_gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>City</label>
                                <input type="text" name="city" id="edit_city">
                            </div>
                            <div class="form-group">
                                <label>Province / State</label>
                                <input type="text" name="province" id="edit_province">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Postal Code</label>
                                <input type="text" name="postal_code" id="edit_postal_code">
                            </div>
                            <div class="form-group">
                                <label>Country</label>
                                <input type="text" name="country" id="edit_country">
                            </div>
                        </div>

                        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:12px;">
                            <button type="button" class="btn btn-outline" onclick="closeEditProfileModal()">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- Progress Section -->
        <section id="progress">
            <h1>Progress</h1>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Attendance Reports</div>
                    <div class="stat-value" id="statAttReports">0</div>
                    <div class="stat-sub" id="statAttLogs">0 daily logs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Accomplishment Reports</div>
                    <div class="stat-value" id="statAccReports">0</div>
                    <div class="stat-sub" id="statAccLogs">0 entries logged</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Final Paper & Narratives</div>
                    <div class="stat-value" id="statFinalStatus">Pending</div>
                    <div class="stat-sub" id="statNarratives">0 / 0 answered</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Evaluation Grade</div>
                    <div class="stat-value" id="statGrade">—</div>
                    <div class="stat-sub" id="statGradeSub">Awaiting grading</div>
                </div>
            </div>

            <div class="grid-2">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Log Status Milestone</h3></div>
                    <form id="statusForm">
                        <div class="form-group">
                            <label for="statusText">Milestone / Status</label>
                            <select id="statusText" required>
                                <option value="Onboarding Completed">Onboarding Completed</option>
                                <option value="Ongoing — Week 1 to 4">Ongoing — Week 1 to 4</option>
                                <option value="Mid-Internship Review">Mid-Internship Review</option>
                                <option value="Ongoing — Final Phase">Ongoing — Final Phase</option>
                                <option value="Final Deliverables Submitted">Final Deliverables Submitted</option>
                                <option value="Completed Internship Hours">Completed Internship Hours</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="statusRemarks">Remarks</label>
                            <textarea id="statusRemarks" placeholder="Describe your current progress or updates..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Post Status Update</button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Status Timeline</h3></div>
                    <div id="statusTimeline" class="timeline">
                        <div class="empty-state">No status updates recorded yet.</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Portfolio Section -->
        <section id="portfolio">
            <h1>Portfolio</h1>

            <div class="subtabs">
                <button type="button" class="subtab-btn active" data-ptab="attendanceTab">Attendance Reports & Logs</button>
                <button type="button" class="subtab-btn" data-ptab="accomplishmentTab">Accomplishment Reports & Logs</button>
                <button type="button" class="subtab-btn" data-ptab="finalTab">Final Report & Narratives</button>
            </div>

            <div id="attendanceTab" class="subtab-panel active">
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">Upload Monthly Attendance Report</h3></div>
                        <form id="attendanceReportForm" enctype="multipart/form-data">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="attMonth">Month</label>
                                    <input type="month" id="attMonth" required>
                                </div>
                                <div class="form-group">
                                    <label for="attPosition">Position</label>
                                    <input type="text" id="attPosition" placeholder="e.g., Intern" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="attFile">Report File (PDF, DOC, DOCX, PNG, JPG)</label>
                                <input type="file" id="attFile" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Upload Attendance Report</button>
                        </form>
                    </div>

                    <div class="card">
                        <div class="card-header"><h3 class="card-title">Add Daily Time Log</h3></div>
                        <form id="attendanceLogForm">
                            <div class="form-group">
                                <label for="attLogReportId">Monthly Attendance Report</label>
                                <select id="attLogReportId" required>
                                    <option value="">Select report...</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="attLogDate">Date</label>
                                    <input type="date" id="attLogDate" required>
                                </div>
                                <div class="form-group">
                                    <label for="attLogIn">Time In</label>
                                    <input type="time" id="attLogIn" required>
                                </div>
                                <div class="form-group">
                                    <label for="attLogOut">Time Out</label>
                                    <input type="time" id="attLogOut" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Save Daily Log</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Uploaded Attendance Reports</h3></div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Position</th>
                                    <th>File</th>
                                    <th>Uploaded</th>
                                    <th>Logs</th>
                                </tr>
                            </thead>
                            <tbody id="attendanceReportsTable"></tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Daily Attendance Logs</h3></div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Date</th>
                                    <th>Time In</th>
                                    <th>Time Out</th>
                                </tr>
                            </thead>
                            <tbody id="attendanceLogsTable"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="accomplishmentTab" class="subtab-panel">
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">Upload Monthly Accomplishment Report</h3></div>
                        <form id="accomplishmentReportForm" enctype="multipart/form-data">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="accMonth">Month</label>
                                    <input type="month" id="accMonth" required>
                                </div>
                                <div class="form-group">
                                    <label for="accPosition">Position</label>
                                    <input type="text" id="accPosition" placeholder="e.g., Intern" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="accFile">Report File (PDF, DOC, DOCX)</label>
                                <input type="file" id="accFile" accept=".pdf,.doc,.docx" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Upload Accomplishment Report</button>
                        </form>
                    </div>

                    <div class="card">
                        <div class="card-header"><h3 class="card-title">Add Accomplishment Entry</h3></div>
                        <form id="accomplishmentLogForm">
                            <div class="form-group">
                                <label for="accLogReportId">Monthly Accomplishment Report</label>
                                <select id="accLogReportId" required>
                                    <option value="">Select report...</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="accLogText">Task / Deliverable</label>
                                <textarea id="accLogText" placeholder="Describe completed tasks..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Add Accomplishment Entry</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Uploaded Accomplishment Reports</h3></div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Position</th>
                                    <th>File</th>
                                    <th>Uploaded</th>
                                    <th>Entries</th>
                                </tr>
                            </thead>
                            <tbody id="accomplishmentReportsTable"></tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Accomplishment Log Entries</h3></div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody id="accomplishmentLogsTable"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="finalTab" class="subtab-panel">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Final Internship Report</h3>
                        <span class="badge badge-archived" id="finalReportBadge">Not Uploaded</span>
                    </div>
                    <form id="finalReportForm" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="finalSpecialization">Specialization / Track</label>
                                <input type="text" id="finalSpecialization" placeholder="e.g., Software Engineering" required>
                            </div>
                            <div class="form-group">
                                <label for="finalFile">Final Report File (PDF, DOC, DOCX)</label>
                                <input type="file" id="finalFile" accept=".pdf,.doc,.docx" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Final Report</button>
                    </form>
                    <div id="existingFinalReport" style="margin-top:12px;"></div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Final Paper Narrative Prompts</h3></div>
                    <div id="narrativesContainer">
                        <div class="empty-state">Loading narrative prompts...</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Evaluation Section -->
        <section id="evaluation">
            <h1>Evaluation</h1>

            <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                <div class="stat-card">
                    <div class="stat-label">Supervisor Grade</div>
                    <div class="stat-value" id="evalSupGrade">—</div>
                    <div class="stat-sub" id="evalSupDate">Not yet graded</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Internship Officer Grade</div>
                    <div class="stat-value" id="evalIoGrade">—</div>
                    <div class="stat-sub" id="evalIoDate">Not yet graded</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Final Total Grade</div>
                    <div class="stat-value" id="evalTotalGrade">—</div>
                    <div class="stat-sub">Combined evaluation score</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Assessment Criteria Breakdown</h3></div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Criterion</th>
                                <th>Score</th>
                            </tr>
                        </thead>
                        <tbody id="assessmentGradesTable"></tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Supervisor & Evaluator Feedback</h3></div>
                <div id="feedbackList">
                    <div class="empty-state">No feedback responses available yet.</div>
                </div>
            </div>
        </section>

    </main>

    <!-- Notify Officer Modal -->
    <div id="officerModal" class="modal-backdrop" hidden>
        <div class="modal-box">
            <div class="card-header">
                <h3 class="card-title">Notify Internship Officer</h3>
                <button type="button" class="btn btn-outline btn-sm" onclick="closeOfficerModal()">Close</button>
            </div>
            <form id="officerForm">
                <div class="form-group">
                    <label for="officerSubject">Subject</label>
                    <input type="text" id="officerSubject" value="Profile / Placement Review Request" required>
                </div>
                <div class="form-group">
                    <label for="officerMessage">Message</label>
                    <textarea id="officerMessage" placeholder="Describe what needs review or correction..." required></textarea>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn btn-outline" onclick="closeOfficerModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send Notification</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast" id="toast"></div>

    <!-- Footer -->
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

    <script>
        lucide.createIcons();

        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const profileTrigger = document.getElementById('profileTrigger');
        const profilePanel = document.getElementById('profilePanel');
        const profileMenuContainer = document.getElementById('profileMenu');
        const navButtons = document.querySelectorAll('#mainNav .sidebar-item');

        let isCollapsed = true;

        function showToast(msg) {
            const t = document.getElementById('toast');
            t.textContent = msg;
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 3000);
        }

        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function updateLayout(collapsedState) {
            isCollapsed = collapsedState;
            const isMobile = window.innerWidth < 768;

            if (isCollapsed) {
                sidebar.classList.add('sidebar-collapsed');
                sidebar.classList.remove('sidebar-expanded');
                mainContent.style.transform = 'translateX(0)';
            } else {
                sidebar.classList.add('sidebar-expanded');
                sidebar.classList.remove('sidebar-collapsed');
                if (isMobile) {
                    mainContent.style.transform = 'translateX(256px)';
                } else {
                    mainContent.style.transform = 'translateX(176px)';
                }
            }
        }

        sidebarToggle.addEventListener('click', () => {
            updateLayout(!isCollapsed);
        });

        sidebar.addEventListener('mouseleave', () => {
            if (!isCollapsed) updateLayout(true);
        });

        function showPage(pageId) {
            document.querySelectorAll('main > section').forEach(sec => sec.classList.remove('active'));
            const targetSection = document.getElementById(pageId);
            if (targetSection) targetSection.classList.add('active');

            navButtons.forEach(btn => {
                if (btn.getAttribute('data-page') === pageId) {
                    btn.classList.add('nav-active');
                } else {
                    btn.classList.remove('nav-active');
                }
            });

            if (window.innerWidth < 768) updateLayout(true);
        }

        navButtons.forEach(button => {
            button.addEventListener('click', () => {
                showPage(button.getAttribute('data-page'));
            });
        });

        document.querySelectorAll('.subtab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.subtab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.subtab-panel').forEach(p => p.classList.remove('active'));
                btn.classList.add('active');
                document.getElementById(btn.dataset.ptab).classList.add('active');
            });
        });

        profileTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            profilePanel.classList.toggle('show');
        });

        profileMenuContainer.addEventListener('mouseleave', () => {
            profilePanel.classList.remove('show');
        });

        const notifBellBtn = document.getElementById('notifBellBtn');
        const notifPopover = document.getElementById('notifPopover');
        notifBellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifPopover.classList.toggle('open');
        });
        document.addEventListener('click', (e) => {
            if (!notifPopover.contains(e.target) && e.target !== notifBellBtn) {
                notifPopover.classList.remove('open');
            }
        });
        document.querySelectorAll('.notif-pop-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.notif-pop-tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                const isNotifs = tab.dataset.ntab === 'notifs';
                document.getElementById('notifList').style.display = isNotifs ? 'flex' : 'none';
                document.getElementById('eventList').style.display = isNotifs ? 'none' : 'flex';
            });
        });

        function getTimeGreeting() {
            const hour = new Date().getHours();
            if (hour < 12) return "Morning";
            if (hour < 18) return "Afternoon";
            return "Evening";
        }

        function formatDate() {
            const d = new Date();
            return d.toLocaleDateString("en-US", {
                weekday: "long",
                month: "long",
                day: "2-digit",
                year: "numeric"
            });
        }

        document.getElementById("date").innerText = formatDate();

        async function apiJson(endpoint, action, payload = null) {
            const tabId = getActiveTabId();
            const url = new URL(endpoint, window.location.href);
            url.searchParams.set('action', action);
            if (tabId) url.searchParams.set('tabId', tabId);

            const opts = { method: 'GET' };
            if (payload instanceof FormData) {
                opts.method = 'POST';
                if (tabId && !payload.has('tabId')) payload.append('tabId', tabId);
                opts.body = payload;
            } else if (payload !== null) {
                opts.method = 'POST';
                opts.headers = { 'Content-Type': 'application/json' };
                opts.body = JSON.stringify({ ...payload, tabId });
            }

            const res = await fetch(url.toString(), opts);
            const data = await res.json();
            if (!res.ok || data.status === 'error' || data.error) {
                throw new Error(data.error || data.message || 'Request failed');
            }
            return data;
        }

        function renderProfileAndPlacement(user, placement) {
            if (!user) {
                document.getElementById("fullname").innerText = "Not logged in";
                return;
            }

            const fullName = [user.user_first_name, user.user_last_name].filter(Boolean).join(" ").trim() || user.user_email || "Intern";
            document.getElementById("greeting").innerText = "Good " + getTimeGreeting() + ", " + (user.user_first_name || "Intern") + "!";
            document.getElementById("fullname").innerText = fullName;
            document.getElementById("givenid").innerText = user.schooluser_given_id || user.intern_student_num || "";
            document.getElementById("schoolprogram").innerText = (user.school_name || "School not set") + " - " + (user.program_name || "Program not set");

            document.getElementById("infoEmail").innerText = user.user_email || "—";
            document.getElementById("infoContact").innerText = user.user_contact_num || "—";
            document.getElementById("infoGender").innerText = user.intern_gender || user.user_sex || "—";
            document.getElementById("infoBirthdate").innerText = user.intern_birthdate || user.user_birthdate || "—";
            const addrParts = [user.intern_city, user.intern_province_or_state, user.intern_postal_code, user.intern_country].filter(Boolean);
            document.getElementById("infoAddress").innerText = addrParts.length ? addrParts.join(", ") : "—";

            const initials = ((user.user_first_name?.[0] || "") + (user.user_last_name?.[0] || "")).toUpperCase() || "IN";
            const photoPath = user.profile_photo || user.user_profile_pic || "";
            const photoEl = document.getElementById("profilePhoto");
            if (photoPath && photoPath.trim() !== "") {
                photoEl.src = photoPath.startsWith("http") ? photoPath : "../../" + photoPath;
                profileTrigger.innerHTML = `<img src="${escapeHtml(photoEl.src)}" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">`;
            } else {
                photoEl.src = "https://placehold.co/120x120?text=No+Image";
                profileTrigger.textContent = initials;
            }

            const badge = document.getElementById("placementBadge");
            if (placement && placement.internship_id) {
                badge.textContent = "Active Placement";
                badge.className = "badge badge-active";
                document.getElementById("placeCompany").textContent = placement.company_name || "—";
                document.getElementById("placeDepartment").textContent = placement.department_name || "—";
                document.getElementById("placeSupervisor").textContent = placement.supervisor_name || "—";
                document.getElementById("placeSupervisorEmail").textContent = placement.supervisor_email || "—";
                document.getElementById("placeRole").textContent = placement.internship_job_role || "—";
                document.getElementById("placeYear").textContent = placement.internship_year || "—";
                document.getElementById("placeStart").textContent = placement.internship_start_date || "—";
                document.getElementById("placeEnd").textContent = placement.internship_end_date || "—";
                if (!document.getElementById("attPosition").value) {
                    document.getElementById("attPosition").value = placement.internship_job_role || "";
                }
                if (!document.getElementById("accPosition").value) {
                    document.getElementById("accPosition").value = placement.internship_job_role || "";
                }
            } else {
                badge.textContent = "Pending Assignment";
                badge.className = "badge badge-archived";
            }
        }

        function renderNotificationsAndEvents(notifs, events) {
            const unread = notifs.filter(n => Number(n.notifrecip_is_read) === 0).length;
            const badge = document.getElementById("notifBadge");
            badge.textContent = unread;
            badge.classList.toggle("show", unread > 0);
            document.getElementById("notifCountLabel").textContent = notifs.length;
            document.getElementById("eventCountLabel").textContent = events.length;

            const nList = document.getElementById("notifList");
            if (!notifs.length) {
                nList.innerHTML = '<div class="empty-state">No notifications.</div>';
            } else {
                nList.innerHTML = notifs.map(n => `
                    <div class="notif-pop-item ${Number(n.notifrecip_is_read) === 0 ? 'unread' : ''}" data-nid="${n.notif_id}">
                        <div style="font-size:13px;font-weight:600;">${escapeHtml(n.notif_subject || 'Notification')}</div>
                        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">${escapeHtml(n.notif_message || '')}</div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">${escapeHtml(n.notif_date_created || '')}</div>
                    </div>
                `).join('');
                nList.querySelectorAll('.notif-pop-item').forEach(el => {
                    el.addEventListener('click', async () => {
                        await apiJson('intern_api.php', 'mark_notification_read', { notif_id: el.dataset.nid });
                        loadDashboard();
                    });
                });
            }

            const eList = document.getElementById("eventList");
            if (!events.length) {
                eList.innerHTML = '<div class="empty-state">No upcoming events.</div>';
            } else {
                eList.innerHTML = events.map(ev => `
                    <div class="notif-pop-item">
                        <div style="font-size:13px;font-weight:600;">${escapeHtml(ev.event_title)}</div>
                        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">${escapeHtml(ev.event_description || '')}</div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">${escapeHtml(ev.event_date)} • ${escapeHtml(ev.event_location || 'TBA')}</div>
                    </div>
                `).join('');
            }
        }

        function renderProgressSection(data) {
            const attReports = data.attendance_reports || [];
            const attLogs = data.attendance_logs || [];
            const accReports = data.accomplishment_reports || [];
            const accLogs = data.accomplishment_logs || [];
            const narratives = data.narratives || [];
            const answered = narratives.filter(n => n.finalnarrative_answer && n.finalnarrative_answer.trim() !== '').length;

            document.getElementById("statAttReports").textContent = attReports.length;
            document.getElementById("statAttLogs").textContent = `${attLogs.length} daily logs`;
            document.getElementById("statAccReports").textContent = accReports.length;
            document.getElementById("statAccLogs").textContent = `${accLogs.length} entries logged`;
            document.getElementById("statFinalStatus").textContent = data.final_report ? "Submitted" : "Pending";
            document.getElementById("statNarratives").textContent = `${answered} / ${narratives.length} answered`;

            const grades = data.evaluation?.grades;
            document.getElementById("statGrade").textContent = grades?.total_grade ?? "—";
            document.getElementById("statGradeSub").textContent = grades
                ? `Sup: ${grades.supervisor_grade ?? '—'} | IO: ${grades.io_grade ?? '—'}`
                : "Awaiting grading";

            const timeline = document.getElementById("statusTimeline");
            const statuses = data.statuses || [];
            if (!statuses.length) {
                timeline.innerHTML = '<div class="empty-state">No status updates recorded yet.</div>';
            } else {
                timeline.innerHTML = statuses.map(st => `
                    <div class="timeline-item">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
                            <strong>${escapeHtml(st.status_text)}</strong>
                            <span style="font-size:12px;color:var(--text-muted);">${escapeHtml(st.status_date_created)}</span>
                        </div>
                        <p style="font-size:13px;color:var(--text-muted);margin-top:4px;">${escapeHtml(st.status_remarks || '')}</p>
                    </div>
                `).join('');
            }
        }

        function renderPortfolioSection(data) {
            const attReports = data.attendance_reports || [];
            const attLogs = data.attendance_logs || [];
            const attSelect = document.getElementById("attLogReportId");
            attSelect.innerHTML = '<option value="">Select report...</option>' +
                attReports.map(r => `<option value="${r.attrep_id}">${escapeHtml(r.attrep_month)} — ${escapeHtml(r.attrep_filename)}</option>`).join('');

            document.getElementById("attendanceReportsTable").innerHTML = attReports.length
                ? attReports.map(r => {
                    const count = attLogs.filter(l => Number(l.attrep_id) === Number(r.attrep_id)).length;
                    return `<tr>
                        <td><strong>${escapeHtml(r.attrep_month)}</strong></td>
                        <td>${escapeHtml(r.attrep_position)}</td>
                        <td><a href="${escapeHtml(r.attrep_file_path)}" target="_blank">${escapeHtml(r.attrep_filename)}</a></td>
                        <td>${escapeHtml(r.attrep_date_uploaded)}</td>
                        <td><span class="badge badge-info">${count} logs</span></td>
                    </tr>`;
                }).join('')
                : '<tr><td colspan="5" class="empty-state">No attendance reports uploaded yet.</td></tr>';

            document.getElementById("attendanceLogsTable").innerHTML = attLogs.length
                ? attLogs.map(l => `<tr>
                    <td>${escapeHtml(l.attrep_month || ('Report #' + l.attrep_id))}</td>
                    <td>${escapeHtml(l.attlog_date)}</td>
                    <td>${escapeHtml(l.attlog_time_in)}</td>
                    <td>${escapeHtml(l.attlog_time_out)}</td>
                </tr>`).join('')
                : '<tr><td colspan="4" class="empty-state">No daily attendance logs recorded yet.</td></tr>';

            const accReports = data.accomplishment_reports || [];
            const accLogs = data.accomplishment_logs || [];
            const accSelect = document.getElementById("accLogReportId");
            accSelect.innerHTML = '<option value="">Select report...</option>' +
                accReports.map(r => `<option value="${r.accrep_id}">${escapeHtml(r.accrep_month)} — ${escapeHtml(r.accrep_filename)}</option>`).join('');

            document.getElementById("accomplishmentReportsTable").innerHTML = accReports.length
                ? accReports.map(r => {
                    const count = accLogs.filter(l => Number(l.accrep_id) === Number(r.accrep_id)).length;
                    return `<tr>
                        <td><strong>${escapeHtml(r.accrep_month)}</strong></td>
                        <td>${escapeHtml(r.accrep_position)}</td>
                        <td><a href="${escapeHtml(r.accrep_file_path)}" target="_blank">${escapeHtml(r.accrep_filename)}</a></td>
                        <td>${escapeHtml(r.accrep_date_uploaded)}</td>
                        <td><span class="badge badge-info">${count} entries</span></td>
                    </tr>`;
                }).join('')
                : '<tr><td colspan="5" class="empty-state">No accomplishment reports uploaded yet.</td></tr>';

            document.getElementById("accomplishmentLogsTable").innerHTML = accLogs.length
                ? accLogs.map(l => `<tr>
                    <td>${escapeHtml(l.accrep_month || ('Report #' + l.accrep_id))}</td>
                    <td>${escapeHtml(l.acclog_text)}</td>
                </tr>`).join('')
                : '<tr><td colspan="2" class="empty-state">No accomplishment entries logged yet.</td></tr>';

            const fr = data.final_report;
            const frBadge = document.getElementById("finalReportBadge");
            const frBox = document.getElementById("existingFinalReport");
            if (fr) {
                frBadge.textContent = "Submitted";
                frBadge.className = "badge badge-active";
                document.getElementById("finalSpecialization").value = fr.finalreport_specialization || "";
                frBox.innerHTML = `
                    <div style="padding:10px 12px;background:var(--bg-gray);border:1px solid var(--border-gray);border-radius:8px;">
                        <strong>Current File:</strong> <a href="${escapeHtml(fr.finalreport_file_path)}" target="_blank">${escapeHtml(fr.finalreport_filename)}</a>
                        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">Specialization: ${escapeHtml(fr.finalreport_specialization)} • Uploaded: ${escapeHtml(fr.finalreport_date_uploaded)}</div>
                    </div>`;
            } else {
                frBadge.textContent = "Not Uploaded";
                frBadge.className = "badge badge-archived";
                frBox.innerHTML = "";
            }

            const narratives = data.narratives || [];
            const narContainer = document.getElementById("narrativesContainer");
            if (!narratives.length) {
                narContainer.innerHTML = '<div class="empty-state">No narrative prompts configured yet.</div>';
            } else {
                narContainer.innerHTML = narratives.map((n, idx) => `
                    <form class="narrative-form" data-content-id="${n.finalpapercontent_id}" style="margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--border-gray);">
                        <div class="form-group">
                            <label>${idx + 1}. ${escapeHtml(n.finalpapercontent_question)}</label>
                            <textarea name="answer" placeholder="Write your response...">${escapeHtml(n.finalnarrative_answer || '')}</textarea>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm">Save Response</button>
                    </form>
                `).join('');

                narContainer.querySelectorAll('.narrative-form').forEach(form => {
                    form.addEventListener('submit', async (e) => {
                        e.preventDefault();
                        try {
                            await apiJson('intern_api.php', 'save_narrative', {
                                finalpapercontent_id: form.dataset.contentId,
                                answer: form.querySelector('textarea').value
                            });
                            showToast('Narrative response saved.');
                            loadDashboard();
                        } catch (err) {
                            showToast(err.message);
                        }
                    });
                });
            }
        }

        function renderEvaluationSection(ev) {
            const g = ev?.grades;
            document.getElementById("evalSupGrade").textContent = g?.supervisor_grade ?? "—";
            document.getElementById("evalSupDate").textContent = g?.supervisor_date_graded ? `Graded on ${g.supervisor_date_graded}` : "Not yet graded";
            document.getElementById("evalIoGrade").textContent = g?.io_grade ?? "—";
            document.getElementById("evalIoDate").textContent = g?.io_date_graded ? `Graded on ${g.io_date_graded}` : "Not yet graded";
            document.getElementById("evalTotalGrade").textContent = g?.total_grade ?? "—";

            const scores = ev?.assessment_scores || [];
            document.getElementById("assessmentGradesTable").innerHTML = scores.length
                ? scores.map(s => `<tr>
                    <td>${escapeHtml(s.assessmentcontent_text)}</td>
                    <td><strong>${escapeHtml(s.assessmentgrade_score)}</strong></td>
                </tr>`).join('')
                : '<tr><td colspan="2" class="empty-state">No rubric scores recorded yet.</td></tr>';

            const feedbacks = ev?.feedback || [];
            document.getElementById("feedbackList").innerHTML = feedbacks.length
                ? feedbacks.map(f => `
                    <div style="padding:12px;border:1px solid var(--border-gray);border-radius:8px;margin-bottom:10px;">
                        <div style="font-weight:600;font-size:13px;margin-bottom:4px;">${escapeHtml(f.assessmentfeedback_question || 'Evaluator Remark')}</div>
                        <div style="font-size:14px;color:var(--text-muted);">${escapeHtml(f.feedback_answer || '')}</div>
                    </div>
                `).join('')
                : '<div class="empty-state">No feedback responses available yet.</div>';
        }

        async function loadDashboard() {
            try {
                const data = await apiJson('intern_api.php', 'dashboard');
                renderProfileAndPlacement(data.profile, data.placement);
                renderNotificationsAndEvents(data.notifications || [], data.events || []);
                renderProgressSection(data);
                renderPortfolioSection(data);
                renderEvaluationSection(data.evaluation || {});
            } catch (err) {
                console.warn(err.message);
                const tabId = getActiveTabId();
                try {
                    const res = await fetch("getusertab.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: new URLSearchParams({ action: "profile", tabId })
                    });
                    const profData = await res.json();
                    if (profData.status === "success") {
                        renderProfileAndPlacement(profData.user, null);
                    } else {
                        document.getElementById("fullname").innerText = "Not logged in";
                    }
                } catch (fallbackErr) {
                    console.warn(fallbackErr.message);
                    document.getElementById("fullname").innerText = "Not logged in";
                }
            }
        }

        function editProfile() {
            const tabId = getActiveTabId();
            fetch("getusertab.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: new URLSearchParams({ action: "profile", tabId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status !== "success") {
                    alert("Failed to load profile");
                    return;
                }
                const user = data.user;
                document.getElementById("edit_first_name").value = user.user_first_name || "";
                document.getElementById("edit_last_name").value = user.user_last_name || "";
                document.getElementById("edit_email").value = user.user_email || "";
                document.getElementById("edit_contact_num").value = user.user_contact_num || "";
                document.getElementById("edit_birthdate").value = user.intern_birthdate || user.user_birthdate || "";
                document.getElementById("edit_school_id").value = user.schooluser_given_id || user.intern_student_num || "";
                document.getElementById("edit_year_level").value = user.intern_year_level || "";
                document.getElementById("edit_gender").value = user.intern_gender || user.user_sex || "";
                document.getElementById("edit_city").value = user.intern_city || "";
                document.getElementById("edit_province").value = user.intern_province_or_state || "";
                document.getElementById("edit_postal_code").value = user.intern_postal_code || "";
                document.getElementById("edit_country").value = user.intern_country || "";

                const modal = document.getElementById("editProfileModal");
                modal.hidden = false;
                modal.classList.add("open");
            });
        }

        function closeEditProfileModal() {
            const modal = document.getElementById("editProfileModal");
            modal.hidden = true;
            modal.classList.remove("open");
        }

        document.getElementById("editProfileForm").addEventListener("submit", function(e) {
            e.preventDefault();
            const tabId = getActiveTabId();
            const formData = new FormData(this);
            formData.append("action", "update_profile");
            formData.append("tabId", tabId);

            fetch("getusertab.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    showToast("Profile updated successfully");
                    closeEditProfileModal();
                    loadDashboard();
                } else {
                    alert(data.message || data.error || "Failed to update profile");
                }
            })
            .catch(err => {
                console.error(err);
                alert("Server error");
            });
        });

        document.getElementById("editProfileModal").addEventListener("click", function(e) {
            if (e.target === this) closeEditProfileModal();
        });

        function openOfficerModal() {
            const m = document.getElementById("officerModal");
            m.hidden = false;
            m.classList.add("open");
        }

        function closeOfficerModal() {
            const m = document.getElementById("officerModal");
            m.hidden = true;
            m.classList.remove("open");
        }

        document.getElementById("officerModal").addEventListener("click", function(e) {
            if (e.target === this) closeOfficerModal();
        });

        document.getElementById("officerForm").addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                await apiJson('intern_api.php', 'notify_officer', {
                    subject: document.getElementById("officerSubject").value,
                    message: document.getElementById("officerMessage").value
                });
                document.getElementById("officerMessage").value = "";
                closeOfficerModal();
                showToast("Notification sent to Internship Officer.");
            } catch (err) {
                showToast(err.message);
            }
        });

        document.getElementById("markAllReadBtn").addEventListener("click", async () => {
            try {
                await apiJson('intern_api.php', 'mark_all_notifications_read', {});
                loadDashboard();
            } catch (err) {
                showToast(err.message);
            }
        });

        document.getElementById("statusForm").addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                await apiJson('intern_api.php', 'add_status', {
                    status_text: document.getElementById("statusText").value,
                    status_remarks: document.getElementById("statusRemarks").value
                });
                document.getElementById("statusRemarks").value = "";
                showToast("Status milestone posted.");
                loadDashboard();
            } catch (err) {
                showToast(err.message);
            }
        });

        document.getElementById("attendanceReportForm").addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                const fd = new FormData();
                fd.append("month", document.getElementById("attMonth").value);
                fd.append("position", document.getElementById("attPosition").value);
                fd.append("report_file", document.getElementById("attFile").files[0]);
                await apiJson('intern_api.php', 'upload_attendance_report', fd);
                e.target.reset();
                showToast("Attendance report uploaded.");
                loadDashboard();
            } catch (err) {
                showToast(err.message);
            }
        });

        document.getElementById("attendanceLogForm").addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                await apiJson('intern_api.php', 'add_attendance_log', {
                    attrep_id: document.getElementById("attLogReportId").value,
                    attlog_date: document.getElementById("attLogDate").value,
                    attlog_time_in: document.getElementById("attLogIn").value,
                    attlog_time_out: document.getElementById("attLogOut").value
                });
                e.target.reset();
                showToast("Daily attendance log saved.");
                loadDashboard();
            } catch (err) {
                showToast(err.message);
            }
        });

        document.getElementById("accomplishmentReportForm").addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                const fd = new FormData();
                fd.append("month", document.getElementById("accMonth").value);
                fd.append("position", document.getElementById("accPosition").value);
                fd.append("report_file", document.getElementById("accFile").files[0]);
                await apiJson('intern_api.php', 'upload_accomplishment_report', fd);
                e.target.reset();
                showToast("Accomplishment report uploaded.");
                loadDashboard();
            } catch (err) {
                showToast(err.message);
            }
        });

        document.getElementById("accomplishmentLogForm").addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                await apiJson('intern_api.php', 'add_accomplishment_log', {
                    accrep_id: document.getElementById("accLogReportId").value,
                    acclog_text: document.getElementById("accLogText").value
                });
                e.target.reset();
                showToast("Accomplishment entry added.");
                loadDashboard();
            } catch (err) {
                showToast(err.message);
            }
        });

        document.getElementById("finalReportForm").addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                const fd = new FormData();
                fd.append("specialization", document.getElementById("finalSpecialization").value);
                fd.append("final_file", document.getElementById("finalFile").files[0]);
                await apiJson('intern_api.php', 'upload_final_report', fd);
                document.getElementById("finalFile").value = "";
                showToast("Final report submitted.");
                loadDashboard();
            } catch (err) {
                showToast(err.message);
            }
        });

        function handleLogout() {
            const tabId = getActiveTabId();

            fetch("getusertab.php", {
                method: "POST",
                body: new URLSearchParams({
                    action: "logout",
                    tabId: tabId
                })
            })
            .then(res => res.json())
            .then(data => {
                sessionStorage.removeItem("tabId");
                sessionStorage.removeItem("rias_tab");
                alert(data.message || "Logged out");
                window.location.replace('../login/login.php');
            });
        }

        window.addEventListener('resize', () => updateLayout(isCollapsed));
        loadDashboard();
    </script>
</body>
</html>
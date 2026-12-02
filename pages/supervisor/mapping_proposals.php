<?php
session_start();

$userId = (int)($_SESSION['user_id'] ?? 0);
$role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if ($userId <= 0 || !in_array($role, ['supervisor', 'industry partner'], true)) {
    header('Location: ../login/login.php');
    exit;
}

require __DIR__ . '/../../utilities/database/database.php';
$activeUser = $conn->prepare("
    SELECT 1
    FROM users u
    JOIN supervisors s ON s.user_id = u.user_id
    WHERE u.user_id = ?
      AND u.user_role = 'supervisor'
      AND COALESCE(u.user_is_archived, 0) = 0
    LIMIT 1
");
$activeUser->execute([$userId]);
if ($activeUser->fetchColumn() === false) {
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
    <title>Mapping Proposals - RIAS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="IPstyle.css">
    <style>
        .proposal-content { max-width: 1180px; margin: 0 auto; }
        .proposal-intro { margin: 0 0 18px; color: #555; line-height: 1.6; }
        .proposal-panel { padding: 22px; margin-bottom: 22px; }
        .proposal-panel h2 { margin: 0 0 12px; color: #1e3b99; font-size: 20px; }
        .proposal-note { padding: 12px 14px; margin: 0 0 18px; border-left: 4px solid #e19a27; background: #fff8eb; color: #493b22; line-height: 1.5; }
        .proposal-form-row { display: grid; gap: 7px; margin: 14px 0; }
        .proposal-form-row label { font-weight: 500; color: #333; }
        .proposal-form-row select, .proposal-form-row textarea { width: 100%; max-width: 760px; padding: 10px 12px; border: 1px solid #ccd2dc; border-radius: 5px; font: inherit; }
        .proposal-form-row textarea { min-height: 78px; resize: vertical; }
        .proposal-meta { margin: 12px 0; color: #59636f; font-size: 13px; }
        .proposal-status { margin: 0 0 16px; padding: 12px 14px; border-radius: 6px; line-height: 1.45; }
        .proposal-status--error { background: #fdecea; color: #a4262c; }
        .proposal-status--success { background: #e8f5e9; color: #216e39; }
        .proposal-status--info { background: #eef3fb; color: #294a79; }
        .proposal-table-wrap { overflow-x: auto; margin: 15px 0; }
        .proposal-table { width: 100%; border-collapse: collapse; min-width: 680px; }
        .proposal-table th, .proposal-table td { border: 1px solid #dfe3e9; padding: 10px; text-align: center; vertical-align: middle; }
        .proposal-table th { background: #f3f5f8; color: #303943; font-weight: 600; }
        .proposal-table th:first-child, .proposal-table td:first-child { min-width: 270px; text-align: left; }
        .proposal-table .proposal-so-heading { display: block; max-width: 230px; margin-top: 5px; color: #5b6470; font-size: 11px; font-weight: 400; line-height: 1.35; }
        .proposal-table input[type="checkbox"] { width: 18px; height: 18px; accent-color: #29429c; }
        .proposal-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
        .proposal-history { display: grid; gap: 10px; }
        .proposal-history-item { border: 1px solid #e0e4ea; border-radius: 6px; padding: 12px 14px; }
        .proposal-history-item strong { color: #303943; }
        .proposal-history-item p { margin: 6px 0 0; color: #59636f; line-height: 1.45; white-space: pre-wrap; }
        .proposal-empty { color: #66717d; padding: 12px 0; }
        [hidden] { display: none !important; }
        @media (max-width: 700px) {
            .main-content { padding: 22px 14px; }
            .proposal-panel { padding: 16px; }
        }
    </style>
</head>
<body>
    <header class="top-nav">
        <div class="logo-section">
            <div class="logo-rias">RIAS</div>
            <div class="logo-text"><span>Rams</span><span>Internship</span><span>Assessment System</span></div>
        </div>
        <div class="top-nav-right"><span class="role-text">INDUSTRY PARTNER</span></div>
    </header>

    <div class="layout-container">
        <aside class="sidebar" id="sidebar">
            <div class="nav-item" id="menuToggle">
                <svg viewBox="0 0 24 24"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
                <span class="nav-label">Menu</span>
            </div>
            <div class="nav-item" onclick="window.location.href='IP.php'">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span class="nav-label">Home</span>
            </div>
            <div class="nav-item" onclick="window.location.href='master_list.php'">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="nav-label">Master List</span>
            </div>
            <div class="nav-item active">
                <svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4m0-11-6.8 4"/></svg>
                <span class="nav-label">Mapping Proposal</span>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <div class="date-container"><h1 class="huge-date">CLO-to-SO Mapping Proposal</h1></div>
                <div class="header-links"><a href="../login/logout.php">Log out</a></div>
            </div>
            <div class="proposal-content">
                <p class="proposal-intro">Suggest changes to the PD’s current CLO-to-SO mapping for a program connected to one of your active internships. Your proposal does not change the official mapping unless the PD approves it.</p>
                <div class="proposal-note">If approved, your proposal becomes the new program-wide PD mapping. It applies to all internships that have not ended; completed internships keep their earlier mapping version.</div>
                <div id="proposalStatus" class="proposal-status proposal-status--info" role="status" aria-live="polite" hidden></div>

                <section class="panel proposal-panel">
                    <h2>Submit a Proposal</h2>
                    <div class="proposal-form-row">
                        <label for="internshipSelect">Active internship assignment</label>
                        <select id="internshipSelect"><option value="">Loading assignments…</option></select>
                    </div>
                    <div id="mappingEditor" hidden>
                        <div id="mappingMeta" class="proposal-meta"></div>
                        <p class="proposal-intro">Change only which current Student Outcomes are linked to each Course Learning Outcome. Outcome descriptions are controlled by the PD.</p>
                        <div class="proposal-table-wrap"><table id="proposalMappingTable" class="proposal-table"></table></div>
                        <div class="proposal-form-row">
                            <label for="proposalNote">Reason for the proposed changes (optional)</label>
                            <textarea id="proposalNote" maxlength="2000"></textarea>
                        </div>
                        <div class="proposal-actions">
                            <button type="button" class="view-btn" id="submitProposalButton">SUBMIT TO PD FOR REVIEW</button>
                        </div>
                    </div>
                </section>

                <section class="panel proposal-panel">
                    <h2>Your Submitted Proposals</h2>
                    <div id="proposalHistory" class="proposal-history"></div>
                </section>
            </div>
        </main>
    </div>

    <script src="mapping_proposals.js"></script>
</body>
</html>

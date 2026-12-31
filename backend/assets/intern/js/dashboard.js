/* =========================================================
   Dashboard loader
   ========================================================= */
async function loadDashboard() {
    try {
        const data = await apiJson('intern_api.php', 'dashboard');
        renderProfileAndPlacement(data.profile, data.placement);
        renderNotificationsAndEvents(data.notifications || [], data.events || []);
        renderProgressSection(data);
        renderPortfolioSection(data);
        renderEvaluationSection(data.evaluation || {});
    } catch (err) {
        console.warn('Dashboard load failed:', err.message);
        const tabId = getActiveTabId();
        try {
            const profData = await apiJson('get-user-tab.php', 'profile', { action: 'profile', tabId });
            if (profData.status === "success") {
                renderProfileAndPlacement(profData.user, null);
            } else {
                document.getElementById("fullname").innerText = "Not logged in";
            }
        } catch (fallbackErr) {
            console.warn('Fallback profile load failed:', fallbackErr.message);
            document.getElementById("fullname").innerText = "Not logged in";
        }
    }
}

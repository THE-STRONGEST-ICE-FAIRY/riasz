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
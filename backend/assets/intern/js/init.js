/* =========================================================
   Initialization & logout
   ========================================================= */
lucide.createIcons();
document.getElementById("date").innerText = formatDate();

function handleLogout() {
    const tabId = getActiveTabId();

    fetch("handler.php?target=get-user-tab", {
        method: "POST",
        headers: {
            "X-Tab-Id": tabId,
            "X-Requested-With": "rias-intern"
        },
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
        window.location.replace('../login.php');
    });
}

window.addEventListener('resize', () => updateLayout(isCollapsed));
loadDashboard();

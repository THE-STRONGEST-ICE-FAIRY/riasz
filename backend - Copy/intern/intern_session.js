/* =========================================================
   Session / Tab helpers
   ========================================================= */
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
            window.__riasUser = data.user;
            console.log("EMAIL:", data.user.user_email);
            console.log("ROLE:", data.user.user_role || data.user.role_id);
            console.log("HAS PASSWORD:", data.user.has_password);

            // Prompt first-time password setup.
            if (data.user.has_password === false) {
                const banner = document.getElementById("pwSetupBanner");
                if (banner) banner.hidden = false;
                if (!sessionStorage.getItem("rias_pwPrompted")) {
                    sessionStorage.setItem("rias_pwPrompted", "1");
                    openChangePasswordModal(true);
                }
            }
        } else {
            console.warn("NOT LOGGED IN FOR THIS TAB");
        }
    }).catch(() => {
        console.warn("FAILED TO CHECK CURRENT USER SESSION");
    });
});
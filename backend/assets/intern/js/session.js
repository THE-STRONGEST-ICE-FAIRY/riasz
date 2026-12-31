/* =========================================================
   Session / Tab helpers
   ========================================================= */
function getActiveTabId() {
    const params = new URLSearchParams(window.location.search);
    const t = (
        params.get("tabId") ||
        params.get("tab") ||
        sessionStorage.getItem("tabId") ||
        sessionStorage.getItem("rias_tab") ||
        ""
    ).trim();

    if (t) {
        sessionStorage.setItem("tabId", t);
        sessionStorage.setItem("rias_tab", t);
    }
    return t;
}

function getCurrentUser() {
    const tabId = getActiveTabId();
    if (!tabId) {
        return Promise.resolve({ status: "error", error: "Missing tab session." });
    }

    return fetch("handler.php?target=get-user-tab", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "rias-intern",
            "X-Tab-Id": tabId
        },
        body: new URLSearchParams({
            action: "me",
            tabId: tabId
        })
    })
    .then(async res => {
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            return { status: "error", httpStatus: res.status, ...data };
        }
        return data;
    });
}

window.addEventListener("DOMContentLoaded", () => {
    getCurrentUser().then(data => {
        if (data.status === "success" && data.user) {
            window.__riasUser = data.user;

            if (data.user.has_password === false) {
                const banner = document.getElementById("pwSetupBanner");
                if (banner) banner.hidden = false;
                if (!sessionStorage.getItem("rias_pwPrompted")) {
                    sessionStorage.setItem("rias_pwPrompted", "1");
                    if (typeof openChangePasswordModal === "function") {
                        openChangePasswordModal(true);
                    }
                }
            }
        } else {
            console.warn("NOT LOGGED IN FOR THIS TAB:", data.error || data.message || "");
            window.location.replace("../login.php");
        }
    }).catch(() => {
        console.warn("FAILED TO CHECK CURRENT USER SESSION");
    });
});

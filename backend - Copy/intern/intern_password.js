/* =========================================================
   Change Password modal
   ========================================================= */
function openChangePasswordModal(isFirstTime) {
    const u = window.__riasUser;
    // Current password is required unless we KNOW the user has none yet.
    const hasPassword = !u || u.has_password !== false;

    const currentGroup = document.getElementById("currentPasswordGroup");
    const currentInput = document.getElementById("cpCurrent");
    if (hasPassword) {
        currentGroup.style.display = "";
        currentInput.required = true;
    } else {
        currentGroup.style.display = "none";
        currentInput.required = false;
    }
    currentInput.value = "";
    document.getElementById("cpNew").value = "";
    document.getElementById("cpConfirm").value = "";

    const modal = document.getElementById("changePasswordModal");
    modal.hidden = false;
    modal.classList.add("open");
    setTimeout(() => {
        (hasPassword ? currentInput : document.getElementById("cpNew")).focus();
    }, 60);
}

function closeChangePasswordModal() {
    const modal = document.getElementById("changePasswordModal");
    modal.hidden = true;
    modal.classList.remove("open");
}

trapBackdrop(document.getElementById("changePasswordModal"), closeChangePasswordModal);

document.getElementById("changePasswordForm").addEventListener("submit", async function (e) {
    e.preventDefault();
    const newPw = document.getElementById("cpNew").value;
    const confirmPw = document.getElementById("cpConfirm").value;
    if (newPw !== confirmPw) {
        showToast("New password and confirmation do not match.");
        return;
    }
    if (newPw.length < 8) {
        showToast("Password must be at least 8 characters.");
        return;
    }

    const submitBtn = e.target.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = "Saving…";

    try {
        const res = await fetch("../login/changepassword.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                tabId: getActiveTabId(),
                current_password: document.getElementById("cpCurrent").value,
                new_password: newPw,
                confirm_password: confirmPw
            })
        });
        let data;
        try { data = await res.json(); } catch { data = { status: "error", message: "Unexpected response from server." }; }
        if (!res.ok || data.status !== "success") {
            throw new Error(data.message || "Could not change password.");
        }
        showToast(data.message || "Password updated.");
        closeChangePasswordModal();
        const banner = document.getElementById("pwSetupBanner");
        if (banner) banner.hidden = true;
        if (window.__riasUser) window.__riasUser.has_password = true;
    } catch (err) {
        showToast(err.message || "Could not change password.");
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = "Save New Password";
    }
});
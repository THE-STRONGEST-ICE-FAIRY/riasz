/* =========================================================
   Profile editing modal
   ========================================================= */
function editProfile() {
    const tabId = getActiveTabId();
    fetch("handler.php?target=get-user-tab", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Tab-Id": tabId,
            "X-Requested-With": "rias-intern"
        },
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

    fetch("handler.php?target=get-user-tab", {
        method: "POST",
        headers: {
            "X-Tab-Id": tabId,
            "X-Requested-With": "rias-intern"
        },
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

trapBackdrop(document.getElementById("editProfileModal"), closeEditProfileModal);

/* =========================================================
   Officer notification modal
   ========================================================= */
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

trapBackdrop(document.getElementById("officerModal"), closeOfficerModal);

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
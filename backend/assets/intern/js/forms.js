/* =========================================================
   Form handlers (status, attendance, accomplishment, final report)
   ========================================================= */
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
/* =========================================================
   Render functions
   ========================================================= */
function renderProfileAndPlacement(user, placement) {
    if (!user) {
        document.getElementById("fullname").innerText = "Not logged in";
        return;
    }

    // Keep user object accessible for password.js modal logic
    window.__riasUser = user;

    // Show password setup banner ONLY when:
    // 1. User has no password set yet
    // 2. User logged in via OTP
    // 3. Banner has not been dismissed in this tab
    const banner = document.getElementById("pwSetupBanner");
    if (banner) {
        let dismissed = false;
        try {
            dismissed = sessionStorage.getItem("rias_pw_banner_dismissed_" + getActiveTabId()) === "1";
        } catch {
            dismissed = false;
        }
        const shouldShow = user.has_password === false && user.login_method === "otp" && !dismissed;
        banner.hidden = !shouldShow;
    }

    const fullName = [user.user_first_name, user.user_last_name].filter(Boolean).join(" ").trim() || user.user_email || "Intern";
    document.getElementById("greeting").innerText = "Good " + getTimeGreeting() + ", " + (user.user_first_name || "Intern") + "!";
    document.getElementById("fullname").innerText = fullName;
    document.getElementById("givenid").innerText = user.schooluser_given_id || user.intern_student_num || "";
    document.getElementById("schoolprogram").innerText = (user.school_name || "School not set") + " - " + (user.program_name || "Program not set");

    document.getElementById("infoEmail").innerText = user.user_email || "—";
    document.getElementById("infoContact").innerText = user.user_contact_num || "—";
    document.getElementById("infoGender").innerText = user.intern_gender || user.user_sex || "—";
    document.getElementById("infoBirthdate").innerText = user.intern_birthdate || user.user_birthdate || "—";
    const addrParts = [user.intern_city, user.intern_province_or_state, user.intern_postal_code, user.intern_country].filter(Boolean);
    document.getElementById("infoAddress").innerText = addrParts.length ? addrParts.join(", ") : "—";

    const initials = ((user.user_first_name?.[0] || "") + (user.user_last_name?.[0] || "")).toUpperCase() || "IN";
    const photoPath = user.profile_photo || user.user_profile_pic || "";
    const photoEl = document.getElementById("profilePhoto");
    if (photoPath && photoPath.trim() !== "") {
        photoEl.src = photoPath.startsWith("http") ? photoPath : "../../../" + photoPath;
        profileTrigger.innerHTML = `<img src="${escapeHtml(photoEl.src)}" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">`;
    } else {
        photoEl.src = "https://placehold.co/120x120?text=No+Image";
        profileTrigger.textContent = initials;
    }

    const badge = document.getElementById("placementBadge");
    if (placement && placement.internship_id) {
        badge.textContent = "Active Placement";
        badge.className = "badge badge-active";
        document.getElementById("placeCompany").textContent = placement.company_name || "—";
        document.getElementById("placeDepartment").textContent = placement.department_name || "—";
        document.getElementById("placeSupervisor").textContent = placement.supervisor_name || "—";
        document.getElementById("placeSupervisorEmail").textContent = placement.supervisor_email || "—";
        document.getElementById("placeRole").textContent = placement.internship_job_role || "—";
        document.getElementById("placeYear").textContent = placement.internship_year || "—";
        document.getElementById("placeStart").textContent = placement.internship_start_date || "—";
        document.getElementById("placeEnd").textContent = placement.internship_end_date || "—";
        if (!document.getElementById("attPosition").value) {
            document.getElementById("attPosition").value = placement.internship_job_role || "";
        }
        if (!document.getElementById("accPosition").value) {
            document.getElementById("accPosition").value = placement.internship_job_role || "";
        }
    } else {
        badge.textContent = "Pending Assignment";
        badge.className = "badge badge-archived";
    }
}

function renderNotificationsAndEvents(notifs, events) {
    const unread = notifs.filter(n => Number(n.notifrecip_is_read) === 0).length;
    const badge = document.getElementById("notifBadge");
    badge.textContent = unread;
    badge.classList.toggle("show", unread > 0);
    document.getElementById("notifCountLabel").textContent = notifs.length;
    document.getElementById("eventCountLabel").textContent = events.length;

    const nList = document.getElementById("notifList");
    if (!notifs.length) {
        nList.innerHTML = '<div class="empty-state">No notifications.</div>';
    } else {
        nList.innerHTML = notifs.map(n => `
            <div class="notif-pop-item ${Number(n.notifrecip_is_read) === 0 ? 'unread' : ''}" data-nid="${n.notif_id}">
                <div style="font-size:13px;font-weight:600;">${escapeHtml(n.notif_subject || 'Notification')}</div>
                <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">${escapeHtml(n.notif_message || '')}</div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">${escapeHtml(n.notif_date_created || '')}</div>
            </div>
        `).join('');
        nList.querySelectorAll('.notif-pop-item').forEach(el => {
            el.addEventListener('click', async () => {
                await apiJson('intern_api.php', 'mark_notification_read', { notif_id: el.dataset.nid });
                loadDashboard();
            });
        });
    }

    const eList = document.getElementById("eventList");
    if (!events.length) {
        eList.innerHTML = '<div class="empty-state">No upcoming events.</div>';
    } else {
        eList.innerHTML = events.map(ev => `
            <div class="notif-pop-item">
                <div style="font-size:13px;font-weight:600;">${escapeHtml(ev.event_title)}</div>
                <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">${escapeHtml(ev.event_description || '')}</div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">${escapeHtml(ev.event_date)} • ${escapeHtml(ev.event_location || 'TBA')}</div>
            </div>
        `).join('');
    }
}

function renderProgressSection(data) {
    const attReports = data.attendance_reports || [];
    const attLogs = data.attendance_logs || [];
    const accReports = data.accomplishment_reports || [];
    const accLogs = data.accomplishment_logs || [];
    const narratives = data.narratives || [];
    const answered = narratives.filter(n => n.finalnarrative_answer && n.finalnarrative_answer.trim() !== '').length;

    document.getElementById("statAttReports").textContent = attReports.length;
    document.getElementById("statAttLogs").textContent = `${attLogs.length} daily logs`;
    document.getElementById("statAccReports").textContent = accReports.length;
    document.getElementById("statAccLogs").textContent = `${accLogs.length} entries logged`;
    document.getElementById("statFinalStatus").textContent = data.final_report ? "Submitted" : "Pending";
    document.getElementById("statNarratives").textContent = `${answered} / ${narratives.length} answered`;

    const grades = data.evaluation?.grades;
    document.getElementById("statGrade").textContent = grades?.total_grade ?? "—";
    document.getElementById("statGradeSub").textContent = grades
        ? `Sup: ${grades.supervisor_grade ?? '—'} | IO: ${grades.io_grade ?? '—'}`
        : "Awaiting grading";

    const timeline = document.getElementById("statusTimeline");
    const statuses = data.statuses || [];
    if (!statuses.length) {
        timeline.innerHTML = '<div class="empty-state">No status updates recorded yet.</div>';
    } else {
        timeline.innerHTML = statuses.map(st => `
            <div class="timeline-item">
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
                    <strong>${escapeHtml(st.status_text)}</strong>
                    <span style="font-size:12px;color:var(--text-muted);">${escapeHtml(st.status_date_created)}</span>
                </div>
                <p style="font-size:13px;color:var(--text-muted);margin-top:4px;">${escapeHtml(st.status_remarks || '')}</p>
            </div>
        `).join('');
    }
}

function renderPortfolioSection(data) {
    const attReports = data.attendance_reports || [];
    const attLogs = data.attendance_logs || [];
    const attSelect = document.getElementById("attLogReportId");
    attSelect.innerHTML = '<option value="">Select report...</option>' +
        attReports.map(r => `<option value="${r.attrep_id}">${escapeHtml(r.attrep_month)} — ${escapeHtml(r.attrep_filename)}</option>`).join('');

    document.getElementById("attendanceReportsTable").innerHTML = attReports.length
        ? attReports.map(r => {
            const count = attLogs.filter(l => Number(l.attrep_id) === Number(r.attrep_id)).length;
            return `<tr>
                <td><strong>${escapeHtml(r.attrep_month)}</strong></td>
                <td>${escapeHtml(r.attrep_position)}</td>
                <td><a href="${escapeHtml(r.attrep_file_path)}" target="_blank">${escapeHtml(r.attrep_filename)}</a></td>
                <td>${escapeHtml(r.attrep_date_uploaded)}</td>
                <td><span class="badge badge-info">${count} logs</span></td>
            </tr>`;
        }).join('')
        : '<tr><td colspan="5" class="empty-state">No attendance reports uploaded yet.</td></tr>';

    document.getElementById("attendanceLogsTable").innerHTML = attLogs.length
        ? attLogs.map(l => `<tr>
            <td>${escapeHtml(l.attrep_month || ('Report #' + l.attrep_id))}</td>
            <td>${escapeHtml(l.attlog_date)}</td>
            <td>${escapeHtml(l.attlog_time_in)}</td>
            <td>${escapeHtml(l.attlog_time_out)}</td>
        </tr>`).join('')
        : '<tr><td colspan="4" class="empty-state">No daily attendance logs recorded yet.</td></tr>';

    const accReports = data.accomplishment_reports || [];
    const accLogs = data.accomplishment_logs || [];
    const accSelect = document.getElementById("accLogReportId");
    accSelect.innerHTML = '<option value="">Select report...</option>' +
        accReports.map(r => `<option value="${r.accrep_id}">${escapeHtml(r.accrep_month)} — ${escapeHtml(r.accrep_filename)}</option>`).join('');

    document.getElementById("accomplishmentReportsTable").innerHTML = accReports.length
        ? accReports.map(r => {
            const count = accLogs.filter(l => Number(l.accrep_id) === Number(r.accrep_id)).length;
            return `<tr>
                <td><strong>${escapeHtml(r.accrep_month)}</strong></td>
                <td>${escapeHtml(r.accrep_position)}</td>
                <td><a href="${escapeHtml(r.accrep_file_path)}" target="_blank">${escapeHtml(r.accrep_filename)}</a></td>
                <td>${escapeHtml(r.accrep_date_uploaded)}</td>
                <td><span class="badge badge-info">${count} entries</span></td>
            </tr>`;
        }).join('')
        : '<tr><td colspan="5" class="empty-state">No accomplishment reports uploaded yet.</td></tr>';

    document.getElementById("accomplishmentLogsTable").innerHTML = accLogs.length
        ? accLogs.map(l => `<tr>
            <td>${escapeHtml(l.accrep_month || ('Report #' + l.accrep_id))}</td>
            <td>${escapeHtml(l.acclog_text)}</td>
        </tr>`).join('')
        : '<tr><td colspan="2" class="empty-state">No accomplishment entries logged yet.</td></tr>';

    const fr = data.final_report;
    const frBadge = document.getElementById("finalReportBadge");
    const frBox = document.getElementById("existingFinalReport");
    if (fr) {
        frBadge.textContent = "Submitted";
        frBadge.className = "badge badge-active";
        document.getElementById("finalSpecialization").value = fr.finalreport_specialization || "";
        frBox.innerHTML = `
            <div style="padding:10px 12px;background:var(--bg-gray);border:1px solid var(--border-gray);border-radius:8px;">
                <strong>Current File:</strong> <a href="${escapeHtml(fr.finalreport_file_path)}" target="_blank">${escapeHtml(fr.finalreport_filename)}</a>
                <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">Specialization: ${escapeHtml(fr.finalreport_specialization)} • Uploaded: ${escapeHtml(fr.finalreport_date_uploaded)}</div>
            </div>`;
    } else {
        frBadge.textContent = "Not Uploaded";
        frBadge.className = "badge badge-archived";
        frBox.innerHTML = "";
    }

    const narratives = data.narratives || [];
    const narContainer = document.getElementById("narrativesContainer");
    if (!narratives.length) {
        narContainer.innerHTML = '<div class="empty-state">No narrative prompts configured yet.</div>';
    } else {
        narContainer.innerHTML = narratives.map((n, idx) => `
            <form class="narrative-form" data-content-id="${n.finalpapercontent_id}" style="margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--border-gray);">
                <div class="form-group">
                    <label>${idx + 1}. ${escapeHtml(n.finalpapercontent_question)}</label>
                    <textarea name="answer" placeholder="Write your response...">${escapeHtml(n.finalnarrative_answer || '')}</textarea>
                </div>
                <button type="submit" class="btn btn-outline btn-sm">Save Response</button>
            </form>
        `).join('');

        narContainer.querySelectorAll('.narrative-form').forEach(form => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    await apiJson('intern_api.php', 'save_narrative', {
                        finalpapercontent_id: form.dataset.contentId,
                        answer: form.querySelector('textarea').value
                    });
                    showToast('Narrative response saved.');
                    loadDashboard();
                } catch (err) {
                    showToast(err.message);
                }
            });
        });
    }
}

function renderEvaluationSection(ev) {
    const g = ev?.grades;
    document.getElementById("evalSupGrade").textContent = g?.supervisor_grade ?? "—";
    document.getElementById("evalSupDate").textContent = g?.supervisor_date_graded ? `Graded on ${g.supervisor_date_graded}` : "Not yet graded";
    document.getElementById("evalIoGrade").textContent = g?.io_grade ?? "—";
    document.getElementById("evalIoDate").textContent = g?.io_date_graded ? `Graded on ${g.io_date_graded}` : "Not yet graded";
    document.getElementById("evalTotalGrade").textContent = g?.total_grade ?? "—";

    const scores = ev?.assessment_scores || [];
    document.getElementById("assessmentGradesTable").innerHTML = scores.length
        ? scores.map(s => `<tr>
            <td>${escapeHtml(s.assessmentcontent_text)}</td>
            <td><strong>${escapeHtml(s.assessmentgrade_score)}</strong></td>
        </tr>`).join('')
        : '<tr><td colspan="2" class="empty-state">No rubric scores recorded yet.</td></tr>';

    const feedbacks = ev?.feedback || [];
    document.getElementById("feedbackList").innerHTML = feedbacks.length
        ? feedbacks.map(f => `
            <div style="padding:12px;border:1px solid var(--border-gray);border-radius:8px;margin-bottom:10px;">
                <div style="font-weight:600;font-size:13px;margin-bottom:4px;">${escapeHtml(f.assessmentfeedback_question || 'Evaluator Remark')}</div>
                <div style="font-size:14px;color:var(--text-muted);">${escapeHtml(f.feedback_answer || '')}</div>
            </div>
        `).join('')
        : '<div class="empty-state">No feedback responses available yet.</div>';
}

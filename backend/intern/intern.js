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

/* =========================================================
   Main app
   ========================================================= */
lucide.createIcons();

const sidebar = document.getElementById('sidebar');
const mainContent = document.getElementById('mainContent');
const sidebarToggle = document.getElementById('sidebarToggle');
const profileTrigger = document.getElementById('profileTrigger');
const profilePanel = document.getElementById('profilePanel');
const profileMenuContainer = document.getElementById('profileMenu');
const navButtons = document.querySelectorAll('#mainNav .sidebar-item');

let isCollapsed = true;

/* Backdrop-click close: only when BOTH press and release are on the backdrop
   itself. Pressing inside the modal and releasing outside no longer closes it. */
function trapBackdrop(modalEl, closeFn) {
    let downOn = false;
    modalEl.addEventListener('mousedown', e => { downOn = (e.target === modalEl); });
    modalEl.addEventListener('mouseup', e => {
        if (downOn && e.target === modalEl) closeFn();
        downOn = false;
    });
}

function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function updateLayout(collapsedState) {
    isCollapsed = collapsedState;
    const isMobile = window.innerWidth < 768;

    if (isCollapsed) {
        sidebar.classList.add('sidebar-collapsed');
        sidebar.classList.remove('sidebar-expanded');
        mainContent.style.transform = 'translateX(0)';
    } else {
        sidebar.classList.add('sidebar-expanded');
        sidebar.classList.remove('sidebar-collapsed');
        if (isMobile) {
            mainContent.style.transform = 'translateX(256px)';
        } else {
            mainContent.style.transform = 'translateX(176px)';
        }
    }
}

sidebarToggle.addEventListener('click', () => {
    updateLayout(!isCollapsed);
});

sidebar.addEventListener('mouseleave', () => {
    if (!isCollapsed) updateLayout(true);
});

function showPage(pageId) {
    document.querySelectorAll('main > section').forEach(sec => sec.classList.remove('active'));
    const targetSection = document.getElementById(pageId);
    if (targetSection) targetSection.classList.add('active');

    navButtons.forEach(btn => {
        if (btn.getAttribute('data-page') === pageId) {
            btn.classList.add('nav-active');
        } else {
            btn.classList.remove('nav-active');
        }
    });

    if (window.innerWidth < 768) updateLayout(true);
}

navButtons.forEach(button => {
    button.addEventListener('click', () => {
        showPage(button.getAttribute('data-page'));
    });
});

document.querySelectorAll('.subtab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.subtab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.subtab-panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(btn.dataset.ptab).classList.add('active');
    });
});

profileTrigger.addEventListener('click', (e) => {
    e.stopPropagation();
    profilePanel.classList.toggle('show');
});

profileMenuContainer.addEventListener('mouseleave', () => {
    profilePanel.classList.remove('show');
});

const notifBellBtn = document.getElementById('notifBellBtn');
const notifPopover = document.getElementById('notifPopover');
notifBellBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    notifPopover.classList.toggle('open');
});
document.addEventListener('click', (e) => {
    if (!notifPopover.contains(e.target) && e.target !== notifBellBtn) {
        notifPopover.classList.remove('open');
    }
});
document.querySelectorAll('.notif-pop-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.notif-pop-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        const isNotifs = tab.dataset.ntab === 'notifs';
        document.getElementById('notifList').style.display = isNotifs ? 'flex' : 'none';
        document.getElementById('eventList').style.display = isNotifs ? 'none' : 'flex';
    });
});

function getTimeGreeting() {
    const hour = new Date().getHours();
    if (hour < 12) return "Morning";
    if (hour < 18) return "Afternoon";
    return "Evening";
}

function formatDate() {
    const d = new Date();
    return d.toLocaleDateString("en-US", {
        weekday: "long",
        month: "long",
        day: "2-digit",
        year: "numeric"
    });
}

document.getElementById("date").innerText = formatDate();

async function apiJson(endpoint, action, payload = null) {
    const tabId = getActiveTabId();
    const url = new URL(endpoint, window.location.href);
    url.searchParams.set('action', action);
    if (tabId) url.searchParams.set('tabId', tabId);

    const opts = { method: 'GET' };
    if (payload instanceof FormData) {
        opts.method = 'POST';
        if (tabId && !payload.has('tabId')) payload.append('tabId', tabId);
        opts.body = payload;
    } else if (payload !== null) {
        opts.method = 'POST';
        opts.headers = { 'Content-Type': 'application/json' };
        opts.body = JSON.stringify({ ...payload, tabId });
    }

    const res = await fetch(url.toString(), opts);
    const data = await res.json();
    if (!res.ok || data.status === 'error' || data.error) {
        throw new Error(data.error || data.message || 'Request failed');
    }
    return data;
}

function renderProfileAndPlacement(user, placement) {
    if (!user) {
        document.getElementById("fullname").innerText = "Not logged in";
        return;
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
        photoEl.src = photoPath.startsWith("http") ? photoPath : "../../" + photoPath;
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

function editProfile() {
    const tabId = getActiveTabId();
    fetch("getusertab.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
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

    fetch("getusertab.php", {
        method: "POST",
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

/* ---------------------------------------------------------
   Change Password modal (new)
   --------------------------------------------------------- */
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

function handleLogout() {
    const tabId = getActiveTabId();

    fetch("getusertab.php", {
        method: "POST",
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
        window.location.replace('../login/login.php');
    });
}

window.addEventListener('resize', () => updateLayout(isCollapsed));
loadDashboard();
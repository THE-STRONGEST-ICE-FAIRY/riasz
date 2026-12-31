// =========================================================================
// officer_core.js
// Shared constants, session/auth handling, API wrappers, UI helpers,
// modal machinery, and lookup data (schools & programs).
// Load with `defer` after datatable.js (el(), setParams(), DataTable live there).
// =========================================================================

// =========================================================================
// Helpers  (el(), setParams(), DataTable live in datatable.js)
// =========================================================================

const API_INTERNS = 'api_interns.php';
const API_COMPANIES = 'api_companies.php';
const API_DEPTS = 'api_departments_supervisors.php';
const API_LOOKUPS = 'api_lookups.php';
const API_PROGRESS = 'api_progress.php';
const API_RUBRICS = 'api_rubrics.php';
const API_REPORTS = 'api_reports.php';
const API_OFFICER_USERS = 'officer_users.php';
const CHANGE_PASSWORD_URL = '../login/changepassword.php';
const LOGIN_URL = '../login/';

const ROLE_LABELS = { officer: 'Officer', program: 'Program Director', executive: 'Executive Director', admin: 'Admin' };

// -------------------------------------------------------------------------
// Session-expired handling
// -------------------------------------------------------------------------
// The officer page has *two* independent "logged in" states:
//   1. Client-side: sessionStorage.tabId (restored by a tab-group reopen)
//   2. Server-side: $_SESSION['accounts'][tabId] (PHP session, GC'd after
//      session.gc_maxlifetime or lost when the PHPSESSID cookie disappears)
// A restored tab group brings back #1 but not #2 — every API call then
// returns 401 "Not authenticated." Previously those 401s were swallowed as
// toasts and the UI kept pretending to be logged in. Now the first 401
// bounces the tab to the login page and clears the stale tabId.
let redirectingToLogin = false;

function handleAuthFailure(detail) {
    if (redirectingToLogin) return;
    redirectingToLogin = true;
    try {
        sessionStorage.removeItem('tabId');
        sessionStorage.removeItem('loggedIn');
    } catch (e) { /* sessionStorage may be unavailable in some privacy modes */ }
    console.warn('Auth failure — redirecting to sign-in.', detail || '');
    window.location.replace(LOGIN_URL);
}

function isAuthFailure(res) {
    // officer_users.php uses ou_fail(..., 401) for both `not authenticated`
    // and `tab_expired`; 403 is "wrong role" and must NOT log the user out.
    return res.status === 401;
}

// Tab-aware: every request carries this tab's tabId so the server can pick
// the correct account out of $_SESSION['accounts'][tabId]. Set by app.js on
// the login page in this same tab (sessionStorage is per-tab).
function getTabId() {
    try { return sessionStorage.getItem('tabId') || ''; } catch (e) { return ''; }
}

function withTabId(url) {
    const tid = getTabId();
    if (!tid) return url;
    // don't double-add if already present
    if (/[?&]tabId=/.test(url)) return url;
    return url + (url.indexOf('?') === -1 ? '?' : '&') + 'tabId=' + encodeURIComponent(tid);
}

function apiRequest(url, payload) {
    const tid = getTabId();
    if (payload === undefined) {
        // GET — tabId goes on the query string
        url = withTabId(url);
    } else {
        // POST — tabId merges into the JSON body
        payload = Object.assign({ tabId: tid }, payload);
    }
    const opts = payload === undefined
        ? { credentials: 'same-origin' }
        : {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        };
    return fetch(url, opts).then(async res => {
        const text = await res.text();
        let json = null;
        try {
            json = JSON.parse(text);
        } catch (e) {
            console.error('Invalid JSON from server:', text);
            if (isAuthFailure(res)) {
                handleAuthFailure('HTTP 401 (non-JSON body)');
                throw new Error('Your session has expired. Redirecting to sign in…');
            }
            throw new Error(res.ok ? 'The server sent an unexpected response.' : 'HTTP ' + res.status);
        }
        if (isAuthFailure(res)) {
            handleAuthFailure(json && json.message);
            throw new Error((json && json.message) || 'Your session has expired. Redirecting to sign in…');
        }
        return json;
    });
}
const apiGet = url => apiRequest(url);
const apiPost = (url, payload) => apiRequest(url, payload);

function apiUpload(url, formData) {
    const tid = getTabId();
    if (tid && !formData.has('tabId')) formData.append('tabId', tid);
    return fetch(url, { method: 'POST', credentials: 'same-origin', body: formData }).then(async res => {
        const text = await res.text();
        let json = null;
        try {
            json = JSON.parse(text);
        } catch (e) {
            console.error('Invalid JSON from upload:', text);
            if (isAuthFailure(res)) {
                handleAuthFailure('HTTP 401 (non-JSON upload response)');
                throw new Error('Your session has expired. Redirecting to sign in…');
            }
            throw new Error(res.ok ? 'The server sent an unexpected response.' : 'HTTP ' + res.status);
        }
        if (isAuthFailure(res)) {
            handleAuthFailure(json && json.message);
            throw new Error((json && json.message) || 'Your session has expired. Redirecting to sign in…');
        }
        return json;
    });
}

function expectSuccess(data) {
	if (!data || data.success === false) throw new Error((data && data.message) || 'Request failed.');
	return data;
}

function makeBtn(label, cls, onClick) {
	const b = document.createElement('button');
	b.type = 'button';
	b.textContent = label;
	b.className = 'btn btn-sm ' + cls;
	b.addEventListener('click', onClick);
	return b;
}

function toast(message, type) {
	const host = document.getElementById('toastHost');
	if (!host) return;
	const t = el('div', 'toast ' + (type || ''), message);
	host.appendChild(t);
	setTimeout(() => t.remove(), 4000);
}

function fmtDay(s) {
	const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(s || ''));
	if (!m) return '—';
	const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
	return d.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
}

function mutedText(t) { return el('span', 'muted', t); }

function statusBadge(text) {
	return el('span', 'badge ' + (text === 'OK' || text === 'Active' ? 'badge-active' : 'badge-archived'), text || '—');
}

const numOrBlank = v => (v === null || v === undefined || v === '') ? '' : Number(v);
const numSort = v => (v === null || v === undefined || v === '') ? -Infinity : Number(v);

// =========================================================================
// Modals
// =========================================================================

const MODAL_PARTS = { dynModal: ['dynTitle', 'dynBody'], subModal: ['subTitle', 'subBody'] };

function openModal(id) {
	const m = document.getElementById(id);
	if (!m) return;
	m.hidden = false;
	document.body.classList.add('modal-open');
	const f = m.querySelector('input:not([type=hidden]):not([type=file]), select');
	if (f) f.focus();
}

function closeModal(id) {
	const m = document.getElementById(id);
	if (m) m.hidden = true;
	if (!document.querySelector('.modal-backdrop:not([hidden])')) document.body.classList.remove('modal-open');
}

function showDyn(title, bodyNode, opts) {
	opts = opts || {};
	const id = opts.id || 'dynModal';
	const [titleId, bodyId] = MODAL_PARTS[id];
	document.getElementById(titleId).textContent = title;
	document.getElementById(bodyId).replaceChildren(bodyNode);
	document.getElementById(id).querySelector('.modal').classList.toggle('wide', !!opts.wide);
	openModal(id);
}

// Backdrop-click close only fires when BOTH the press and the release happen
// on the backdrop itself. Pressing inside the modal and dragging out no longer
// closes it. Applies to every modal on the page.
let officerBackdropPress = null;
document.addEventListener('mousedown', e => {
	officerBackdropPress = e.target.classList.contains('modal-backdrop') ? e.target : null;
});
document.addEventListener('mouseup', e => {
	if (officerBackdropPress && e.target === officerBackdropPress) closeModal(officerBackdropPress.id);
	officerBackdropPress = null;
});

document.addEventListener('click', e => {
	const closer = e.target.closest('[data-close-modal]');
	if (closer) closeModal(closer.closest('.modal-backdrop').id);

	const v = e.target.closest('[data-ml-view]');
	if (v) showMasterlistView(v.dataset.mlView);

	const a = e.target.closest('[data-act]');
	if (a) {
		const acts = {
			'add-interns': () => openBulkAdd('interns'),
			'add-companies': () => openBulkAdd('companies')
		};
		if (acts[a.dataset.act]) acts[a.dataset.act]();
	}
});

document.addEventListener('keydown', e => {
	if (e.key !== 'Escape') return;
	const open = [...document.querySelectorAll('.modal-backdrop:not([hidden])')].pop();
	if (open) closeModal(open.id);
});

function setSelectOptions(select, options, value, placeholder) {
	select.replaceChildren();
	if (placeholder !== undefined) {
		const ph = document.createElement('option');
		ph.value = '';
		ph.textContent = placeholder;
		select.appendChild(ph);
	}
	options.forEach(o => {
		const opt = document.createElement('option');
		opt.value = String(o.value);
		opt.textContent = o.label;
		select.appendChild(opt);
	});
	select.value = value === undefined || value === null ? '' : String(value);
}

// Builds a form inside a dialog. Field types: text (default), email, date,
// number, password, select, file. `extraActions` are inserted before Cancel —
// used by editOfficerSelf to surface the Change Password button.
function formModal(opts) {
	const modalId = opts.modal || 'dynModal';
	const form = el('form', 'stacked-form flat' + (opts.columns === 2 ? ' two-col' : ''));

	opts.fields.forEach(f => {
		const wrap = el('div', 'fm-field' + (f.full ? ' fm-full' : ''));
		const label = el('label', null, f.label + (f.required ? ' *' : ''));
		const fieldId = 'fm_' + modalId + '_' + f.name;
		label.htmlFor = fieldId;

		let input;
		if (f.type === 'select') {
			input = document.createElement('select');
			setSelectOptions(input, f.options || [], f.value, f.placeholder || 'Select…');
		} else if (f.type === 'file') {
			input = document.createElement('input');
			input.type = 'file';
			if (f.accept) input.accept = f.accept;
		} else {
			input = document.createElement('input');
			input.type = f.type || 'text';
			input.value = f.value === null || f.value === undefined ? '' : f.value;
		}
		input.id = fieldId;
		input.name = f.name;
		if (f.required) input.required = true;
		if (f.attrs) Object.entries(f.attrs).forEach(([k, v]) => input.setAttribute(k, v));

		wrap.append(label, input);
		form.appendChild(wrap);
	});

	const actions = el('div', 'modal-actions');
	const extras = typeof opts.extraActions === 'function' ? opts.extraActions() : (opts.extraActions || []);
	extras.forEach(x => { if (x) actions.appendChild(x); });
	const cancel = makeBtn('Cancel', 'btn-outline', () => closeModal(modalId));
	const save = el('button', 'btn btn-primary', opts.submit || 'Save changes');
	save.type = 'submit';
	actions.append(cancel, save);
	form.appendChild(actions);

	form.addEventListener('submit', e => {
		e.preventDefault();
		save.disabled = true;
		opts.onSubmit(Object.fromEntries(new FormData(form)))
			.then(() => closeModal(modalId))
			.catch(err => toast(err.message, 'error'))
			.finally(() => { save.disabled = false; });
	});
	showDyn(opts.title, form, { id: modalId, wide: !!opts.wide });
	return form;
}

// =========================================================================
// Lookups (schools and programs, used by the edit dialog and bulk add)
// =========================================================================

let lookups = { schools: [], programs: [] };
let lookupsLoaded = false;

function loadLookups() {
	return Promise.all([
		apiGet(API_LOOKUPS + '?type=schools'),
		apiGet(API_LOOKUPS + '?type=programs')
	]).then(([schools, programs]) => {
		if (!Array.isArray(schools) || !Array.isArray(programs)) throw new Error('Could not load schools and programs.');
		lookups = { schools, programs };
		lookupsLoaded = true;
		fillSchoolList();
		return lookups;
	});
}

function programsOfSchool(schoolId) {
	return lookups.programs.filter(p => String(p.school_id) === String(schoolId));
}

function findSchoolByName(name) {
	const n = String(name || '').trim().toLowerCase();
	return lookups.schools.find(s => String(s.school_name).trim().toLowerCase() === n) || null;
}

function findProgram(schoolId, programName) {
	const n = String(programName || '').trim().toLowerCase();
	return programsOfSchool(schoolId).find(p => String(p.program_name).trim().toLowerCase() === n) || null;
}

function fillSchoolList() {
	const dl = document.getElementById('bulkSchoolList');
	if (!dl) return;
	dl.replaceChildren();
	lookups.schools.forEach(s => {
		const o = document.createElement('option');
		o.value = s.school_name;
		dl.appendChild(o);
	});
}
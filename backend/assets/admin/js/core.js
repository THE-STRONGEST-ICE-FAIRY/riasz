// =========================================================================
// Core helpers, constants, fetch wrappers, modals, avatar helpers
// =========================================================================

// Handler endpoints go through the admin proxy so app/ stays non-web-accessible.
const HANDLER            = 'handler.php?target=masterlist';
const USER_HANDLER       = 'handler.php?target=users';
const USER_TABLE_HANDLER = 'handler.php?target=user-table';
const BULK_HANDLER       = 'handler.php?target=bulk';
const LOGIN_URL          = '../login.php';
const LOGIN_HANDLER      = '../handler.php';
const CHANGE_PASSWORD_URL = '../change-password.php';

function getTabId() {
	try { return sessionStorage.getItem('tabId') || ''; } catch (e) { return ''; }
}

function goToLogin() {
	window.location.replace(LOGIN_URL);
}

function adminFetch(url, options) {
	const opts = Object.assign({}, options);
	opts.headers = Object.assign({}, opts.headers, { 'X-Tab-Id': getTabId() });
	return fetch(url, opts).then(res => {
		if (res.status === 401 || res.status === 403) {
			goToLogin();
			const err = new Error('Your session has ended. Please sign in again.');
			err.authFailed = true;
			throw err;
		}
		return res;
	});
}

function toFormData(params) {
	if (params instanceof FormData) return params;
	const fd = new FormData();
	Object.entries(params).forEach(([k, v]) => {
		if (Array.isArray(v)) v.forEach(x => fd.append(k + '[]', x));
		else fd.append(k, v);
	});
	return fd;
}

function postText(url, params) {
	return adminFetch(url, { method: 'POST', body: toFormData(params) }).then(async res => {
		const text = await res.text();
		if (!res.ok) throw new Error(text || 'HTTP ' + res.status);
		return text;
	});
}

function postJson(url, params) {
	return postText(url, params).then(text => {
		try { return JSON.parse(text); }
		catch (e) { console.error('Invalid JSON from server:', text); throw e; }
	});
}

function postRawJson(url, payload) {
	return adminFetch(url, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify(payload)
	}).then(async res => {
		const text = await res.text();
		let data;
		try { data = JSON.parse(text); }
		catch (e) { throw new Error(text || 'HTTP ' + res.status); }
		if (!res.ok || data.error) throw new Error(data.error || 'HTTP ' + res.status);
		return data;
	});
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

function fmtDate(s) {
	const d = s ? new Date(String(s).replace(' ', 'T')) : null;
	return d && !isNaN(d)
		? d.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })
		: '—';
}

const ROLE_LABELS = {
	officer: 'Officer', program: 'Program Director',
	executive: 'Executive Director', admin: 'Admin'
};

// === Avatar helpers ===
function initialsOf(name) {
	const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
	if (!parts.length) return '?';
	if (parts.length === 1) return parts[0][0].toUpperCase();
	return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

function renderAvatar(user, sizeClass) {
	const cls = 'user-avatar ' + (sizeClass || 'avatar-sm');
	const wrap = el('div', cls);
	const hasPhoto = user && user.profile_picture;
	if (hasPhoto) {
		const img = document.createElement('img');
		img.src = user.profile_picture;
		img.alt = ((user && user.name) || 'User') + ' profile picture';
		img.loading = 'lazy';
		img.onerror = () => wrap.replaceChildren(el('span', 'user-avatar-initials', initialsOf(user && user.name)));
		wrap.appendChild(img);
	} else {
		wrap.appendChild(el('span', 'user-avatar-initials', initialsOf(user && user.name)));
	}
	return wrap;
}

// =========================================================================
// Modals
// =========================================================================

function openModal(id) {
	const m = document.getElementById(id);
	if (!m) return;
	m.hidden = false;
	document.body.classList.add('modal-open');
	const f = m.querySelector('input:not([type=hidden]), select');
	if (f) f.focus();
}

function closeModal(id) {
	const m = document.getElementById(id);
	if (m) m.hidden = true;
	if (!document.querySelector('.modal-backdrop:not([hidden])')) document.body.classList.remove('modal-open');
}

function showDyn(title, bodyNode) {
	document.getElementById('dynTitle').textContent = title;
	document.getElementById('dynBody').replaceChildren(bodyNode);
	openModal('dynModal');
}

// Backdrop-click close: only when BOTH press and release are on the backdrop.
let adminBackdropPress = null;
document.addEventListener('mousedown', e => {
	adminBackdropPress = e.target.classList.contains('modal-backdrop') ? e.target : null;
});
document.addEventListener('mouseup', e => {
	if (adminBackdropPress && e.target === adminBackdropPress) closeModal(adminBackdropPress.id);
	adminBackdropPress = null;
});

document.addEventListener('click', e => {
	const closer = e.target.closest('[data-close-modal]');
	if (closer) closeModal(closer.closest('.modal-backdrop').id);

	const v = e.target.closest('[data-ml-view]');
	if (v) showMasterlistView(v.dataset.mlView);

	const a = e.target.closest('[data-act]');
	if (a) {
		const acts = {
			'add-school': () => openModal('addSchoolModal'),
			'add-program': () => openProgramModal(),
			'add-user': () => openUserModal()
		};
		if (acts[a.dataset.act]) acts[a.dataset.act]();
	}
});

document.addEventListener('keydown', e => {
	if (e.key !== 'Escape') return;
	const open = [...document.querySelectorAll('.modal-backdrop:not([hidden])')].pop();
	if (open) closeModal(open.id);
});

function formModal(opts) {
	const form = el('form', 'stacked-form flat');
	opts.fields.forEach(f => {
		const label = el('label', null, f.label + (f.required ? ' *' : ''));
		label.htmlFor = 'fm_' + f.name;
		const input = document.createElement('input');
		input.type = f.type || 'text';
		input.id = 'fm_' + f.name;
		input.name = f.name;
		input.value = f.value || '';
		if (f.required) input.required = true;
		form.append(label, input);
	});
	const actions = el('div', 'modal-actions');
	const extras = typeof opts.extraActions === 'function' ? opts.extraActions() : (opts.extraActions || []);
	extras.forEach(x => { if (x) actions.appendChild(x); });
	const cancel = makeBtn('Cancel', 'btn-outline', () => closeModal('dynModal'));
	const save = el('button', 'btn btn-primary', opts.submit || 'Save changes');
	save.type = 'submit';
	actions.append(cancel, save);
	form.appendChild(actions);

	form.addEventListener('submit', e => {
		e.preventDefault();
		opts.onSubmit(Object.fromEntries(new FormData(form)))
			.then(() => closeModal('dynModal'))
			.catch(err => toast(err.message, 'error'));
	});
	showDyn(opts.title, form);
}
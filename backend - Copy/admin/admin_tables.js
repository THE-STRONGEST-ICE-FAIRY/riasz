// =========================================================================
// Tables & shared state
// =========================================================================

let schoolTable, userTable;

// -------------------------------------------------------------------------
// Viewport-fitting for the DataTable scroll wrapper (.dt-wrap)
// -------------------------------------------------------------------------
function fitTableToViewport(mountId) {
	const mount = document.getElementById(mountId);
	if (!mount) return;
	if (mount.getClientRects().length === 0) return;

	const wrap = mount.querySelector('.dt-wrap');
	if (!wrap) return;

	const rect = wrap.getBoundingClientRect();
	const topDoc = rect.top + window.scrollY;

	const footer = document.querySelector('footer');
	const footerH = footer ? footer.getBoundingClientRect().height : 0;

	const vh = document.documentElement.clientHeight;
	let maxH = vh - topDoc - footerH;
	if (maxH < 160) maxH = 160;

	wrap.style.overflowY = 'auto';
	wrap.style.maxHeight = maxH + 'px';

	for (let i = 0; i < 8; i++) {
		const overflow = document.documentElement.scrollHeight - document.documentElement.clientHeight;
		if (overflow <= 1) break;
		maxH -= overflow;
		if (maxH < 160) { maxH = 160; wrap.style.maxHeight = maxH + 'px'; break; }
		wrap.style.maxHeight = maxH + 'px';
	}
}

function fitVisibleTables() {
	fitTableToViewport('schoolTableMount');
	fitTableToViewport('userTableMount');
}

function wrapTableReload(table, mountId) {
	if (!table || typeof table.reload !== 'function') return;
	const original = table.reload.bind(table);
	table.reload = function (...args) {
		return original(...args).then(res => {
			requestAnimationFrame(() => fitTableToViewport(mountId));
			return res;
		});
	};
}

function observeTableMount(mountId) {
	const mount = document.getElementById(mountId);
	if (!mount || mount._fitObserved) return;
	mount._fitObserved = true;
	let timer = null;
	const obs = new MutationObserver(() => {
		clearTimeout(timer);
		timer = setTimeout(() => fitTableToViewport(mountId), 60);
	});
	obs.observe(mount, { childList: true, subtree: true });
}

let fitResizeTimer = null;
window.addEventListener('resize', () => {
	clearTimeout(fitResizeTimer);
	fitResizeTimer = setTimeout(fitVisibleTables, 120);
});

document.addEventListener('change', e => {
	const t = e.target;
	if (!t || !t.closest) return;
	if (t.closest('#userTableMount') || t.closest('#schoolTableMount')) {
		requestAnimationFrame(fitVisibleTables);
		setTimeout(fitVisibleTables, 80);
	}
}, true);

document.addEventListener('click', e => {
	const t = e.target;
	if (!t || !t.closest) return;
	if (t.closest('#userTableMount') || t.closest('#schoolTableMount')) {
		setTimeout(fitVisibleTables, 0);
		setTimeout(fitVisibleTables, 120);
	}
});
// -------------------------------------------------------------------------

function refreshAll() {
	loadProgramFormSchools();
	if (roleNeedsSchool()) loadUserFormSchools();
	return Promise.all([schoolTable.reload(true), userTable.reload(true)]).then(() => {
		requestAnimationFrame(fitVisibleTables);
	});
}

function normalizeSchool(s) {
	const programs = s.programs || [];
	const executives = s.executives || [];
	return Object.assign({}, s, {
		programs,
		executives,
		program_count: programs.length,
		status: !programs.length ? 'No programs' : (!executives.length ? 'No executive' : 'Ready')
	});
}

function statusBadge(text) {
	let cls = 'badge-archived';
	if (text === 'Ready' || text === 'Active') cls = 'badge-active';
	else if (text === 'Pending') cls = 'badge-pending';
	return el('span', 'badge ' + cls, text);
}

function mutedText(t) { return el('span', 'muted', t); }

const expandedSchools = new Set();

function buildSchoolTable() {
	return new DataTable({
		key: 'schools',
		prefix: 's_',
		mount: 'schoolTableMount',
		searchPlaceholder: 'Search schools, programs, executives…',
		id: r => r.school_id,
		load: () => postJson(HANDLER, { action: 'get_schools_table' }).then(d => d.map(normalizeSchool)),
		onChange: renderHome,
		onAdd: () => openModal('addSchoolModal'),
		addLabel: 'Add school',
		columns: [
			{
				key: 'school', label: 'School', sticky: true, get: r => r.school_name,
				render: r => {
					const wrap = el('span', 'school-cell-wrap');
					wrap.appendChild(el('strong', null, r.school_name));
					return wrap;
				}
			},
			{
				key: 'executive', label: 'Executive Director', get: r => r.executives.join('; '),
				render: r => r.executives.length ? r.executives.join(', ') : mutedText('Not assigned')
			},
			{
				key: 'programs', label: 'Programs', get: r => r.programs.map(p => p.program_name).join('; '),
				render: r => {
					if (!r.programs.length) return mutedText('No programs');
					const container = el('div', 'school-table-list');
					container.style.cssText = 'display: flex; flex-direction: column; gap: 4px;';
					r.programs.forEach(p => container.appendChild(el('div', null, p.program_name)));
					return container;
				}
			},
			{
				key: 'programdir', label: 'Program Director',
				get: r => r.programs.map(p => (p.directors && p.directors.length ? p.directors.join(', ') : 'Not assigned')).join('; '),
				render: r => {
					if (!r.programs.length) return mutedText('Not assigned');
					const container = el('div', 'school-table-list');
					container.style.cssText = 'display: flex; flex-direction: column; gap: 4px;';
					r.programs.forEach(p => {
						const dirs = p.directors && p.directors.length ? p.directors.join(', ') : 'Not assigned';
						const item = el('div', null, dirs);
						if (dirs === 'Not assigned') item.className = 'muted';
						container.appendChild(item);
					});
					return container;
				}
			},
			{ key: 'status', label: 'Setup', get: r => r.status, render: r => statusBadge(r.status) }
		],
		filters: [{ key: 'status', label: 'Setup', get: r => r.status }],
		rowActions: r => {
			const actions = [
				{ label: 'View / manage programs', run: () => openSchoolModal(r.school_id) }
			];
			if (!r.executives || r.executives.length === 0) {
				actions.push({
					label: 'Add executive director user',
					run: () => openUserModalWithPrefill({ role: 'executive', schoolId: r.school_id })
				});
			}
			actions.push(
				{ label: 'Edit school name', run: () => editSchool(r) },
				{ label: 'Add program', run: () => openProgramModal(r.school_id) },
				{ label: 'Delete school', danger: true, run: () => deleteSchools([r.school_id]) }
			);
			return actions;
		},
		bulkActions: [{ label: 'Delete selected', danger: true, run: ids => deleteSchools(ids) }]
	});
}

function buildUserTable() {
	return new DataTable({
		key: 'users',
		prefix: 'u_',
		mount: 'userTableMount',
		searchPlaceholder: 'Search name, email, given ID, school…',
		id: r => r.id,
		load: () => adminFetch(USER_TABLE_HANDLER)
			.then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
			.then(d => d.users.map(u => Object.assign({}, u, {
				name: (u.first_name + ' ' + u.last_name).trim(),
				roleLabel: ROLE_LABELS[u.role] || (u.role ? u.role.charAt(0).toUpperCase() + u.role.slice(1) : 'User'),
				statusText: u.archived ? 'Archived' : (u.has_password ? 'Active' : 'Pending'),
			}))),
		onChange: renderHome,
		onAdd: () => openUserModal(),
		addLabel: 'Add user',
		columns: [
			{ key: 'photo', label: 'Photo', get: () => '', render: r => renderAvatar(r, 'avatar-sm') },
			{ key: 'name', label: 'Full name', sticky: true, get: r => r.name, render: r => el('strong', null, r.name) },
			{ key: 'email', label: 'Email', get: r => r.email, render: r => el('span', 'muted', r.email) },
			{ key: 'given_id', label: 'Given ID', get: r => r.given_id || '' },
			{ key: 'role', label: 'Role', get: r => r.roleLabel, render: r => el('span', 'role-pill role-' + r.role, r.roleLabel) },
			{ key: 'school', label: 'School', get: r => r.school || '', render: r => r.school || mutedText('—') },
			{ key: 'program', label: 'Program', get: r => r.program || '', render: r => r.program || mutedText('—') },
			{ key: 'status', label: 'Status', get: r => r.statusText, render: r => statusBadge(r.statusText) },
			{
				key: 'created', label: 'Date created', get: r => fmtDate(r.created),
				sortVal: r => Date.parse(String(r.created || '').replace(' ', 'T')) || 0,
				render: r => el('span', 'muted small', fmtDate(r.created))
			}
		],
		filters: [
			{ key: 'role', label: 'Roles', get: r => r.roleLabel },
			{ key: 'status', label: 'Statuses', get: r => r.statusText },
			{ key: 'school', label: 'Schools', get: r => r.school || 'No school' }
		],
		rowActions: r => {
			const isAdmin = r.role === 'admin';
			const actions = [{ label: 'View details', run: () => openUserDetails(r) }];
			if (!isAdmin || r.is_self) actions.push({ label: 'Edit', run: () => editUser(r) });
			if (!r.is_self) {
				actions.push(r.archived
					? { label: 'Restore', run: () => userAction('restore_users', [r.id], 'Restore ' + r.name + '?') }
					: { label: 'Archive', run: () => userAction('archive_users', [r.id], isAdmin
						? 'Archive admin ' + r.name + '? They will lose all admin access immediately.'
						: 'Archive ' + r.name + '?') });
			}
			if (!isAdmin) {
				actions.push({ label: 'Delete', danger: true, run: () => userAction('delete_users', [r.id], 'Permanently delete ' + r.name + '? This cannot be undone.') });
			}
			return actions;
		},
		bulkActions: [
			{ label: 'Archive', run: ids => userAction('archive_users', ids, 'Archive ' + ids.length + ' user(s)?') },
			{ label: 'Restore', run: ids => userAction('restore_users', ids, 'Restore ' + ids.length + ' user(s)?') },
			{ label: 'Delete', danger: true, run: ids => userAction('delete_users', ids, 'Permanently delete ' + ids.length + ' user(s)? This cannot be undone.') }
		]
	});
}
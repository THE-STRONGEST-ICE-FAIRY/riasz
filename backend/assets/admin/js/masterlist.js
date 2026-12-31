// =========================================================================
// Masterlist front page (dashboard)
// =========================================================================

function renderHome() {
	if (!schoolTable || !userTable) return;
	const S = schoolTable, U = userTable;
	const txt = (id, v) => { const n = document.getElementById(id); if (n) n.textContent = v; };
	const sOk = S.status === 'ready', uOk = U.status === 'ready';

	txt('statSchools', sOk ? S.rows.length : '—');
	txt('statPrograms', sOk ? S.rows.reduce((a, s) => a + s.program_count, 0) : '—');
	txt('statUsers', uOk ? U.rows.length : '—');
	txt('statUsersSub', uOk
		? U.rows.filter(u => !u.archived && u.has_password).length + ' active, '
		+ U.rows.filter(u => !u.archived && !u.has_password).length + ' pending, '
		+ U.rows.filter(u => u.archived).length + ' archived'
		: (U.status === 'error' ? 'Could not load' : 'Loading…'));
	const needs = sOk ? S.rows.filter(s => s.status !== 'Ready').length : 0;
	txt('statAttention', sOk ? needs : '—');
	txt('statAttentionSub', sOk
		? (needs ? 'Schools missing programs or an executive' : 'Every school is set up')
		: (S.status === 'error' ? 'Could not load' : 'Loading…'));

	const hs = document.getElementById('homeSchools');
	hs.replaceChildren();
	if (!sOk) hs.appendChild(el('p', 'empty-state', S.status === 'error' ? 'Could not load schools.' : 'Loading…'));
	else if (!S.rows.length) hs.appendChild(el('p', 'empty-state', 'No schools yet. Use “Add school” to create one.'));
	else {
		S.rows.slice().sort((a, b) => b.program_count - a.program_count).slice(0, 5).forEach(s => {
			const row = el('div', 'mini-row');
			const left = el('div');
			left.append(
				el('div', 'mini-title', s.school_name),
				el('div', 'mini-sub', s.executives.length ? 'Executive: ' + s.executives.join(', ') : 'No executive assigned')
			);
			row.append(left, el('span', 'chip', s.program_count + (s.program_count === 1 ? ' program' : ' programs')));
			hs.appendChild(row);
		});
	}

	const hu = document.getElementById('homeUsers');
	hu.replaceChildren();
	if (!uOk) hu.appendChild(el('p', 'empty-state', U.status === 'error' ? 'Could not load users.' : 'Loading…'));
	else if (!U.rows.length) hu.appendChild(el('p', 'empty-state', 'No users yet. Use “Add user” to create one.'));
	else {
		U.rows.slice().sort((a, b) => Number(b.id) - Number(a.id)).slice(0, 5).forEach(u => {
			const row = el('div', 'mini-row');
			const left = el('div');
			left.append(el('div', 'mini-title', u.name), el('div', 'mini-sub', u.email + ' · ' + fmtDate(u.created)));
			row.append(left, el('span', 'role-pill role-' + u.role, u.roleLabel));
			hu.appendChild(row);
		});
	}

	const rb = document.getElementById('roleBreakdown');
	rb.replaceChildren();
	if (uOk && U.rows.length) {
		Object.keys(ROLE_LABELS).forEach(role => {
			const n = U.rows.filter(u => u.role === role).length;
			const pct = Math.round((n / U.rows.length) * 100);
			const line = el('div', 'bar-line');
			const head = el('div', 'bar-head');
			head.append(el('span', null, ROLE_LABELS[role]), el('span', 'muted', n + ' (' + pct + '%)'));
			const bg = el('div', 'progress-bar-bg');
			const fill = el('div', 'progress-bar-fill');
			fill.style.width = pct + '%';
			bg.appendChild(fill);
			line.append(head, bg);
			rb.appendChild(line);
		});
	} else {
		rb.appendChild(el('p', 'empty-state', uOk ? 'No users yet.' : 'Loading…'));
	}
}

function showMasterlistView(view) {
	if (!['home', 'schools', 'users', 'bulk-add'].includes(view)) view = 'home';
	document.querySelectorAll('.ml-view').forEach(v => v.classList.toggle('active', v.id === 'ml-' + view));
	if (view === 'bulk-add') initBulkAddPage();
	setParams({ view: view === 'home' ? null : view });

	if (view === 'schools' || view === 'users') {
		const mountId = view === 'schools' ? 'schoolTableMount' : 'userTableMount';
		requestAnimationFrame(() => fitTableToViewport(mountId));
		setTimeout(() => fitTableToViewport(mountId), 80);
	}

	window.scrollTo(0, 0);
}

function openBulkAddModal(mode) {
	closeModal('addSchoolModal');
	closeModal('addProgramModal');
	closeModal('addUserModal');
	showMasterlistView('bulk-add');
	setBulkMode(mode);
}
// =========================================================================
// officer_home.js
// Masterlist front page (dashboard cards, mini-rows, status breakdown)
// and masterlist view navigation.
// =========================================================================

// =========================================================================
// Masterlist front page (dashboard)
// =========================================================================

function renderHome() {
	if (!internTable || !companyTable || !supervisorTable) return;
	const I = internTable, C = companyTable, S = supervisorTable;
	const txt = (id, v) => { const n = document.getElementById(id); if (n) n.textContent = v; };
	const iOk = I.status === 'ready', cOk = C.status === 'ready', sOk = S.status === 'ready';
	const loadingText = t => t.status === 'error' ? 'Could not load' : 'Loading…';

	const count = status => iOk ? I.rows.filter(i => i.account_status === status).length : 0;
	const ready = count('OK'), pending = count('Pending'), incomplete = count('Incomplete');

	txt('statInterns', iOk ? I.rows.length : '—');
	txt('statInternsSub', iOk ? ready + ' ready, ' + pending + ' pending, ' + incomplete + ' incomplete' : loadingText(I));

	txt('statCompanies', cOk ? C.rows.length : '—');
	txt('statCompaniesSub', cOk
		? C.rows.reduce((a, c) => a + (Number(c.departments) || 0), 0) + ' departments in total'
		: loadingText(C));

	txt('statSupervisors', sOk ? S.rows.length : '—');
	txt('statSupervisorsSub', sOk
		? (n => 'Across ' + n + (n === 1 ? ' company' : ' companies'))(new Set(S.rows.map(s => s.company_name)).size)
		: loadingText(S));

	const needs = pending + incomplete;
	txt('statAttention', iOk ? needs : '—');
	txt('statAttentionSub', iOk
		? (needs ? 'Pending password or incomplete profile' : 'Every intern account is ready')
		: loadingText(I));

	txt('dashTotalInterns', iOk ? I.rows.length : '—');
	txt('dashCompanies', cOk ? C.rows.length : '—');
	txt('dashCompaniesSub', cOk
		? C.rows.reduce((a, c) => a + (Number(c.departments) || 0), 0) + ' departments in total'
		: loadingText(C));
	txt('dashSupervisors', sOk ? S.rows.length : '—');
	txt('dashSupervisorsSub', sOk
		? (n => 'Across ' + n + (n === 1 ? ' company' : ' companies'))(new Set(S.rows.map(s => s.company_name)).size)
		: loadingText(S));

	const hi = document.getElementById('homeInterns');
	hi.replaceChildren();
	if (!iOk) hi.appendChild(el('p', 'empty-state', I.status === 'error' ? 'Could not load interns.' : 'Loading…'));
	else if (!I.rows.length) hi.appendChild(el('p', 'empty-state', 'No interns yet. Use “Add interns” to create some.'));
	else {
		I.rows.slice().sort((a, b) => Number(b.intern_id) - Number(a.intern_id)).slice(0, 5).forEach(i => {
			const row = el('div', 'mini-row');
			const left = el('div');
			left.append(el('div', 'mini-title', i.full_name || '—'), el('div', 'mini-sub', (i.email || '') + (i.school_name ? ' · ' + i.school_name : '')));
			row.append(left, statusBadge(i.account_status));
			hi.appendChild(row);
		});
	}

	const hc = document.getElementById('homeCompanies');
	hc.replaceChildren();
	if (!cOk) hc.appendChild(el('p', 'empty-state', C.status === 'error' ? 'Could not load companies.' : 'Loading…'));
	else if (!C.rows.length) hc.appendChild(el('p', 'empty-state', 'No companies yet. Use “Add companies” to create some.'));
	else {
		C.rows.slice().sort((a, b) => (Number(b.departments) || 0) - (Number(a.departments) || 0)).slice(0, 5).forEach(c => {
			const n = Number(c.departments) || 0;
			const row = el('div', 'mini-row');
			const left = el('div');
			left.append(el('div', 'mini-title', c.company_name), el('div', 'mini-sub', c.partnership_status || 'No partnership status'));
			row.append(left, el('span', 'chip', n + (n === 1 ? ' department' : ' departments')));
			hc.appendChild(row);
		});
	}

	const sb = document.getElementById('statusBreakdown');
	sb.replaceChildren();
	if (iOk && I.rows.length) {
		[['OK', ready], ['Pending', pending], ['Incomplete', incomplete]].forEach(([label, n]) => {
			const pct = Math.round((n / I.rows.length) * 100);
			const line = el('div', 'bar-line');
			const head = el('div', 'bar-head');
			head.append(el('span', null, label), el('span', 'muted', n + ' (' + pct + '%)'));
			const bg = el('div', 'progress-bar-bg');
			const fill = el('div', 'progress-bar-fill');
			fill.style.width = pct + '%';
			bg.appendChild(fill);
			line.append(head, bg);
			sb.appendChild(line);
		});
	} else {
		sb.appendChild(el('p', 'empty-state', iOk ? 'No interns yet.' : 'Loading…'));
	}
}

function showMasterlistView(view) {
	if (!['home', 'interns', 'companies', 'supervisors', 'users', 'bulk-add'].includes(view)) view = 'home';
	document.querySelectorAll('.ml-view').forEach(v => v.classList.toggle('active', v.id === 'ml-' + view));
	if (view === 'bulk-add') initBulkAddPage();
	setParams({ view: view === 'home' ? null : view });
	window.scrollTo(0, 0);
}

function openBulkAdd(mode) {
	bulkMode = mode;
	showMasterlistView('bulk-add');
}
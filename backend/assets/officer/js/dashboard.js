// =========================================================================
// officer_dashboard.js
// Dashboard section: stats, events, activity feed, progress bars.
// =========================================================================

// =========================================================================
// Dashboard (Homepage)
// =========================================================================

let dashboardInitialised = false;

function initDashboardPage() {
	if (dashboardInitialised) return;
	dashboardInitialised = true;
	loadDashboardStats();
	loadDashboardEvents();
	loadDashboardActivity();
	loadDashboardProgress();
}

function loadDashboardStats() {
	const set = (id, v) => { const n = document.getElementById(id); if (n) n.textContent = v; };
	if (internTable && internTable.status === 'ready') set('dashTotalInterns', internTable.rows.length);
	if (companyTable && companyTable.status === 'ready') set('dashCompanies', companyTable.rows.length);
	if (supervisorTable && supervisorTable.status === 'ready') set('dashSupervisors', supervisorTable.rows.length);

	apiGet(API_PROGRESS + '&action=dashboard').then(r => {
		if (!r || r.success === false) throw new Error(r && r.message);
		const d = r.data;
		set('dashTotalInterns', d.total_interns);
		set('dashTotalInternsSub', d.undeployed + ' undeployed, ' + d.deployed + ' deployed');
		set('dashDeployed', d.deployed);
		set('dashDeployedSub', d.total_interns ? Math.round((d.deployed / d.total_interns) * 100) + '% of all interns' : 'No interns yet');
	}).catch(() => {
		set('dashTotalInternsSub', 'Could not load');
		set('dashDeployedSub', 'Could not load');
	});
}

function loadDashboardEvents() {
	const host = document.getElementById('dashEvents');
	if (!host) return;
	host.replaceChildren(el('p', 'empty-state', 'Loading…'));
	apiGet(API_PROGRESS + '&action=events').then(r => {
		if (!r || r.success === false) throw new Error(r && r.message);
		const rows = r.data || [];
		host.replaceChildren();
		if (!rows.length) { host.appendChild(el('p', 'empty-state', 'No events scheduled yet.')); return; }
		rows.forEach(e => {
			const row = el('div', 'mini-row');
			const left = el('div');
			left.append(
				el('div', 'mini-title', e.event_title || 'Untitled event'),
				el('div', 'mini-sub', [e.event_date ? fmtDay(e.event_date) : '', e.event_description || ''].filter(Boolean).join(' · '))
			);
			row.append(left, e.event_year ? el('span', 'chip', 'Year ' + e.event_year) : null);
			host.appendChild(row);
		});
	}).catch(err => { host.replaceChildren(el('p', 'empty-state', 'Could not load events.')); console.error(err); });
}

function loadDashboardActivity() {
	const host = document.getElementById('dashActivity');
	if (!host) return;
	host.replaceChildren(el('p', 'empty-state', 'Loading…'));
	apiGet(API_PROGRESS + '&action=activity').then(r => {
		if (!r || r.success === false) throw new Error(r && r.message);
		const rows = r.data || [];
		host.replaceChildren();
		if (!rows.length) { host.appendChild(el('p', 'empty-state', 'No activity yet.')); return; }
		rows.forEach(a => {
			const row = el('div', 'mini-row');
			const left = el('div');
			const who = (a.user_first_name || a.user_last_name)
				? ((a.user_first_name || '') + ' ' + (a.user_last_name || '')).trim()
				: 'System';
			left.append(
				el('div', 'mini-title', who),
				el('div', 'mini-sub', (a.userlog_type || 'activity') + ' · ' + (a.userlog_timestamp || ''))
			);
			row.append(left);
			host.appendChild(row);
		});
	}).catch(err => { host.replaceChildren(el('p', 'empty-state', 'Could not load activity.')); console.error(err); });
}

function loadDashboardProgress() {
	const host = document.getElementById('dashProgress');
	if (!host) return;
	host.replaceChildren(el('p', 'empty-state', 'Loading…'));
	apiGet(API_PROGRESS + '&action=dashboard').then(r => {
		if (!r || r.success === false) throw new Error(r && r.message);
		const d = r.data;
		const wrap = el('div');
		wrap.appendChild(buildBar('Deployment rate',
			d.total_interns ? Math.round((d.deployed / d.total_interns) * 100) : 0,
			d.deployed + ' of ' + d.total_interns + ' interns deployed'));
		if (d.grading && d.grading.total > 0) {
			wrap.appendChild(buildBar('IO-assessed grading',
				Math.round((d.grading.io_graded / d.grading.total) * 100),
				d.grading.io_graded + ' of ' + d.grading.total + ' internships graded by IO'));
			wrap.appendChild(buildBar('Industry partner grading',
				Math.round((d.grading.supervisor_graded / d.grading.total) * 100),
				d.grading.supervisor_graded + ' of ' + d.grading.total + ' internships graded by IP'));
		}
		host.replaceChildren(wrap);
	}).catch(err => { host.replaceChildren(el('p', 'empty-state', 'Could not load progress.')); console.error(err); });
}

function buildBar(label, pct, sub) {
	const line = el('div', 'bar-line');
	const head = el('div', 'bar-head');
	head.append(el('span', null, label), el('span', 'muted', pct + '%'));
	const bg = el('div', 'progress-bar-bg');
	const fill = el('div', 'progress-bar-fill');
	fill.style.width = pct + '%';
	bg.appendChild(fill);
	line.append(head, bg, el('p', 'mini-sub', sub));
	return line;
}
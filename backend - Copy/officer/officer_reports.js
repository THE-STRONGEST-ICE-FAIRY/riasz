// =========================================================================
// officer_reports.js
// Reports section: report list, create/edit/archive dialogs, CSV download.
// =========================================================================

// =========================================================================
// Reports
// =========================================================================

let reportsInitialised = false;
let reportsTable;

const REPORT_TYPES = [
	{ value: 'All', label: 'All reports' },
	{ value: 'DR', label: 'Deployment Report (DR)' },
	{ value: 'IR', label: 'Industry Report (IR)' },
	{ value: 'SR', label: 'Status Report (SR)' },
	{ value: 'IATAR', label: 'Internship Assessment Trend Analysis (IATAR)' },
	{ value: 'ISOPR', label: 'Intern Student Outcomes Performance (ISOPR)' },
	{ value: 'PDR', label: 'Past Data Report (PDR)' },
	{ value: 'Other', label: 'Other / custom' }
];

function initReportsPage() {
	if (reportsInitialised) return;
	reportsInitialised = true;
	loadReports();
}

function loadReports() {
	if (reportsTable) { reportsTable.reload(); return; }
	reportsTable = new DataTable({
		key: 'reports',
		prefix: 'rp_',
		mount: 'reportsMount',
		searchPlaceholder: 'Search report title, filename, remarks…',
		id: r => r.report_id,
		load: () => apiGet(API_REPORTS + '?action=list').then(r => {
			if (!r || r.success === false) throw new Error(r && r.message);
			return r.data || [];
		}),
		onAdd: () => openCreateReport(),
		addLabel: 'Create report',
		columns: [
			{ key: 'id', label: 'ID', num: true, get: r => Number(r.report_id), render: r => el('span', 'mono', '#' + r.report_id) },
			{ key: 'title', label: 'Title', sticky: true, get: r => r.report_title || '', render: r => el('strong', null, r.report_title || '—') },
			{ key: 'year', label: 'Year', num: true, get: r => r.report_year || '' },
			{ key: 'filename', label: 'File', get: r => r.report_filename || '' },
			{ key: 'created', label: 'Created', get: r => r.report_date_created || '', render: r => el('span', 'muted small', r.report_date_created || '—') },
			{ key: 'archived', label: 'Status', get: r => r.report_is_archived ? 'Archived' : 'Active', render: r => el('span', 'badge ' + (r.report_is_archived ? 'badge-archived' : 'badge-active'), r.report_is_archived ? 'Archived' : 'Active') }
		],
		filters: [{ key: 'status', label: 'Statuses', get: r => r.report_is_archived ? 'Archived' : 'Active' }],
		rowActions: r => [
			{ label: 'Download CSV', run: () => { window.location.href = API_REPORTS + '?action=download&id=' + r.report_id; } },
			{ label: 'Edit', run: () => editReport(r) },
			{ label: 'Archive', danger: true, run: () => archiveReport(r) }
		]
	});
	reportsTable.reload();
}

function openCreateReport() {
	Promise.all([
		loadLookups().catch(() => {}),
		apiGet(API_PROGRESS + '?action=dashboard').catch(() => ({ success: false }))
	]).then(([_, yearsRes]) => {
		const yearOpts = [{ value: '', label: 'All years' }];
		if (yearsRes && yearsRes.success) (yearsRes.data.years || []).forEach(y => yearOpts.push({ value: String(y), label: String(y) }));

		const form = el('form', 'stacked-form flat two-col');

		const f1 = fieldWrap('Title', (() => { const i = document.createElement('input'); i.name = 'title'; i.required = true; i.placeholder = 'e.g. 2026 Deployment Report'; return i; })());
		const f2 = fieldWrap('Report type', (() => {
			const sel = document.createElement('select'); sel.name = 'type';
			REPORT_TYPES.forEach(t => { const o = el('option', null, t.label); o.value = t.value; sel.appendChild(o); });
			return sel;
		})());
		const f3 = fieldWrap('Year', (() => {
			const sel = document.createElement('select'); sel.name = 'year';
			yearOpts.forEach(y => { const o = el('option', null, y.label); o.value = y.value; sel.appendChild(o); });
			return sel;
		})());
		const f4 = fieldWrap('School', (() => {
			const sel = document.createElement('select'); sel.name = 'school_id';
			const o0 = el('option', null, 'All schools'); o0.value = ''; sel.appendChild(o0);
			lookups.schools.forEach(s => { const o = el('option', null, s.school_name); o.value = String(s.school_id); sel.appendChild(o); });
			return sel;
		})());
		const f5 = fieldWrap('Program', (() => {
			const sel = document.createElement('select'); sel.name = 'program_id';
			const o0 = el('option', null, 'All programs'); o0.value = ''; sel.appendChild(o0);
			sel.disabled = true;
			return sel;
		})());
		const f6 = fieldWrap('Remarks', (() => { const i = document.createElement('input'); i.name = 'remarks'; i.placeholder = 'Optional notes'; return i; })());
		[f1, f2, f3, f4, f5, f6].forEach(f => form.appendChild(f));

		f4.querySelector('select').addEventListener('change', e => {
			const p = f5.querySelector('select');
			if (!e.target.value) {
				setSelectOptions(p, [], '', 'All programs'); p.disabled = true;
			} else {
				const opts = programsOfSchool(e.target.value).map(x => ({ value: x.program_id, label: x.program_name }));
				setSelectOptions(p, opts, '', 'All programs'); p.disabled = false;
			}
		});

		const actions = el('div', 'modal-actions');
		const cancel = makeBtn('Cancel', 'btn-outline', () => closeModal('dynModal'));
		const save = el('button', 'btn btn-primary', 'Create report');
		save.type = 'submit';
		actions.append(cancel, save);
		form.appendChild(actions);

		form.addEventListener('submit', e => {
			e.preventDefault();
			const v = Object.fromEntries(new FormData(form));
			save.disabled = true;
			apiPost(API_REPORTS + '?action=create', {
				title: v.title,
				type: v.type,
				year: v.year || null,
				school_id: v.school_id || null,
				program_id: v.program_id || null,
				remarks: v.remarks || null
			}).then(expectSuccess).then(() => {
				toast('Report created.', 'success');
				closeModal('dynModal');
				if (reportsTable) reportsTable.reload();
			}).catch(err => toast(err.message, 'error')).finally(() => { save.disabled = false; });
		});

		showDyn('Create report', form, { wide: true });
	});
}

function editReport(r) {
	const form = el('form', 'stacked-form flat');
	form.append(
		fieldWrap('Title', (() => { const i = document.createElement('input'); i.name = 'title'; i.value = r.report_title || ''; return i; })()),
		fieldWrap('Remarks', (() => { const i = document.createElement('input'); i.name = 'remarks'; i.value = r.report_remarks_text || ''; return i; })())
	);
	const actions = el('div', 'modal-actions');
	actions.append(
		makeBtn('Cancel', 'btn-outline', () => closeModal('dynModal')),
		Object.assign(el('button', 'btn btn-primary', 'Save'), { type: 'submit' })
	);
	form.appendChild(actions);
	form.addEventListener('submit', e => {
		e.preventDefault();
		const v = Object.fromEntries(new FormData(form));
		apiPost(API_REPORTS + '?action=update', { report_id: r.report_id, title: v.title, remarks: v.remarks })
			.then(expectSuccess)
			.then(() => { toast('Report updated.', 'success'); closeModal('dynModal'); reportsTable.reload(); })
			.catch(err => toast(err.message, 'error'));
	});
	showDyn('Edit report', form);
}

function archiveReport(r) {
	if (!confirm('Archive "' + (r.report_title || ('#' + r.report_id)) + '"?')) return;
	apiPost(API_REPORTS + '?action=archive', { report_id: r.report_id })
		.then(expectSuccess)
		.then(() => { toast('Report archived.', 'success'); reportsTable.reload(); })
		.catch(err => toast(err.message, 'error'));
}
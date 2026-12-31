// =========================================================================
// officer_rubrics.js
// Rubrics section: evaluation forms (assessments), course outcomes,
// student outcomes, mappings, and their modals/tables.
// =========================================================================

// =========================================================================
// Rubrics
// =========================================================================

let rubricsInitialised = false;
let assessmentsTable, cosTable, sosTable, mappingsTable;

function initRubricsPage() {
	if (rubricsInitialised) return;
	rubricsInitialised = true;

	apiGet(API_PROGRESS + '?action=dashboard').then(r => {
		if (!r || r.success === false) return;
		const years = r.data.years || [];
		const ySel = document.getElementById('rubricsInternYear');
		const ySel2 = document.getElementById('progressYear');
		years.forEach(y => {
			[ySel, ySel2].forEach(sel => {
				if (!sel) return;
				const o = el('option', null, String(y)); o.value = String(y);
				sel.appendChild(o);
			});
		});
	}).catch(() => {});

	loadLookups().then(() => {
		const schoolSel = document.getElementById('rubricsSchool');
		const progSel = document.getElementById('rubricsProgram');
		lookups.schools.forEach(s => {
			const o = el('option', null, s.school_name); o.value = String(s.school_id);
			schoolSel.appendChild(o);
		});
		schoolSel.addEventListener('change', () => {
			if (!schoolSel.value) {
				setSelectOptions(progSel, [], '', 'All programs');
				progSel.disabled = true;
			} else {
				setSelectOptions(progSel, programsOfSchool(schoolSel.value).map(p => ({ value: p.program_id, label: p.program_name })), '', 'All programs');
				progSel.disabled = false;
			}
		});
	}).catch(err => console.error(err));

	document.querySelectorAll('[data-rubrics-mode]').forEach(btn => {
		btn.addEventListener('click', () => showRubricsMode(btn.dataset.rubricsMode));
	});
	document.querySelectorAll('[data-rubrics-tab]').forEach(btn => {
		btn.addEventListener('click', () => switchRubricsTab(btn.dataset.rubricsTab));
	});
}

function loadRubrics() {
	document.getElementById('rubricsModes').hidden = false;
	document.getElementById('rubricsViewMode').hidden = true;
	document.getElementById('rubricsMappingMode').hidden = true;
}

function showRubricsMode(mode) {
	document.querySelectorAll('.rubrics-mode-btn').forEach(b => {
		b.classList.toggle('btn-primary', b.dataset.rubricsMode === mode);
		b.classList.toggle('btn-outline', b.dataset.rubricsMode !== mode);
	});
	document.getElementById('rubricsViewMode').hidden = mode !== 'view';
	document.getElementById('rubricsMappingMode').hidden = mode !== 'mapping';
	if (mode === 'view') {
		loadAssessments();
		loadCOs();
		loadSOs();
	} else {
		loadMappings();
	}
}

function switchRubricsTab(tab) {
	document.querySelectorAll('[data-rubrics-tab]').forEach(b => {
		b.classList.toggle('active', b.dataset.rubricsTab === tab);
	});
	['forms', 'cos', 'sos'].forEach(t => {
		const node = document.getElementById('rubrics' + t.charAt(0).toUpperCase() + t.slice(1) + 'Tab');
		if (node) node.hidden = t !== tab;
	});
}

function currentRubricsProgram() {
	const p = document.getElementById('rubricsProgram');
	return p && !p.disabled ? p.value || null : null;
}

function loadAssessments() {
	if (assessmentsTable) { assessmentsTable.reload(); return; }
	assessmentsTable = new DataTable({
		key: 'rubrics_assessments',
		prefix: 'ra_',
		mount: 'assessmentsMount',
		searchPlaceholder: 'Search by version or comments…',
		id: r => r.assessment_id,
		load: () => apiGet(API_RUBRICS + '?action=assessments').then(r => {
			if (!r || r.success === false) throw new Error(r && r.message);
			return r.data || [];
		}),
		columns: [
			{ key: 'id', label: 'ID', num: true, get: r => Number(r.assessment_id), render: r => el('span', 'mono', '#' + r.assessment_id) },
			{ key: 'version', label: 'Version', get: r => r.ass_version_number || 1, sticky: true, render: r => el('strong', null, 'v' + (r.ass_version_number || 1)) },
			{ key: 'questions', label: 'Questions', num: true, get: r => Number(r.content_count) || 0 },
			{ key: 'comments', label: 'Comments', get: r => r.ass_version_comments || '' },
			{ key: 'created', label: 'Created', get: r => r.ass_date_created || '', render: r => el('span', 'muted small', r.ass_date_created || '—') },
			{ key: 'archived', label: 'Status', get: r => r.ass_is_archived ? 'Archived' : 'Active', render: r => el('span', 'badge ' + (r.ass_is_archived ? 'badge-archived' : 'badge-active'), r.ass_is_archived ? 'Archived' : 'Active') }
		],
		filters: [{ key: 'status', label: 'Statuses', get: r => r.ass_is_archived ? 'Archived' : 'Active' }],
		rowActions: r => [
			{ label: 'Edit / view', run: () => editAssessment(r) },
			{ label: r.ass_is_archived ? 'Unarchive' : 'Archive', danger: !r.ass_is_archived, run: () => archiveAssessment(r, !r.ass_is_archived) }
		]
	});
	assessmentsTable.reload();
}

function loadCOs() {
	if (cosTable) { cosTable.reload(); return; }
	cosTable = new DataTable({
		key: 'rubrics_cos',
		prefix: 'rc_',
		mount: 'cosMount',
		searchPlaceholder: 'Search by version or comments…',
		id: r => r.co_id,
		load: () => apiGet(API_RUBRICS + '?action=course_outcomes').then(r => {
			if (!r || r.success === false) throw new Error(r && r.message);
			return r.data || [];
		}),
		columns: [
			{ key: 'id', label: 'ID', num: true, get: r => Number(r.co_id), render: r => el('span', 'mono', '#' + r.co_id) },
			{ key: 'version', label: 'Version', get: r => r.co_version_number || 1, sticky: true, render: r => el('strong', null, 'v' + (r.co_version_number || 1)) },
			{ key: 'items', label: 'CO items', num: true, get: r => Number(r.content_count) || 0 },
			{ key: 'comments', label: 'Comments', get: r => r.co_version_comments || '' },
			{ key: 'created', label: 'Created', get: r => r.co_date_created || '', render: r => el('span', 'muted small', r.co_date_created || '—') },
			{ key: 'archived', label: 'Status', get: r => r.co_is_archived ? 'Archived' : 'Active', render: r => el('span', 'badge ' + (r.co_is_archived ? 'badge-archived' : 'badge-active'), r.co_is_archived ? 'Archived' : 'Active') }
		],
		rowActions: r => [
			{ label: 'Edit / view', run: () => editCO(r) },
			{ label: r.co_is_archived ? 'Unarchive' : 'Archive', danger: !r.co_is_archived, run: () => archiveCO(r, !r.co_is_archived) }
		]
	});
	cosTable.reload();
}

function loadSOs() {
	if (sosTable) { sosTable.reload(); return; }
	sosTable = new DataTable({
		key: 'rubrics_sos',
		prefix: 'rs_',
		mount: 'sosMount',
		searchPlaceholder: 'Search by program or comments…',
		id: r => r.so_id,
		load: () => {
			const p = currentRubricsProgram();
			const url = API_RUBRICS + '?action=student_outcomes' + (p ? '&program_id=' + encodeURIComponent(p) : '');
			return apiGet(url).then(r => {
				if (!r || r.success === false) throw new Error(r && r.message);
				return r.data || [];
			});
		},
		columns: [
			{ key: 'id', label: 'ID', num: true, get: r => Number(r.so_id), render: r => el('span', 'mono', '#' + r.so_id) },
			{ key: 'program', label: 'Program', sticky: true, get: r => r.program_name || '' },
			{ key: 'school', label: 'School', get: r => r.school_name || '' },
			{ key: 'version', label: 'Version', get: r => r.so_version_number || 1 },
			{ key: 'items', label: 'SO items', num: true, get: r => Number(r.content_count) || 0 },
			{ key: 'created', label: 'Created', get: r => r.so_date_created || '', render: r => el('span', 'muted small', r.so_date_created || '—') }
		],
		filters: [{ key: 'school', label: 'Schools', get: r => r.school_name || 'Unknown' }],
		rowActions: r => [{ label: 'View details', run: () => viewSO(r) }]
	});
	sosTable.reload();
}

function createAssessment() { editAssessment(null); }
function editAssessment(row) {
	loadAssessmentForEdit(row).then(a => openCriteriaModal({
		title: row ? 'Edit evaluation form v' + (a.ass_version_number || 1) : 'New evaluation form',
		rows: a.contents || [],
		version: a.ass_version_number || 1,
		comments: a.ass_version_comments || '',
		submitLabel: row ? 'Save changes' : 'Create form',
		onSave: v => apiPost(API_RUBRICS + '?action=save_assessment', {
			assessment_id: row ? a.assessment_id : null,
			version_number: v.version,
			version_comments: v.comments,
			contents: v.rows
		})
	})).catch(err => toast(err.message, 'error'));
}
function loadAssessmentForEdit(row) {
	if (!row) return Promise.resolve({ contents: [], ass_version_number: 1, ass_version_comments: '' });
	return apiGet(API_RUBRICS + '?action=assessment&id=' + row.assessment_id).then(r => {
		if (!r || r.success === false) throw new Error(r && r.message);
		return r.data;
	});
}
function archiveAssessment(row, archive) {
	apiPost(API_RUBRICS + '?action=archive_assessment', { assessment_id: row.assessment_id, archived: archive })
		.then(expectSuccess)
		.then(() => { toast(archive ? 'Form archived.' : 'Form restored.', 'success'); assessmentsTable.reload(); })
		.catch(err => toast(err.message, 'error'));
}

function createCO() { editCO(null); }
function editCO(row) {
	const load = row
		? apiGet(API_RUBRICS + '?action=course_outcome&id=' + row.co_id).then(r => {
			if (!r || r.success === false) throw new Error(r && r.message);
			return r.data;
		})
		: Promise.resolve({ contents: [], co_version_number: 1, co_version_comments: '' });

	load.then(co => openCriteriaModal({
		title: row ? 'Edit course outcome v' + (co.co_version_number || 1) : 'New course outcome',
		rows: co.contents || [],
		version: co.co_version_number || 1,
		comments: co.co_version_comments || '',
		submitLabel: row ? 'Save changes' : 'Create CO',
		onSave: v => apiPost(API_RUBRICS + '?action=save_course_outcome', {
			co_id: row ? co.co_id : null,
			version_number: v.version,
			version_comments: v.comments,
			contents: v.rows
		})
	})).catch(err => toast(err.message, 'error'));
}
function archiveCO(row, archive) {
	apiPost(API_RUBRICS + '?action=archive_course_outcome', { co_id: row.co_id, archived: archive })
		.then(expectSuccess)
		.then(() => { toast(archive ? 'CO archived.' : 'CO restored.', 'success'); cosTable.reload(); })
		.catch(err => toast(err.message, 'error'));
}

function openCriteriaModal(opts) {
	const form = el('form', 'stacked-form flat');
	const meta = el('div', 'criteria-meta');
	meta.append(
		fieldWrap('Version', (() => {
			const i = document.createElement('input');
			i.type = 'number'; i.name = 'version'; i.min = '1'; i.value = opts.version || 1;
			i.style.width = '80px'; return i;
		})()),
		fieldWrap('Comments', (() => {
			const i = document.createElement('input');
			i.type = 'text'; i.name = 'comments'; i.value = opts.comments || '';
			i.placeholder = 'Optional version notes';
			return i;
		})())
	);
	form.appendChild(meta);

	const list = el('div', 'criteria-list');
	const refresh = () => {
		list.replaceChildren();
		(form._rows || []).forEach((r, i) => {
			const row = el('div', 'criteria-row');
			const inp = document.createElement('input');
			inp.type = 'text';
			inp.value = r.text || '';
			inp.placeholder = 'Question / outcome ' + (i + 1);
			inp.dataset.idx = String(i);
			inp.addEventListener('input', e => { form._rows[i].text = e.target.value; });
			const rm = makeBtn('×', 'btn-outline btn-sm', () => { form._rows.splice(i, 1); refresh(); });
			rm.title = 'Remove';
			row.append(inp, rm);
			list.appendChild(row);
		});
		const add = makeBtn('+ Add item', 'btn-outline btn-sm', () => { form._rows.push({ id: null, text: '' }); refresh(); });
		list.appendChild(add);
	};
	form._rows = (opts.rows || []).map(r => ({
		id: r.assessment_content_id || r.co_content_id || null,
		text: r.ass_content_question || r.co_content_text || ''
	}));
	refresh();
	form.appendChild(list);

	const actions = el('div', 'modal-actions');
	const cancel = makeBtn('Cancel', 'btn-outline', () => closeModal('dynModal'));
	const save = el('button', 'btn btn-primary', opts.submitLabel || 'Save');
	save.type = 'submit';
	actions.append(cancel, save);
	form.appendChild(actions);

	form.addEventListener('submit', e => {
		e.preventDefault();
		const fd = new FormData(form);
		const version = parseInt(fd.get('version'), 10) || 1;
		const comments = (fd.get('comments') || '').toString().trim();
		const rows = (form._rows || []).filter(r => String(r.text || '').trim() !== '');
		if (!rows.length) { toast('Add at least one item.', 'error'); return; }
		save.disabled = true;
		opts.onSave({ version, comments, rows }).then(data => {
			if (!data || data.success === false) throw new Error((data && data.message) || 'Save failed');
			toast('Saved.', 'success');
			(data.warnings || []).forEach(w => toast(w, 'error'));
			closeModal('dynModal');
			if (assessmentsTable) assessmentsTable.reload();
			if (cosTable) cosTable.reload();
		}).catch(err => toast(err.message, 'error')).finally(() => { save.disabled = false; });
	});

	showDyn(opts.title, form, { wide: true });
}

function fieldWrap(labelText, inputNode) {
	const w = el('div', 'fm-field');
	const l = el('label', null, labelText);
	l.appendChild(inputNode);
	w.appendChild(l);
	return w;
}

function viewSO(row) {
	apiGet(API_RUBRICS + '?action=student_outcome&id=' + row.so_id).then(r => {
		if (!r || r.success === false) throw new Error(r && r.message);
		const so = r.data;
		const wrap = el('div');
		const meta = el('p', 'muted small');
		meta.textContent = 'Version ' + (so.so_version_number || 1) + ' · ' + (so.so_version_comments || 'No comments');
		wrap.appendChild(meta);
		const ul = el('ul', 'so-list');
		(so.contents || []).forEach(c => ul.appendChild(el('li', null, c.so_content_text || '—')));
		wrap.appendChild(ul);
		const actions = el('div', 'modal-actions');
		actions.appendChild(makeBtn('Close', 'btn-primary', () => closeModal('dynModal')));
		wrap.appendChild(actions);
		showDyn('Student Outcome #' + so.so_id, wrap, { wide: true });
	}).catch(err => toast(err.message, 'error'));
}

function loadMappings() {
	if (mappingsTable) { mappingsTable.reload(); return; }
	mappingsTable = new DataTable({
		key: 'rubrics_mappings',
		prefix: 'rm_',
		mount: 'mappingsMount',
		searchPlaceholder: 'Search question, CO, or SO…',
		id: r => r.mapping_id,
		load: () => {
			const p = currentRubricsProgram();
			const url = API_RUBRICS + '?action=mappings' + (p ? '&program_id=' + encodeURIComponent(p) : '');
			return apiGet(url).then(r => {
				if (!r || r.success === false) throw new Error(r && r.message);
				return r.data || [];
			});
		},
		columns: [
			{ key: 'id', label: 'ID', num: true, get: r => Number(r.mapping_id), render: r => el('span', 'mono', '#' + r.mapping_id) },
			{ key: 'question', label: 'Assessment question', sticky: true, get: r => r.ass_content_question || '' },
			{ key: 'co', label: 'Course Outcome', get: r => r.co_content_text || '' },
			{ key: 'so', label: 'Student Outcome', get: r => r.so_content_text || '' },
			{ key: 'program', label: 'Program', get: r => r.program_name || '' },
			{ key: 'version', label: 'Version', num: true, get: r => r.map_version_number || 1 },
			{ key: 'created', label: 'Created', get: r => r.map_date_created || '', render: r => el('span', 'muted small', r.map_date_created || '—') }
		],
		filters: [{ key: 'program', label: 'Programs', get: r => r.program_name || 'Unknown' }],
		rowActions: r => [{ label: 'Remove mapping', danger: true, run: () => deleteMapping(r) }]
	});
	mappingsTable.reload();
}

function deleteMapping(row) {
	if (!confirm('Remove this mapping? The assessment question, CO and SO will not be deleted.')) return;
	apiPost(API_RUBRICS + '?action=delete_mapping', { mapping_id: row.mapping_id })
		.then(expectSuccess)
		.then(() => { toast('Mapping removed.', 'success'); mappingsTable.reload(); })
		.catch(err => toast(err.message, 'error'));
}

function createMapping() {
	Promise.all([
		apiGet(API_RUBRICS + '?action=assessments'),
		apiGet(API_RUBRICS + '?action=course_outcomes'),
		apiGet(API_RUBRICS + '?action=student_outcomes' + (currentRubricsProgram() ? '&program_id=' + encodeURIComponent(currentRubricsProgram()) : ''))
	]).then(([assess, cos, sos]) => {
		const assessmentOpts = [];
		const coOpts = [];
		const soOpts = [];
		Promise.all((assess.data || []).map(a =>
			apiGet(API_RUBRICS + '?action=assessment&id=' + a.assessment_id).then(r => {
				(r.data.contents || []).forEach(c => assessmentOpts.push({
					value: c.assessment_content_id,
					label: 'v' + (a.ass_version_number || 1) + ' — ' + c.ass_content_question
				}));
			})
		)).then(() => Promise.all((cos.data || []).map(co =>
			apiGet(API_RUBRICS + '?action=course_outcome&id=' + co.co_id).then(r => {
				(r.data.contents || []).forEach(c => coOpts.push({
					value: c.co_content_id,
					label: 'CO v' + (co.co_version_number || 1) + ' — ' + c.co_content_text
				}));
			})
		))).then(() => Promise.all((sos.data || []).map(so =>
			apiGet(API_RUBRICS + '?action=student_outcome&id=' + so.so_id).then(r => {
				(r.data.contents || []).forEach(c => soOpts.push({
					value: c.so_content_id,
					label: (so.program_name || 'SO') + ' — ' + c.so_content_text
				}));
			})
		))).then(() => {
			if (!assessmentOpts.length || !coOpts.length || !soOpts.length) {
				toast('Create at least one evaluation form, one course outcome and one student outcome before mapping.', 'error');
				return;
			}
			openMappingForm(assessmentOpts, coOpts, soOpts);
		});
	}).catch(err => toast(err.message, 'error'));
}

function openMappingForm(assessmentOpts, coOpts, soOpts) {
	const form = el('form', 'stacked-form flat');
	const fields = [
		{ name: 'assessment_content_id', label: 'Assessment question', options: assessmentOpts },
		{ name: 'co_content_id', label: 'Course Outcome', options: coOpts },
		{ name: 'so_content_id', label: 'Student Outcome', options: soOpts }
	];
	fields.forEach(f => {
		const wrap = el('div', 'fm-field');
		const l = el('label', null, f.label);
		const sel = document.createElement('select');
		sel.name = f.name;
		setSelectOptions(sel, f.options, '', 'Select…');
		l.appendChild(sel);
		wrap.appendChild(l);
		form.appendChild(wrap);
	});
	const actions = el('div', 'modal-actions');
	actions.append(
		makeBtn('Cancel', 'btn-outline', () => closeModal('dynModal')),
		Object.assign(el('button', 'btn btn-primary', 'Create mapping'), { type: 'submit' })
	);
	form.appendChild(actions);
	form.addEventListener('submit', e => {
		e.preventDefault();
		const v = Object.fromEntries(new FormData(form));
		apiPost(API_RUBRICS + '?action=save_mapping', {
			assessment_content_id: v.assessment_content_id,
			co_content_id: v.co_content_id,
			so_content_id: v.so_content_id,
			version_number: 1
		}).then(expectSuccess).then(() => {
			toast('Mapping created.', 'success');
			closeModal('dynModal');
			if (mappingsTable) mappingsTable.reload();
		}).catch(err => toast(err.message, 'error'));
	});
	showDyn('Add mapping', form);
}
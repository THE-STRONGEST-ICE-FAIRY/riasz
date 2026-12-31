// =========================================================================
// officer_bulk_add.js
// Bulk Add page: config for interns/companies, inline table editor,
// CSV/Excel import, paste handling, validation, and submission.
// =========================================================================

// =========================================================================
// Bulk Add
// =========================================================================

const GENDERS = ['Male', 'Female'];

const BULK_MODES = {
	interns: {
		title: 'Bulk Add Interns',
		noun: 'intern(s)',
		endpoint: API_INTERNS + '?action=add',
		columns: [
			{ key: 'first_name', label: 'First Name *', type: 'text', required: true },
			{ key: 'last_name', label: 'Last Name *', type: 'text', required: true },
			{ key: 'email', label: 'Email *', type: 'email', required: true },
			{ key: 'school_user_id', label: 'School User ID *', type: 'text', required: true },
			{ key: 'school_name', label: 'School Name *', type: 'school', required: true },
			{ key: 'program_name', label: 'Program Name *', type: 'program', required: true },
			{ key: 'birthdate', label: 'Birthdate', type: 'date' },
			{ key: 'gender', label: 'Gender', type: 'choice', options: GENDERS },
			{ key: 'city', label: 'City', type: 'text' },
			{ key: 'province', label: 'Province/State', type: 'text' },
			{ key: 'postal', label: 'Postal Code', type: 'text' },
			{ key: 'country', label: 'Country', type: 'text' }
		],
		toPayload(rows) {
			return {
				interns: rows.map(r => {
					const school = findSchoolByName(r.school_name);
					const program = school ? findProgram(school.school_id, r.program_name) : null;
					const gender = GENDERS.find(g => g.toLowerCase() === String(r.gender || '').trim().toLowerCase());
					const t = v => String(v ?? '').trim();
					return {
						firstName: t(r.first_name),
						lastName: t(r.last_name),
						email: t(r.email),
						schoolUserId: t(r.school_user_id),
						schoolName: school ? school.school_name : t(r.school_name),
						programName: program ? program.program_name : t(r.program_name),
						birthdate: t(r.birthdate) || null,
						gender: gender || null,
						city: t(r.city) || null,
						province: t(r.province) || null,
						postal: t(r.postal) || null,
						country: t(r.country) || null
					};
				})
			};
		}
	},
	companies: {
		title: 'Bulk Add Companies',
		noun: 'company(ies)',
		endpoint: API_COMPANIES + '?action=add',
		columns: [
			{ key: 'company_name', label: 'Company Name *', type: 'text', required: true },
			{ key: 'company_email', label: 'Email *', type: 'email', required: true },
			{ key: 'company_website', label: 'Website', type: 'text' },
			{ key: 'company_address', label: 'Address', type: 'text' },
			{ key: 'intern_allowance', label: 'Allowance', type: 'number' },
			{ key: 'partnership_status', label: 'Partnership Status', type: 'text' },
			{ key: 'max_internslots', label: 'Max Intern Slots', type: 'number' },
			{ key: 'revenue_growth', label: 'Revenue Growth', type: 'number' },
			{ key: 'profit_margins', label: 'Profit Margins', type: 'number' },
			{ key: 'roi', label: 'ROI', type: 'number' },
			{ key: 'roa', label: 'ROA', type: 'number' }
		],
		toPayload(rows) {
			return {
				companies: rows.map(r => {
					const out = {};
					BULK_MODES.companies.columns.forEach(c => { out[c.key] = String(r[c.key] ?? '').trim(); });
					return out;
				})
			};
		}
	}
};

let bulkMode = 'interns';
let bulkRows = [];
let isTextEditorView = false;

function bulkCfg() { return BULK_MODES[bulkMode]; }
function getBulkColumns() { return bulkCfg().columns; }
function colLabel(c) { return c.label.replace(' *', ''); }
function getBulkHeaderLine() { return getBulkColumns().map(colLabel).join(', '); }

function parseDelimitedLine(line, delim) {
	const out = [];
	let field = '';
	let inQuotes = false;
	for (let i = 0; i < line.length; i++) {
		const ch = line[i];
		if (inQuotes) {
			if (ch === '"') {
				if (line[i + 1] === '"') { field += '"'; i++; } else inQuotes = false;
			} else field += ch;
		} else if (ch === '"' && field.trim() === '') {
			inQuotes = true;
			field = '';
		} else if (ch === delim) {
			out.push(field.trim());
			field = '';
		} else field += ch;
	}
	out.push(field.trim());
	return out;
}

function textToMatrix(text) {
	return text.split(/\r?\n/)
		.filter(l => l.trim() !== '')
		.map(l => parseDelimitedLine(l, l.includes('\t') ? '\t' : ','));
}

function csvCell(v) {
	const s = String(v ?? '').replace(/[\r\n]+/g, ' ');
	return /[",]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
}

function normalizeDate(input) {
	if (input === undefined || input === null) return '';
	input = String(input).trim();
	if (!input) return '';
	if (/^\d{4}-\d{2}-\d{2}$/.test(input)) return input;
	if (!isNaN(input) && Number(input) > 20000) {
		const d = new Date(Math.round((Number(input) - 25569) * 86400000));
		return d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + String(d.getUTCDate()).padStart(2, '0');
	}
	const d = new Date(input);
	if (!isNaN(d.getTime())) {
		return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
	}
	return '';
}

function normalizeCell(col, value) {
	const v = String(value).trim();
	if (col.type === 'date') return normalizeDate(v);
	if (col.type === 'choice') return col.options.find(o => o.toLowerCase() === v.toLowerCase()) || v;
	return v;
}

function isHeaderRowLine(parts, cols) {
	if (parts.length < cols.length) return false;
	return cols.every((c, idx) => String(parts[idx] || '').replace(' *', '').trim().toLowerCase() === colLabel(c).toLowerCase());
}

function matrixToRows(matrix, forceSkipFirst) {
	const cols = getBulkColumns();
	let data = matrix.filter(r => r.some(c => String(c ?? '').trim() !== ''));
	if (data.length && (forceSkipFirst || isHeaderRowLine(data[0].map(String), cols))) data = data.slice(1);
	return data.map(parts => {
		const r = getEmptyBulkRow();
		cols.forEach((c, idx) => {
			const v = parts[idx];
			if (v === undefined || v === null || String(v).trim() === '') return;
			r[c.key] = normalizeCell(c, v);
		});
		return r;
	}).filter(r => !isRowEmpty(r));
}

function switchBulkMode(mode) {
	if (mode === bulkMode) return;
	if (bulkRows.some(r => !isRowEmpty(r)) && !confirm('Switching tables clears the rows you have entered. Continue?')) return;
	bulkMode = mode;
	setBulkMode(mode);
}

function setBulkMode(mode) {
	bulkMode = mode;
	document.getElementById('bulkModeInterns').className = 'btn btn-sm ' + (mode === 'interns' ? 'btn-primary' : 'btn-outline');
	document.getElementById('bulkModeCompanies').className = 'btn btn-sm ' + (mode === 'companies' ? 'btn-primary' : 'btn-outline');
	document.getElementById('bulkTitle').textContent = bulkCfg().title;
	document.getElementById('bulkHeaderHint').textContent = 'Column order: ' + getBulkHeaderLine();

	const fileInput = document.getElementById('bulkFileInput');
	if (fileInput) fileInput.value = '';

	resetBulkTable();
}

function initBulkAddPage() {
	setBulkMode(bulkMode);
	if (bulkMode === 'interns') {
		loadLookups().then(() => {
			if (!bulkRows.some(r => !isRowEmpty(r))) renderBulkTable();
		}).catch(err => console.error('Could not load schools and programs:', err));
	}
}

function getEmptyBulkRow() {
	const r = {};
	getBulkColumns().forEach(c => { r[c.key] = ''; });
	return r;
}

function isRowEmpty(r) {
	if (!r || typeof r !== 'object') return true;
	return !getBulkColumns().some(c => r[c.key] !== undefined && r[c.key] !== null && String(r[c.key]).trim() !== '');
}

function showBulkErrors(messages) {
	const box = document.getElementById('bulkErrorBox');
	if (!box) return;
	box.replaceChildren();
	if (!messages || !messages.length) { box.hidden = true; return; }
	box.appendChild(el('strong', null, 'These rows were not saved:'));
	const ul = el('ul');
	messages.forEach(m => ul.appendChild(el('li', null, m)));
	box.appendChild(ul);
	box.hidden = false;
}

function resetBulkTable() {
	bulkRows = [getEmptyBulkRow()];
	showBulkErrors([]);
	const textarea = document.getElementById('bulkTextarea');
	if (textarea) textarea.value = isTextEditorView ? getBulkHeaderLine() + '\n' : '';
	renderBulkTable();
}

function clearBulkRow(index) {
	if (bulkRows.length > 1) bulkRows.splice(index, 1);
	else bulkRows[0] = getEmptyBulkRow();
	pruneAndEnsureTrailingEmptyRow();
	renderBulkTable();
}

function pruneAndEnsureTrailingEmptyRow() {
	const activeEl = document.activeElement;
	let focusColIdx = -1;
	let focusRowIdx = -1;
	if (activeEl && activeEl.classList.contains('bulk-cell-input')) {
		const tr = activeEl.closest('tr');
		const td = activeEl.closest('td');
		if (tr && td) {
			focusRowIdx = parseInt(tr.dataset.rowIndex, 10);
			focusColIdx = [...tr.children].indexOf(td);
		}
	}

	let removedBeforeFocus = false;
	for (let i = bulkRows.length - 2; i >= 0; i--) {
		if (isRowEmpty(bulkRows[i])) {
			bulkRows.splice(i, 1);
			if (i <= focusRowIdx) removedBeforeFocus = true;
		}
	}

	if (bulkRows.length === 0 || !isRowEmpty(bulkRows[bulkRows.length - 1])) {
		bulkRows.push(getEmptyBulkRow());
	}

	if (removedBeforeFocus) {
		renderBulkTable();
		const tbody = document.getElementById('bulkTbody');
		if (tbody && tbody.children.length > 0) {
			const targetTr = tbody.children[Math.min(focusRowIdx, tbody.children.length - 1)];
			if (targetTr && targetTr.children[focusColIdx]) {
				const targetInp = targetTr.children[focusColIdx].querySelector('.bulk-cell-input');
				if (targetInp) targetInp.focus();
			}
		}
		return true;
	}
	return false;
}

function handleBulkCellChange(rIdx, tr) {
	const didReRender = pruneAndEnsureTrailingEmptyRow();
	if (!didReRender) {
		checkRowValidity(rIdx, tr);
		const tbody = document.getElementById('bulkTbody');
		if (tbody) {
			while (tbody.children.length < bulkRows.length) {
				const newIdx = tbody.children.length;
				tbody.appendChild(buildBulkRowElement(bulkRows[newIdx], newIdx, getBulkColumns()));
			}
			[...tbody.children].forEach((rowEl, idx) => {
				rowEl.dataset.rowIndex = String(idx);
				const n = rowEl.querySelector('.bulk-rownum');
				if (n) n.textContent = String(idx + 1);
			});
		}
	}
	updateBulkStatus();
}

function populateProgramDatalist(datalist, schoolName) {
	datalist.replaceChildren();
	const school = findSchoolByName(schoolName);
	if (!school) return;
	programsOfSchool(school.school_id).forEach(p => {
		const opt = document.createElement('option');
		opt.value = p.program_name;
		datalist.appendChild(opt);
	});
}

function updateRowProgramDatalist(tr, row) {
	const progInput = tr.querySelector('input[data-col-key="program_name"]');
	if (!progInput) return;
	const listId = progInput.getAttribute('list');
	const datalist = listId ? document.getElementById(listId) : null;
	if (datalist) populateProgramDatalist(datalist, row.school_name);
}

function buildBulkRowElement(row, rIdx, cols) {
	const tr = document.createElement('tr');
	tr.className = 'bulk-row';
	tr.dataset.rowIndex = String(rIdx);

	const tdCheck = document.createElement('td');
	tdCheck.className = 'bulk-check-cell';
	const cb = document.createElement('input');
	cb.type = 'checkbox';
	cb.className = 'bulk-row-cb';
	cb.setAttribute('aria-label', 'Select row ' + (rIdx + 1));
	cb.addEventListener('change', () => tr.classList.toggle('bulk-row-selected', cb.checked));
	tdCheck.append(cb, el('span', 'bulk-rownum', String(rIdx + 1)));
	tr.appendChild(tdCheck);

	const onEdit = (c, value) => {
		row[c.key] = value;
		if (row._serverErr) { delete row._serverErr[c.key]; delete row._serverErr['*']; }
		handleBulkCellChange(parseInt(tr.dataset.rowIndex, 10), tr);
	};

	cols.forEach(c => {
		const td = document.createElement('td');
		const val = row[c.key] || '';
		const input = document.createElement('input');
		input.className = 'bulk-cell-input';
		input.dataset.colKey = c.key;
		input.value = val;

		if (c.type === 'date') {
			input.type = 'date';
			input.addEventListener('input', e => onEdit(c, e.target.value));
			td.appendChild(input);
		} else if (c.type === 'school') {
			input.type = 'text';
			input.placeholder = 'Select or type school...';
			input.setAttribute('list', 'bulkSchoolList');
			input.addEventListener('input', e => {
				row[c.key] = e.target.value;
				updateRowProgramDatalist(tr, row);
				onEdit(c, e.target.value);
			});
			td.appendChild(input);
		} else if (c.type === 'program') {
			input.type = 'text';
			input.placeholder = 'Select or type program...';
			const wrap = el('div', 'bulk-cell-wrap');
			const listId = 'dl_prog_' + rIdx + '_' + Math.random().toString(36).slice(2, 8);
			const datalist = document.createElement('datalist');
			datalist.id = listId;
			populateProgramDatalist(datalist, row.school_name);
			input.setAttribute('list', listId);
			input.addEventListener('input', e => onEdit(c, e.target.value));
			wrap.append(input, datalist);
			td.appendChild(wrap);
		} else if (c.type === 'choice') {
			input.type = 'text';
			input.placeholder = 'Select or type...';
			const wrap = el('div', 'bulk-cell-wrap');
			const listId = 'dl_' + c.key + '_' + rIdx + '_' + Math.random().toString(36).slice(2, 8);
			const datalist = document.createElement('datalist');
			datalist.id = listId;
			c.options.forEach(o => {
				const opt = document.createElement('option');
				opt.value = o;
				datalist.appendChild(opt);
			});
			input.setAttribute('list', listId);
			input.addEventListener('input', e => onEdit(c, e.target.value));
			wrap.append(input, datalist);
			td.appendChild(wrap);
		} else {
			input.type = c.type === 'email' ? 'email' : 'text';
			if (c.type === 'number') input.inputMode = 'decimal';
			input.placeholder = c.required ? 'Required' : 'Optional';
			input.addEventListener('input', e => onEdit(c, e.target.value));
			td.appendChild(input);
		}
		tr.appendChild(td);
	});

	const tdAct = document.createElement('td');
	tdAct.style.textAlign = 'center';
	const clearBtn = makeBtn('Clear', 'btn-outline btn-sm', () => clearBulkRow(parseInt(tr.dataset.rowIndex, 10)));
	clearBtn.title = 'Clear this row';
	tdAct.appendChild(clearBtn);
	tr.appendChild(tdAct);

	checkRowValidity(rIdx, tr);
	return tr;
}

function renderBulkTable() {
	const theadRow = document.getElementById('bulkTheadRow');
	const tbody = document.getElementById('bulkTbody');
	if (!theadRow || !tbody) return;
	const cols = getBulkColumns();

	theadRow.innerHTML = '';
	const thCheck = document.createElement('th');
	thCheck.className = 'bulk-check-cell';
	thCheck.textContent = '#';
	theadRow.appendChild(thCheck);

	cols.forEach(c => {
		const th = document.createElement('th');
		th.textContent = c.label;
		theadRow.appendChild(th);
	});

	const thAct = document.createElement('th');
	thAct.style.width = '76px';
	thAct.style.textAlign = 'center';
	thAct.textContent = 'Action';
	theadRow.appendChild(thAct);

	tbody.innerHTML = '';
	bulkRows.forEach((row, rIdx) => tbody.appendChild(buildBulkRowElement(row, rIdx, cols)));
	updateBulkStatus();
}

function validateSingleRow(row) {
	if (isRowEmpty(row)) return { empty: true, valid: true, errors: {} };
	const cols = getBulkColumns();
	const errors = {};

	cols.forEach(c => {
		const val = String(row[c.key] ?? '').trim();

		if (c.required && val === '') { errors[c.key] = 'Required'; return; }
		if (val === '') return;

		if (c.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) errors[c.key] = 'Enter a valid email address';
		if (c.type === 'number' && (isNaN(Number(val)) || !isFinite(Number(val)))) errors[c.key] = 'Enter a number';
		if (c.type === 'date' && !/^\d{4}-\d{2}-\d{2}$/.test(val)) errors[c.key] = 'Use the format YYYY-MM-DD';
		if (c.type === 'choice' && !c.options.some(o => o.toLowerCase() === val.toLowerCase())) errors[c.key] = 'Choose one of: ' + c.options.join(', ');
	});

	if (bulkMode === 'interns' && lookupsLoaded && lookups.schools.length) {
		const schoolName = String(row.school_name ?? '').trim();
		const progName = String(row.program_name ?? '').trim();
		const school = schoolName ? findSchoolByName(schoolName) : null;
		if (schoolName && !school) errors.school_name = 'No school with this name exists';
		else if (school && progName && !findProgram(school.school_id, progName)) errors.program_name = 'This school has no program with this name';
	}

	return { empty: false, valid: Object.keys(errors).length === 0, errors };
}

function checkRowValidity(rIdx, tr) {
	const row = bulkRows[rIdx];
	if (!row || !tr) return;
	const res = validateSingleRow(row);
	const server = row._serverErr || {};
	const cols = getBulkColumns();

	[...tr.children].slice(1, 1 + cols.length).forEach((td, idx) => {
		const col = cols[idx];
		const inp = td.querySelector('.bulk-cell-input');
		if (!inp) return;
		const msg = (!res.empty && res.errors[col.key]) || server[col.key];
		inp.classList.toggle('bulk-cell-invalid', !!msg);
		inp.title = msg || '';
	});
	tr.classList.toggle('bulk-row-error', !!row._serverErr && Object.keys(row._serverErr).length > 0);
}

function updateBulkStatus() {
	const nonEmpty = bulkRows.filter(r => !isRowEmpty(r));
	const invalidCount = nonEmpty.filter(r => !validateSingleRow(r).valid).length;
	const msgEl = document.getElementById('bulkStatusMsg');
	if (!msgEl) return;

	if (nonEmpty.length === 0) msgEl.textContent = '0 rows entered';
	else if (invalidCount > 0) msgEl.textContent = `${nonEmpty.length} row(s) entered (${invalidCount} row(s) have incomplete or invalid fields)`;
	else msgEl.textContent = `${nonEmpty.length} valid row(s) ready to save`;
}

document.addEventListener('paste', e => {
	const bulkView = document.getElementById('ml-bulk-add');
	if (!bulkView || !bulkView.classList.contains('active')) return;
	const activeEl = document.activeElement;
	if (!activeEl || !activeEl.classList.contains('bulk-cell-input')) return;

	const clipboardData = e.clipboardData || window.clipboardData;
	const pastedText = clipboardData ? clipboardData.getData('text') : '';
	if (!pastedText || (!pastedText.includes('\t') && !pastedText.includes('\n'))) return;

	e.preventDefault();
	const lines = pastedText.split(/\r?\n/).filter(l => l.trim() !== '');
	const startTr = activeEl.closest('tr');
	const startRowIdx = parseInt(startTr.dataset.rowIndex, 10);
	const cols = getBulkColumns();
	const startColIdx = [...startTr.children].indexOf(activeEl.closest('td')) - 1;

	lines.forEach((line, rOffset) => {
		const cells = line.split('\t');
		const targetRowIdx = startRowIdx + rOffset;
		while (targetRowIdx >= bulkRows.length) bulkRows.push(getEmptyBulkRow());
		cells.forEach((cellVal, cOffset) => {
			const targetColIdx = startColIdx + cOffset;
			if (targetColIdx >= 0 && targetColIdx < cols.length) {
				bulkRows[targetRowIdx][cols[targetColIdx].key] = normalizeCell(cols[targetColIdx], cellVal);
			}
		});
	});

	pruneAndEnsureTrailingEmptyRow();
	renderBulkTable();
	toast(`Pasted ${lines.length} row(s) from clipboard.`, 'success');
});

document.addEventListener('keydown', e => {
	if (e.key !== 'Delete' && e.key !== 'Backspace') return;
	const bulkView = document.getElementById('ml-bulk-add');
	if (!bulkView || !bulkView.classList.contains('active')) return;
	const activeEl = document.activeElement;
	if (activeEl && (activeEl.tagName === 'INPUT' && activeEl.type !== 'checkbox' || activeEl.tagName === 'TEXTAREA' || activeEl.tagName === 'SELECT')) return;

	const selectedRows = document.querySelectorAll('.bulk-row-selected');
	if (selectedRows.length > 0) {
		e.preventDefault();
		const indices = [...selectedRows].map(tr => parseInt(tr.dataset.rowIndex, 10)).sort((a, b) => b - a);
		indices.forEach(idx => clearBulkRow(idx));
		toast('Cleared selected row(s).', 'success');
	}
});

function bulkRowsToText() {
	const cols = getBulkColumns();
	const dataLines = bulkRows.filter(r => !isRowEmpty(r))
		.map(r => cols.map(c => csvCell(r[c.key])).join(','));
	return [getBulkHeaderLine(), ...dataLines].join('\n');
}

function showBulkTableView() {
	isTextEditorView = false;
	document.getElementById('bulkTableViewWrap').style.display = 'block';
	document.getElementById('bulkTextViewWrap').style.display = 'none';
	document.getElementById('bulkViewToggleLabel').textContent = 'Text Editor (CSV)';
	renderBulkTable();
}

function toggleBulkTextEditor() {
	if (isTextEditorView) {
		syncBulkFromText();
		showBulkTableView();
		return;
	}
	isTextEditorView = true;
	document.getElementById('bulkTableViewWrap').style.display = 'none';
	document.getElementById('bulkTextViewWrap').style.display = 'block';
	document.getElementById('bulkViewToggleLabel').textContent = 'Switch to Table View';
	document.getElementById('bulkTextarea').value = bulkRowsToText();
}

function syncBulkFromText() {
	const textarea = document.getElementById('bulkTextarea');
	if (!textarea) return;
	const newRows = matrixToRows(textToMatrix(textarea.value), false);
	newRows.push(getEmptyBulkRow());
	bulkRows = newRows;
	updateBulkStatus();
}

function handleBulkFileImport(e) {
	const input = e.target;
	const file = input.files[0];
	if (!file) return;
	const hasHeaders = document.getElementById('bulkHasHeaders').checked;
	const isExcel = /\.(xlsx|xls)$/i.test(file.name);

	const reader = new FileReader();
	reader.onerror = () => { toast('Could not read that file.', 'error'); input.value = ''; };
	reader.onload = evt => {
		let matrix;
		try {
			if (isExcel) {
				if (typeof XLSX === 'undefined') {
					toast('The Excel library failed to load. Refresh the page and try again.', 'error');
					return;
				}
				const wb = XLSX.read(new Uint8Array(evt.target.result), { type: 'array' });
				matrix = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, defval: '' });
			} else {
				matrix = textToMatrix(String(evt.target.result));
			}
		} catch (err) {
			console.error(err);
			toast('Could not read that file.', 'error');
			return;
		} finally {
			input.value = '';
		}

		const rows = matrixToRows(matrix, hasHeaders);
		if (!rows.length) { toast('No data rows found in that file.', 'error'); return; }

		rows.push(getEmptyBulkRow());
		bulkRows = rows;
		showBulkErrors([]);
		if (isTextEditorView) document.getElementById('bulkTextarea').value = bulkRowsToText();
		else renderBulkTable();
		updateBulkStatus();
		toast(`Imported ${rows.length - 1} row(s).`, 'success');
	};
	if (isExcel) reader.readAsArrayBuffer(file); else reader.readAsText(file);
}

function submitBulkData() {
	if (isTextEditorView) syncBulkFromText();

	const src = [];
	bulkRows.forEach((r, i) => { if (!isRowEmpty(r)) src.push(i); });
	if (!src.length) {
		toast('Please enter at least one row before saving.', 'error');
		return;
	}

	for (const i of src) {
		if (!validateSingleRow(bulkRows[i]).valid) {
			if (isTextEditorView) showBulkTableView();
			else renderBulkTable();
			toast(`Row #${i + 1} has missing or invalid fields. Fix all highlighted cells before saving.`, 'error');
			return;
		}
	}

	const btn = document.getElementById('bulkSaveBtn');
	btn.disabled = true;
	showBulkErrors([]);

	const cfg = bulkCfg();
	apiPost(cfg.endpoint, cfg.toPayload(src.map(i => bulkRows[i])))
		.then(data => handleBulkResult(data, src))
		.catch(err => toast(err.message || 'Bulk submission failed.', 'error'))
		.finally(() => { btn.disabled = false; });
}

function handleBulkResult(data, src) {
	const cfg = bulkCfg();
	const errors = Array.isArray(data.errors) ? data.errors : [];

	if (data.success && !errors.length) {
		toast(`Saved ${data.inserted ?? src.length} ${cfg.noun}.`, 'success');
		resetBulkTable();
		refreshAll();
		showMasterlistView('home');
		return;
	}

	if (!errors.length) {
		toast(data.message || 'Bulk submission failed.', 'error');
		return;
	}

	const isMailWarning = e => bulkMode === 'interns' && /^Email\/token error/i.test(e.message || '');
	const mailWarnings = errors.filter(isMailWarning);
	const hard = errors.filter(e => !isMailWarning(e));
	const partial = data.inserted !== undefined;
	const saved = partial ? Number(data.inserted) || 0 : 0;

	if (mailWarnings.length) {
		toast(`${mailWarnings.length} intern(s) were saved, but the password email could not be sent. Resend the link manually.`, 'error');
	}

	if (!hard.length && partial) {
		toast(`Saved ${saved} ${cfg.noun}.`, 'success');
		resetBulkTable();
		refreshAll();
		showMasterlistView('home');
		return;
	}

	const failed = new Map();
	hard.forEach(e => {
		const tableIdx = src[Number(e.row)];
		if (tableIdx === undefined) return;
		const bucket = failed.get(tableIdx) || {};
		bucket[e.field && e.field !== 'database' ? e.field : '*'] = e.message || 'Could not save this row';
		failed.set(tableIdx, bucket);
	});

	let nextRows;
	if (partial) nextRows = bulkRows.filter((r, i) => failed.has(i));
	else nextRows = bulkRows.filter(r => !isRowEmpty(r));
	const keepIdx = partial ? [...failed.keys()].sort((a, b) => a - b) : src;

	nextRows.forEach((r, n) => { r._serverErr = failed.get(keepIdx[n]) || {}; });
	const messages = nextRows.map((r, n) => {
		const msgs = Object.values(r._serverErr);
		return msgs.length ? `Row ${n + 1}: ${[...new Set(msgs)].join('; ')}` : null;
	}).filter(Boolean);

	nextRows.push(getEmptyBulkRow());
	bulkRows = nextRows;
	if (isTextEditorView) showBulkTableView(); else renderBulkTable();
	showBulkErrors(messages.length ? messages : hard.map(e => e.message || 'Could not save'));

	toast(partial
		? `Saved ${saved} ${cfg.noun}. ${nextRows.length - 1} row(s) still need fixing.`
		: 'Nothing was saved. Fix the highlighted rows and try again.', 'error');
	if (partial && saved > 0) refreshAll();
}
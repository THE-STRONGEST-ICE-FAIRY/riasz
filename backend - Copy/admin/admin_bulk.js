// =========================================================================
// Bulk Add Feature Implementation
// =========================================================================

let bulkMode = 'schools';
let bulkRows = [];
let availableSchoolsData = [];
let isTextEditorView = false;

function getBulkHeaderLine() {
	return getBulkColumns().map(c => c.label.replace(' *', '')).join(', ');
}

function setBulkMode(mode) {
	bulkMode = mode;
	document.getElementById('bulkModeSchools').className = 'btn btn-sm ' + (mode === 'schools' ? 'btn-primary' : 'btn-outline');
	document.getElementById('bulkModeUsers').className = 'btn btn-sm ' + (mode === 'users' ? 'btn-primary' : 'btn-outline');
	document.getElementById('bulkTitle').textContent = mode === 'schools' ? 'Bulk Add Schools & Programs' : 'Bulk Add Users';

	const fileInput = document.getElementById('bulkFileInput');
	if (fileInput) fileInput.value = '';
	const textarea = document.getElementById('bulkTextarea');
	if (textarea) textarea.value = isTextEditorView ? getBulkHeaderLine() + '\n' : '';

	const headerHint = document.getElementById('bulkHeaderHint');
	if (headerHint) {
		headerHint.textContent = 'Column order: ' + getBulkHeaderLine();
	}

	postJson(HANDLER, { action: 'get_all_data' }).then(data => {
		availableSchoolsData = Array.isArray(data) ? data : [];
		resetBulkTable();
	}).catch(() => {
		availableSchoolsData = [];
		resetBulkTable();
	});
}

function initBulkAddPage() {
	setBulkMode(bulkMode);
}

function getBulkColumns() {
	if (bulkMode === 'schools') {
		return [
			{ key: 'school_name', label: 'School Name *', type: 'writable_school_dropdown', required: true },
			{ key: 'program_name', label: 'Program Name', type: 'text', required: false }
		];
	} else {
		return [
			{ key: 'first_name', label: 'First Name *', type: 'text', required: true },
			{ key: 'last_name', label: 'Last Name *', type: 'text', required: true },
			{ key: 'email', label: 'Email *', type: 'email', required: true },
			{ key: 'given_id', label: 'Given ID *', type: 'text', required: true },
			{ key: 'role', label: 'Role *', type: 'strict_dropdown', options: ['officer', 'program', 'executive'], required: true },
			{ key: 'school_name', label: 'School *', type: 'writable_school_dropdown', required: true },
			{ key: 'program_name', label: 'Program *', type: 'writable_program_dropdown', required: true }
		];
	}
}

function getEmptyBulkRow() {
	const cols = getBulkColumns();
	const r = {};
	cols.forEach(c => { r[c.key] = ''; });
	return r;
}

function isRowEmpty(r) {
	if (!r || typeof r !== 'object') return true;
	const cols = getBulkColumns();
	return !cols.some(c => {
		const val = r[c.key];
		return val !== undefined && val !== null && String(val).trim() !== '' && val !== 'n/a';
	});
}

function resetBulkTable() {
	bulkRows = [getEmptyBulkRow()];
	const textarea = document.getElementById('bulkTextarea');
	if (textarea) textarea.value = isTextEditorView ? getBulkHeaderLine() + '\n' : '';
	renderBulkTable();
}

function clearBulkRow(index) {
	if (bulkRows.length > 1) {
		bulkRows.splice(index, 1);
	} else {
		bulkRows[0] = getEmptyBulkRow();
	}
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
			const targetRowIdx = Math.min(focusRowIdx, tbody.children.length - 1);
			const targetTr = tbody.children[targetRowIdx];
			if (targetTr && targetTr.children[focusColIdx]) {
				const targetInp = targetTr.children[focusColIdx].querySelector('.bulk-cell-input');
				if (targetInp) targetInp.focus();
			}
		}
		return true;
	}
	return false;
}

function isCellNa(row, colKey) {
	if (bulkMode !== 'users') return false;
	const role = (row['role'] || '').trim().toLowerCase();
	if (colKey === 'school_name' && role === 'officer') return true;
	if (colKey === 'program_name' && (role === 'officer' || role === 'executive')) return true;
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
			});
		}
	}
	updateBulkStatus();
}

function buildBulkRowElement(row, rIdx, cols) {
	const tr = document.createElement('tr');
	tr.className = 'bulk-row';
	tr.dataset.rowIndex = String(rIdx);

	const tdCheck = document.createElement('td');
	tdCheck.style.textAlign = 'center';
	const cb = document.createElement('input');
	cb.type = 'checkbox';
	cb.className = 'bulk-row-cb';
	cb.setAttribute('aria-label', 'Select row ' + (rIdx + 1));
	cb.addEventListener('change', () => tr.classList.toggle('bulk-row-selected', cb.checked));
	tdCheck.appendChild(cb);
	tr.appendChild(tdCheck);

	cols.forEach(c => {
		const td = document.createElement('td');
		const na = isCellNa(row, c.key);

		if (na) {
			td.className = 'bulk-cell-na';
			td.textContent = 'n/a';
			row[c.key] = 'n/a';
		} else {
			if (row[c.key] === 'n/a') {
				row[c.key] = '';
			}
			const val = row[c.key] || '';

			if (c.type === 'writable_school_dropdown') {
				const wrap = el('div', 'bulk-cell-wrap');
				const input = document.createElement('input');
				input.type = 'text';
				input.className = 'bulk-cell-input';
				input.value = val;
				input.placeholder = 'Select or type school...';
				const listId = 'dl_school_' + rIdx + '_' + Math.random().toString(36).slice(2, 6);
				input.setAttribute('list', listId);

				const datalist = document.createElement('datalist');
				datalist.id = listId;
				availableSchoolsData.forEach(s => {
					const opt = document.createElement('option');
					opt.value = s.school_name;
					datalist.appendChild(opt);
				});

				const badge = el('span', 'cell-note-new', 'NEW');
				const updateNewBadge = v => {
					const trimmed = v.trim();
					const exists = availableSchoolsData.some(s => s.school_name.toLowerCase() === trimmed.toLowerCase());
					badge.style.display = (trimmed !== '' && !exists) ? 'inline-block' : 'none';
				};
				updateNewBadge(val);

				input.addEventListener('input', e => {
					row[c.key] = e.target.value;
					updateNewBadge(e.target.value);
					if (bulkMode === 'users') {
						updateRowProgramDatalist(tr, row);
					}
					handleBulkCellChange(parseInt(tr.dataset.rowIndex, 10), tr);
				});

				wrap.append(input, datalist, badge);
				td.appendChild(wrap);

			} else if (c.type === 'writable_program_dropdown') {
				const wrap = el('div', 'bulk-cell-wrap');
				const input = document.createElement('input');
				input.type = 'text';
				input.className = 'bulk-cell-input';
				input.dataset.colKey = 'program_name';
				input.value = val;
				input.placeholder = 'Select or type program...';
				const listId = 'dl_prog_' + rIdx + '_' + Math.random().toString(36).slice(2, 6);
				input.setAttribute('list', listId);

				const datalist = document.createElement('datalist');
				datalist.id = listId;
				populateProgramDatalist(datalist, row['school_name']);

				input.addEventListener('input', e => {
					row[c.key] = e.target.value;
					handleBulkCellChange(parseInt(tr.dataset.rowIndex, 10), tr);
				});

				wrap.append(input, datalist);
				td.appendChild(wrap);

			} else if (c.type === 'strict_dropdown') {
				const wrap = el('div', 'bulk-cell-wrap');
				const input = document.createElement('input');
				input.type = 'text';
				input.className = 'bulk-cell-input';
				input.value = val;
				input.placeholder = 'Select or type role...';
				const listId = 'dl_role_' + rIdx + '_' + Math.random().toString(36).slice(2, 6);
				input.setAttribute('list', listId);

				const datalist = document.createElement('datalist');
				datalist.id = listId;
				c.options.forEach(optVal => {
					const opt = document.createElement('option');
					opt.value = optVal;
					datalist.appendChild(opt);
				});

				input.addEventListener('input', e => {
					const prevRole = (row[c.key] || '').trim().toLowerCase();
					const newRole = e.target.value.trim().toLowerCase();
					row[c.key] = newRole;

					const prevSchoolNa = prevRole === 'officer';
					const newSchoolNa = newRole === 'officer';
					const prevProgNa = prevRole === 'officer' || prevRole === 'executive';
					const newProgNa = newRole === 'officer' || newRole === 'executive';

					if (prevSchoolNa !== newSchoolNa || prevProgNa !== newProgNa) {
						pruneAndEnsureTrailingEmptyRow();
						renderBulkTable();
						const tbody = document.getElementById('bulkTbody');
						const currentIdx = Math.min(parseInt(tr.dataset.rowIndex, 10), tbody.children.length - 1);
						const targetTr = tbody.children[currentIdx];
						if (targetTr) {
							const roleColIdx = cols.findIndex(col => col.key === 'role') + 1;
							const roleInp = targetTr.children[roleColIdx]?.querySelector('.bulk-cell-input');
							if (roleInp) {
								roleInp.focus();
								roleInp.setSelectionRange(roleInp.value.length, roleInp.value.length);
							}
						}
					} else {
						handleBulkCellChange(parseInt(tr.dataset.rowIndex, 10), tr);
					}
				});

				wrap.append(input, datalist);
				td.appendChild(wrap);

			} else {
				const input = document.createElement('input');
				input.type = c.type === 'email' ? 'email' : 'text';
				input.className = 'bulk-cell-input';
				input.value = val;
				input.placeholder = c.required ? 'Required' : 'Optional';
				input.addEventListener('input', e => {
					row[c.key] = e.target.value;
					handleBulkCellChange(parseInt(tr.dataset.rowIndex, 10), tr);
				});
				td.appendChild(input);
			}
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

function populateProgramDatalist(datalist, schoolName) {
	datalist.innerHTML = '';
	if (!schoolName) return;
	const schoolObj = availableSchoolsData.find(s => s.school_name.toLowerCase() === String(schoolName).trim().toLowerCase());
	if (schoolObj && Array.isArray(schoolObj.programs)) {
		schoolObj.programs.forEach(p => {
			const opt = document.createElement('option');
			opt.value = p.program_name;
			datalist.appendChild(opt);
		});
	}
}

function updateRowProgramDatalist(tr, row) {
	const progInput = tr.querySelector('input[data-col-key="program_name"]');
	if (!progInput) return;
	const listId = progInput.getAttribute('list');
	const datalist = listId ? document.getElementById(listId) : null;
	if (datalist) populateProgramDatalist(datalist, row['school_name']);
}

function renderBulkTable() {
	const theadRow = document.getElementById('bulkTheadRow');
	const tbody = document.getElementById('bulkTbody');
	if (!theadRow || !tbody) return;
	const cols = getBulkColumns();

	theadRow.innerHTML = '';
	const thCheck = document.createElement('th');
	thCheck.style.width = '42px';
	thCheck.style.textAlign = 'center';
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
	bulkRows.forEach((row, rIdx) => {
		tbody.appendChild(buildBulkRowElement(row, rIdx, cols));
	});

	updateBulkStatus();
}

function validateSingleRow(row) {
	if (isRowEmpty(row)) return { empty: true, valid: true, errors: {} };
	const cols = getBulkColumns();
	const errors = {};
	let valid = true;

	cols.forEach(c => {
		if (isCellNa(row, c.key)) return;
		const val = String(row[c.key] ?? '').trim();

		if (c.required && val === '') {
			valid = false;
			errors[c.key] = true;
		}
		if (c.type === 'email' && val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
			valid = false;
			errors[c.key] = true;
		}
		if (c.type === 'strict_dropdown' && !c.options.includes(val.toLowerCase())) {
			valid = false;
			errors[c.key] = true;
		}
	});

	return { empty: false, valid, errors };
}

function checkRowValidity(rIdx, tr) {
	const row = bulkRows[rIdx];
	if (!row || !tr) return;
	const res = validateSingleRow(row);
	const cols = getBulkColumns();

	const tds = [...tr.children].slice(1, 1 + cols.length);
	tds.forEach((td, idx) => {
		const col = cols[idx];
		const inp = td.querySelector('.bulk-cell-input');
		if (!inp) return;
		if (!res.empty && res.errors[col.key]) {
			inp.classList.add('bulk-cell-invalid');
		} else {
			inp.classList.remove('bulk-cell-invalid');
		}
	});
}

function updateBulkStatus() {
	const nonEmpty = bulkRows.filter(r => !isRowEmpty(r));
	const invalidCount = nonEmpty.filter(r => !validateSingleRow(r).valid).length;
	const msgEl = document.getElementById('bulkStatusMsg');
	if (!msgEl) return;

	if (nonEmpty.length === 0) {
		msgEl.textContent = '0 rows entered';
	} else if (invalidCount > 0) {
		msgEl.textContent = `${nonEmpty.length} row(s) entered (${invalidCount} row(s) have incomplete or invalid fields)`;
	} else {
		msgEl.textContent = `${nonEmpty.length} valid row(s) ready to save`;
	}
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
	const startTd = activeEl.closest('td');
	const startColIdx = [...startTr.children].indexOf(startTd) - 1;

	lines.forEach((line, rOffset) => {
		const cells = line.split('\t');
		const targetRowIdx = startRowIdx + rOffset;
		while (targetRowIdx >= bulkRows.length) {
			bulkRows.push(getEmptyBulkRow());
		}
		cells.forEach((cellVal, cOffset) => {
			const targetColIdx = startColIdx + cOffset;
			if (targetColIdx >= 0 && targetColIdx < cols.length) {
				const colKey = cols[targetColIdx].key;
				if (!isCellNa(bulkRows[targetRowIdx], colKey)) {
					bulkRows[targetRowIdx][colKey] = cellVal.trim();
				}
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
	if (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA' || activeEl.tagName === 'SELECT')) return;

	const selectedRows = document.querySelectorAll('.bulk-row-selected');
	if (selectedRows.length > 0) {
		e.preventDefault();
		const indices = [...selectedRows].map(tr => parseInt(tr.dataset.rowIndex, 10)).sort((a, b) => b - a);
		indices.forEach(idx => clearBulkRow(idx));
		toast('Cleared selected row(s).', 'success');
	}
});

function toggleBulkTextEditor() {
	isTextEditorView = !isTextEditorView;
	const tableWrap = document.getElementById('bulkTableViewWrap');
	const textWrap = document.getElementById('bulkTextViewWrap');
	const btn = document.getElementById('bulkViewToggleBtn');

	if (isTextEditorView) {
		tableWrap.style.display = 'none';
		textWrap.style.display = 'block';
		btn.textContent = 'Switch to Table View';

		const cols = getBulkColumns();
		const headerLine = getBulkHeaderLine();
		const nonEmpty = bulkRows.filter(r => !isRowEmpty(r));
		const dataLines = nonEmpty.map(r => {
			return cols.map(c => {
				const v = r[c.key];
				return (v === undefined || v === null || v === 'n/a') ? '' : String(v).trim();
			}).join(', ');
		});
		document.getElementById('bulkTextarea').value = [headerLine, ...dataLines].join('\n');
	} else {
		syncBulkFromText();
		tableWrap.style.display = 'block';
		textWrap.style.display = 'none';
		btn.textContent = 'Text Editor (CSV)';
		renderBulkTable();
	}
}

function isHeaderRowLine(parts, cols) {
	if (parts.length < cols.length) return false;
	return cols.every((c, idx) => {
		const expected = c.label.replace(' *', '').trim().toLowerCase();
		const actual = (parts[idx] || '').replace(' *', '').trim().toLowerCase();
		return actual === expected;
	});
}

function syncBulkFromText() {
	const textarea = document.getElementById('bulkTextarea');
	if (!textarea) return;
	const text = textarea.value;
	const lines = text.split(/\r?\n/).filter(l => l.trim() !== '');
	const cols = getBulkColumns();

	const newRows = [];
	lines.forEach((line, lineIdx) => {
		const delimiter = line.includes('\t') ? '\t' : ',';
		const parts = line.split(delimiter).map(p => p.trim());
		if (lineIdx === 0 && isHeaderRowLine(parts, cols)) {
			return;
		}
		const r = getEmptyBulkRow();
		cols.forEach((c, idx) => {
			if (parts[idx] !== undefined && parts[idx] !== '') {
				r[c.key] = c.key === 'role' ? parts[idx].toLowerCase() : parts[idx];
			}
		});
		if (!isRowEmpty(r)) {
			newRows.push(r);
		}
	});
	newRows.push(getEmptyBulkRow());
	bulkRows = newRows;
	updateBulkStatus();
}

function handleBulkFileImport(e) {
	const file = e.target.files[0];
	if (!file) return;
	const reader = new FileReader();
	reader.onload = function (evt) {
		const content = evt.target.result;
		const lines = content.split(/\r?\n/).filter(l => l.trim() !== '');
		const cols = getBulkColumns();
		const headerLine = getBulkHeaderLine();

		if (lines.length > 0) {
			const firstDelim = lines[0].includes('\t') ? '\t' : ',';
			const firstParts = lines[0].split(firstDelim).map(p => p.trim());
			if (!isHeaderRowLine(firstParts, cols)) {
				lines.unshift(headerLine);
			}
		} else {
			lines.push(headerLine);
		}

		document.getElementById('bulkTextarea').value = lines.join('\n');
		syncBulkFromText();
		if (!isTextEditorView) {
			renderBulkTable();
		}
		toast('File imported successfully.', 'success');
	};
	reader.readAsText(file);
}

function submitBulkData() {
	if (isTextEditorView) syncBulkFromText();

	const nonEmptyRows = bulkRows.filter(r => !isRowEmpty(r));
	if (nonEmptyRows.length === 0) {
		toast('Please enter at least one row before saving.', 'error');
		return;
	}

	for (let i = 0; i < nonEmptyRows.length; i++) {
		const res = validateSingleRow(nonEmptyRows[i]);
		if (!res.valid) {
			if (!isTextEditorView) renderBulkTable();
			toast(`Row #${i + 1} has missing or invalid fields. Fix all highlighted cells before saving.`, 'error');
			return;
		}
	}

	postRawJson(BULK_HANDLER, { mode: bulkMode, rows: nonEmptyRows })
		.then(res => {
			toast(res.message || 'Bulk entries saved successfully.', 'success');
			resetBulkTable();
			refreshAll();
			showMasterlistView('home');
		})
		.catch(err => toast(err.message || 'Bulk submission failed.', 'error'));
}
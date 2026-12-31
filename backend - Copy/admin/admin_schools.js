// =========================================================================
// Schools & programs
// =========================================================================

function addOptionalProgramInput() {
	const container = document.getElementById('optionalProgramsContainer');
	const row = el('div', 'optional-program-row');
	const input = document.createElement('input');
	input.type = 'text';
	input.name = 'optional_programs[]';
	input.placeholder = 'Program name (optional)';
	const removeBtn = makeBtn('Remove', 'btn-outline btn-sm', () => row.remove());
	row.append(input, removeBtn);
	container.appendChild(row);
	input.focus();
}

function resetOptionalProgramInputs() {
	const container = document.getElementById('optionalProgramsContainer');
	if (!container) return;
	container.innerHTML = `
		<label>Programs under this school (optional)</label>
		<div class="optional-program-row">
			<input type="text" name="optional_programs[]" placeholder="Program name (optional)">
			<button type="button" class="btn btn-outline btn-sm" onclick="addOptionalProgramInput()" title="Add another program">+</button>
		</div>
	`;
}

function editSchool(s) {
	formModal({
		title: 'Edit school',
		fields: [{ name: 'school_name', label: 'School name', required: true, value: s.school_name }],
		onSubmit: v => postText(HANDLER, { action: 'edit_school', school_id: s.school_id, school_name: v.school_name })
			.then(msg => { toast(msg, 'success'); return refreshAll(); })
	});
}

function deleteSchools(ids) {
	const rows = schoolTable.rows.filter(r => ids.includes(r.school_id));
	const programs = rows.reduce((a, r) => a + r.program_count, 0);
	const label = rows.length === 1 ? '“' + rows[0].school_name + '”' : rows.length + ' schools';
	if (!confirm('Delete ' + label + (programs ? ' and its ' + programs + ' program(s)' : '') + '? This cannot be undone.')) return;

	postText(HANDLER, { action: 'delete_schools', ids })
		.then(msg => { toast(msg, 'success'); schoolTable.selected.clear(); return refreshAll(); })
		.catch(err => toast(err.message, 'error'));
}

function openDirectorInfoModal(dir, contextLabel, roleLabel, onReturn) {
	const fullUser = (userTable && userTable.rows)
		? userTable.rows.find(u => String(u.id) === String(dir.user_id))
		: null;

	const u = fullUser || {
		id: dir.user_id,
		first_name: dir.first_name || '',
		last_name: dir.last_name || '',
		name: dir.name || ((dir.first_name || '') + ' ' + (dir.last_name || '')).trim(),
		email: dir.email || '—',
		given_id: dir.given_id || '—',
		role: roleLabel === 'Executive Director' ? 'executive' : 'program',
		roleLabel: roleLabel || 'Program Director',
		school: contextLabel || '—',
		program: roleLabel === 'Program Director' ? (contextLabel || '—') : '—',
		statusText: 'Active',
		created: null,
		profile_picture: dir.profile_picture || null
	};

	const wrap = el('div');
	const avatarRow = el('div', 'detail-avatar-row');
	avatarRow.append(renderAvatar(u, 'avatar-lg'), el('div', 'detail-avatar-name', u.name));
	wrap.appendChild(avatarRow);

	const dl = el('dl', 'detail-list');
	[
		['Full name', u.name], ['Email', u.email], ['Given ID', u.given_id || '—'],
		['Role', u.roleLabel], ['School', u.school || '—'], ['Program', u.program || '—'],
		['Status', u.statusText], ['Date created', fmtDate(u.created)]
	].forEach(([k, v]) => dl.append(el('dt', null, k), el('dd', null, v)));
	wrap.appendChild(dl);

	const actions = el('div', 'modal-actions');
	if (typeof onReturn === 'function') actions.append(makeBtn('Back', 'btn-outline', onReturn));
	actions.append(
		makeBtn('Edit user info', 'btn-primary', () => editUser(u, onReturn)),
		makeBtn('Close', 'btn-outline', () => closeModal('dynModal'))
	);
	wrap.appendChild(actions);
	showDyn(u.name, wrap);
}

function buildProgramManageRow(opts) {
	const row = el('li', 'program-item program-manage-row');

	const leftCol = el('div', 'program-manage-main');
	const titleWrap = el('div', 'program-manage-title');
	const text = el('span', 'program-name-label', opts.programName);
	const input = document.createElement('input');
	input.type = 'text';
	input.value = opts.programName;
	input.className = 'program-edit-input';
	input.style.display = 'none';
	titleWrap.append(text, input);

	const dirWrap = el('div', 'program-manage-director');
	const dirs = opts.directorDetails || [];
	if (dirs.length > 0) {
		dirWrap.appendChild(el('span', 'muted small', 'Program Director: '));
		dirs.forEach((d, idx) => {
			if (idx > 0) dirWrap.appendChild(document.createTextNode(', '));
			const linkBtn = document.createElement('button');
			linkBtn.type = 'button';
			linkBtn.className = 'director-link-btn';
			linkBtn.textContent = d.name;
			linkBtn.title = 'View / edit director info';
			linkBtn.addEventListener('click', () => opts.onViewDirector(d));
			dirWrap.appendChild(linkBtn);
		});
	} else {
		dirWrap.append(
			el('span', 'muted small', 'No Program Director '),
			makeBtn('+ Add program director user', 'btn-outline btn-xs', opts.onAddDirector)
		);
	}

	leftCol.append(titleWrap, dirWrap);

	const actions = el('div', 'row-actions');
	let editBtn, saveBtn, cancelBtn, delBtn;
	function setEditing(editing) {
		text.style.display = editing ? 'none' : '';
		input.style.display = editing ? 'inline-block' : 'none';
		editBtn.style.display = editing ? 'none' : '';
		delBtn.style.display = editing ? 'none' : '';
		saveBtn.style.display = editing ? '' : 'none';
		cancelBtn.style.display = editing ? '' : 'none';
		if (editing) input.focus();
	}

	editBtn = makeBtn('Edit', 'btn-outline', () => setEditing(true));
	saveBtn = makeBtn('Save', 'btn-primary', () => {
		const newName = input.value.trim();
		if (newName === '') { toast('Name cannot be empty.', 'error'); return; }
		if (!confirm(opts.confirmSave)) return;
		opts.onSave(newName);
	});
	cancelBtn = makeBtn('Cancel', 'btn-outline', () => { input.value = opts.programName; setEditing(false); });
	delBtn = makeBtn('Delete', 'btn-danger-text', () => {
		if (!confirm(opts.confirmDelete)) return;
		opts.onDelete();
	});

	input.addEventListener('keydown', e => {
		if (e.key === 'Enter') { e.preventDefault(); saveBtn.click(); }
		if (e.key === 'Escape') { e.stopPropagation(); cancelBtn.click(); }
	});

	actions.append(editBtn, saveBtn, cancelBtn, delBtn);
	row.append(leftCol, actions);
	setEditing(false);
	return row;
}

function openSchoolModal(schoolId) {
	const s = schoolTable.rows.find(r => String(r.school_id) === String(schoolId));
	if (!s) return;

	const body = el('div');
	const meta = el('div', 'detail-meta');

	const execWrap = el('span');
	const execDetails = s.executive_details || [];
	if (execDetails.length > 0) {
		execWrap.appendChild(document.createTextNode('Executive: '));
		execDetails.forEach((ed, idx) => {
			if (idx > 0) execWrap.appendChild(document.createTextNode(', '));
			const linkBtn = document.createElement('button');
			linkBtn.type = 'button';
			linkBtn.className = 'director-link-btn';
			linkBtn.textContent = ed.name;
			linkBtn.title = 'View / edit executive director info';
			linkBtn.addEventListener('click', () => {
				openDirectorInfoModal(ed, s.school_name, 'Executive Director', () => openSchoolModal(schoolId));
			});
			execWrap.appendChild(linkBtn);
		});
	} else {
		execWrap.appendChild(document.createTextNode('Executive: not assigned '));
		execWrap.appendChild(makeBtn('+ Add executive director user', 'btn-outline btn-xs', () => {
			closeModal('dynModal');
			openUserModalWithPrefill({ role: 'executive', schoolId: s.school_id });
		}));
	}

	meta.append(execWrap, statusBadge(s.status));
	body.appendChild(meta);

	const afterChange = msg => {
		toast(msg, 'success');
		return schoolTable.reload(true).then(() => { loadProgramFormSchools(); openSchoolModal(schoolId); });
	};

	if (s.programs.length) {
		const ul = el('ul', 'program-list program-manage-list');
		s.programs.forEach(p => ul.appendChild(buildProgramManageRow({
			programName: p.program_name,
			directorDetails: p.director_details || [],
			confirmSave: 'Save changes to this program?',
			confirmDelete: 'Delete this program?',
			onViewDirector: dir => {
				openDirectorInfoModal(dir, s.school_name + ' — ' + p.program_name, 'Program Director', () => openSchoolModal(schoolId));
			},
			onAddDirector: () => {
				closeModal('dynModal');
				openUserModalWithPrefill({ role: 'program', schoolId: s.school_id, programId: p.program_id, programName: p.program_name });
			},
			onSave: name => postText(HANDLER, { action: 'edit_program', program_id: p.program_id, program_name: name })
				.then(afterChange).catch(err => toast(err.message, 'error')),
			onDelete: () => postText(HANDLER, { action: 'delete_program', program_id: p.program_id })
				.then(afterChange).catch(err => toast(err.message, 'error'))
		})));
		body.appendChild(ul);
	} else {
		body.appendChild(el('p', 'empty-state', 'This school has no programs yet.'));
	}

	const actions = el('div', 'modal-actions');
	actions.append(
		makeBtn('Edit school name', 'btn-outline', () => editSchool(s)),
		makeBtn('Add program', 'btn-primary', () => { closeModal('dynModal'); openProgramModal(s.school_id); })
	);
	body.appendChild(actions);
	showDyn(s.school_name, body);
}

function initAddForms() {
	const schoolForm = document.getElementById('schoolForm');
	if (schoolForm) {
		schoolForm.addEventListener('submit', function (e) {
			e.preventDefault();
			const fd = new FormData(this);
			const openUserAfter = document.getElementById('openUserAfterSchool').checked;
			const createdSchoolName = String(fd.get('school_name') || '').trim();

			postText(HANDLER, fd)
				.then(async msg => {
					toast(msg, 'success');
					schoolForm.reset();
					resetOptionalProgramInputs();
					closeModal('addSchoolModal');
					await refreshAll();
					if (openUserAfter) {
						await openUserModalWithPrefill({ role: 'executive', schoolName: createdSchoolName });
					}
				})
				.catch(err => toast(err.message, 'error'));
		});
	}

	const programForm = document.getElementById('programForm');
	if (programForm) {
		programForm.addEventListener('submit', function (e) {
			e.preventDefault();
			const fd = new FormData(this);
			const openUserAfter = document.getElementById('openUserAfterProgram').checked;
			const targetSchoolId = String(fd.get('school_id') || '');
			const createdProgramName = String(fd.get('program_name') || '').trim();

			postText(HANDLER, fd)
				.then(async msg => {
					toast(msg, 'success');
					programForm.reset();
					closeModal('addProgramModal');
					await refreshAll();
					if (openUserAfter) {
						await openUserModalWithPrefill({ role: 'program', schoolId: targetSchoolId, programName: createdProgramName });
					}
				})
				.catch(err => toast(err.message, 'error'));
		});
	}
}

async function openUserModalWithPrefill(opts) {
	openModal('addUserModal');
	const roleSel = document.getElementById('user_role');
	if (roleSel && opts.role) roleSel.value = opts.role;
	await updateDropdowns();

	const schoolSel = document.getElementById('school_id');
	if (schoolSel) {
		if (opts.schoolId) schoolSel.value = opts.schoolId;
		else if (opts.schoolName) {
			const match = [...schoolSel.options].find(o => o.textContent.trim().toLowerCase() === opts.schoolName.toLowerCase());
			if (match) schoolSel.value = match.value;
		}
		if (opts.role === 'program' && schoolSel.value) {
			await loadUserFormPrograms();
			const progSel = document.getElementById('program_id');
			if (progSel) {
				if (opts.programId) progSel.value = String(opts.programId);
				else if (opts.programName) {
					const pMatch = [...progSel.options].find(o => o.textContent.trim().toLowerCase() === opts.programName.toLowerCase());
					if (pMatch) progSel.value = pMatch.value;
				}
			}
		}
	}
}

function openProgramModal(schoolId) {
	openModal('addProgramModal');
	loadProgramFormSchools().then(() => {
		if (schoolId) document.getElementById('schoolDropdown').value = schoolId;
	});
}

function loadProgramFormSchools() {
	const dropdown = document.getElementById('schoolDropdown');
	if (!dropdown) return Promise.resolve();

	return postJson(HANDLER, { action: 'get_schools' })
		.then(data => {
			const previous = dropdown.value;
			dropdown.innerHTML = '<option value="">Select School</option>';
			data.forEach(school => {
				const option = document.createElement('option');
				option.value = school.id;
				option.textContent = school.school_name;
				dropdown.appendChild(option);
			});
			if (previous) dropdown.value = previous;
		})
		.catch(() => { dropdown.innerHTML = '<option value="">Could not load schools</option>'; });
}
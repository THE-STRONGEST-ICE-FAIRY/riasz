// =========================================================================
// Users: actions, details, edit, My Profile, Change Password
// =========================================================================

function userAction(action, ids, confirmMsg) {
	if (!confirm(confirmMsg)) return;
	return postText(USER_HANDLER, { action, ids })
		.then(msg => { toast(msg, 'success'); userTable.selected.clear(); return refreshAll(); })
		.catch(err => toast(err.message, 'error'));
}

function editUser(u, onAfterSave) {
	const form = el('form', 'stacked-form flat');
	form.enctype = 'multipart/form-data';

	const previewRow = el('div', 'edit-avatar-row');
	const previewWrap = el('div', 'edit-avatar-preview-wrap');
	const previewImg = document.createElement('img');
	previewImg.className = 'edit-avatar-preview';
	previewImg.alt = 'Profile picture preview';
	const fallback = el('div', 'edit-avatar-preview edit-avatar-fallback', initialsOf(u.name));

	const showFallback = () => { previewImg.style.display = 'none'; fallback.style.display = 'flex'; };
	const showImage = src => {
		previewImg.onerror = showFallback;
		previewImg.src = src;
		previewImg.style.display = 'block';
		fallback.style.display = 'none';
	};
	if (u.profile_picture) showImage(u.profile_picture); else showFallback();
	previewWrap.append(previewImg, fallback);

	const fileInput = document.createElement('input');
	fileInput.type = 'file';
	fileInput.name = 'profile_picture';
	fileInput.accept = 'image/jpeg,image/png,image/gif,image/webp';
	fileInput.id = 'fm_profile_picture';
	fileInput.addEventListener('change', e => {
		const f = e.target.files && e.target.files[0];
		if (!f) return;
		if (f.size > 5 * 1024 * 1024) {
			toast('Profile picture must be 5 MB or smaller.', 'error');
			fileInput.value = '';
			return;
		}
		const reader = new FileReader();
		reader.onload = ev => showImage(ev.target.result);
		reader.readAsDataURL(f);
	});

	const uploadLabel = el('label', 'edit-upload-label', 'Change profile picture');
	uploadLabel.htmlFor = 'fm_profile_picture';

	const removeRow = el('div', 'modal-checkbox-row');
	const removeCb = document.createElement('input');
	removeCb.type = 'checkbox';
	removeCb.id = 'fm_remove_picture';
	removeCb.name = 'remove_picture';
	removeCb.value = '1';
	if (!u.profile_picture) removeCb.disabled = true;
	const removeLabel = el('label', null, 'Remove current profile picture');
	removeLabel.htmlFor = 'fm_remove_picture';
	removeRow.append(removeCb, removeLabel);

	const controls = el('div', 'edit-avatar-controls');
	controls.append(uploadLabel, fileInput, removeRow);
	previewRow.append(previewWrap, controls);
	form.appendChild(previewRow);

	[
		{ name: 'first_name', label: 'First name', required: true, value: u.first_name },
		{ name: 'last_name', label: 'Last name', required: true, value: u.last_name },
		{ name: 'email', label: 'Email', required: true, value: u.email, type: 'email' },
		{ name: 'schooluser_given_id', label: 'Given ID', required: true, value: u.given_id || '' }
	].forEach(f => {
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
	if (u.is_self) {
		actions.appendChild(makeBtn('Change Password', 'btn-outline', () =>
			openAdminChangePasswordDialog({ hasPassword: u.has_password !== false })));
	}
	const cancel = makeBtn('Cancel', 'btn-outline', () => closeModal('dynModal'));
	const save = el('button', 'btn btn-primary', 'Save changes');
	save.type = 'submit';
	actions.append(cancel, save);
	form.appendChild(actions);

	form.addEventListener('submit', async e => {
		e.preventDefault();
		const fd = new FormData(form);
		fd.append('action', 'edit_user');
		fd.append('user_id', u.id);

		const fileVal = fd.get('profile_picture');
		const hasFile = fileVal && typeof fileVal === 'object' && fileVal.size > 0;
		if (hasFile) fd.set('remove_picture', '0');
		else if (fd.get('remove_picture') !== '1') fd.set('remove_picture', '0');

		save.disabled = true;
		save.textContent = 'Saving…';
		try {
			const msg = await postText(USER_HANDLER, fd);
			toast(msg, 'success');
			await refreshAll();
			closeModal('dynModal');
			if (typeof onAfterSave === 'function') onAfterSave();
		} catch (err) {
			toast(err.message || 'Could not update user.', 'error');
		} finally {
			save.disabled = false;
			save.textContent = 'Save changes';
		}
	});

	showDyn('Edit user', form);
}

function openAdminChangePasswordDialog(opts) {
	opts = opts || {};
	const hasPassword = opts.hasPassword !== false;
	const form = el('form', 'stacked-form flat');

	if (hasPassword) {
		const wrapCur = el('div', 'fm-field');
		const labCur = el('label', null, 'Current password *');
		labCur.htmlFor = 'acpw_current';
		const inpCur = document.createElement('input');
		inpCur.type = 'password';
		inpCur.id = 'acpw_current';
		inpCur.name = 'current_password';
		inpCur.required = true;
		inpCur.autocomplete = 'current-password';
		wrapCur.append(labCur, inpCur);
		form.appendChild(wrapCur);
	}

	const wrapNew = el('div', 'fm-field');
	const labNew = el('label', null, 'New password *');
	labNew.htmlFor = 'acpw_new';
	const inpNew = document.createElement('input');
	inpNew.type = 'password';
	inpNew.id = 'acpw_new';
	inpNew.name = 'new_password';
	inpNew.required = true;
	inpNew.minLength = 8;
	inpNew.autocomplete = 'new-password';
	wrapNew.append(labNew, inpNew);
	form.appendChild(wrapNew);

	const wrapConfirm = el('div', 'fm-field');
	const labConfirm = el('label', null, 'Confirm new password *');
	labConfirm.htmlFor = 'acpw_confirm';
	const inpConfirm = document.createElement('input');
	inpConfirm.type = 'password';
	inpConfirm.id = 'acpw_confirm';
	inpConfirm.name = 'confirm_password';
	inpConfirm.required = true;
	inpConfirm.minLength = 8;
	inpConfirm.autocomplete = 'new-password';
	wrapConfirm.append(labConfirm, inpConfirm);
	form.appendChild(wrapConfirm);

	const actions = el('div', 'modal-actions');
	const cancel = makeBtn('Cancel', 'btn-outline', () => closeModal('dynModal'));
	const save = el('button', 'btn btn-primary', 'Save new password');
	save.type = 'submit';
	actions.append(cancel, save);
	form.appendChild(actions);

	form.addEventListener('submit', async e => {
		e.preventDefault();
		const newPw = inpNew.value;
		if (newPw !== inpConfirm.value) { toast('New password and confirmation do not match.', 'error'); return; }
		if (newPw.length < 8) { toast('Password must be at least 8 characters.', 'error'); return; }
		save.disabled = true;
		save.textContent = 'Saving…';
		try {
			const res = await fetch(CHANGE_PASSWORD_URL, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-Tab-Id': getTabId() },
				body: JSON.stringify({
					tabId: getTabId(),
					current_password: hasPassword ? form.querySelector('#acpw_current').value : '',
					new_password: newPw,
					confirm_password: inpConfirm.value
				})
			});
			let data;
			try { data = await res.json(); } catch { data = { status: 'error', message: 'Unexpected response from server.' }; }
			if (!res.ok || data.status !== 'success') throw new Error(data.message || 'Could not change password.');
			toast(data.message || 'Password updated.', 'success');
			closeModal('dynModal');
		} catch (err) {
			toast(err.message || 'Could not change password.', 'error');
		} finally {
			save.disabled = false;
			save.textContent = 'Save new password';
		}
	});

	showDyn('Change password', form);
}

function openUserDetails(u) {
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
	if (u.role !== 'admin' || u.is_self) actions.append(makeBtn('Edit', 'btn-outline', () => editUser(u)));
	actions.append(makeBtn('Close', 'btn-primary', () => closeModal('dynModal')));
	wrap.appendChild(actions);
	showDyn(u.name, wrap);
}

function openMyProfile() {
	if (!userTable || userTable.status !== 'ready') {
		toast('The user list is still loading. Try again in a moment.', 'error');
		return;
	}
	const me = userTable.rows.find(u => u.is_self);
	if (!me) { toast('Could not find your own account in the list.', 'error'); return; }
	openUserDetails(me);
}

function handleFormSubmit(event) {
	event.preventDefault();
	const form = event.target;
	const formData = new FormData(form);
	formData.append('action', 'create_user');

	if (formData.get('user_role') === 'admin') {
		const who = ((formData.get('user_first_name') || '') + ' ' + (formData.get('user_last_name') || '')).trim();
		if (!confirm('Give ' + (who || 'this person') + ' full ADMIN access?\n\nAdmins can create, archive and delete users, schools and programs.')) return;
		formData.append('confirm_admin', '1');
	}

	postText(USER_HANDLER, formData)
		.then(msg => {
			form.reset();
			updateDropdowns();
			closeModal('addUserModal');
			refreshAll();
			toast(msg || 'User created successfully.', 'success');
		})
		.catch(err => {
			console.error('Error creating user:', err);
			toast('Could not create user: ' + (err.message || 'Unknown error'), 'error');
		});
}

function currentRole() {
	const el = document.getElementById('user_role');
	return el ? el.value : '';
}

function roleNeedsSchool() {
	const r = currentRole();
	return r === 'executive' || r === 'program';
}

function openUserModal() {
	openModal('addUserModal');
	updateDropdowns();
}

function updateDropdowns() {
	const role = currentRole();
	const needsSchool = role === 'executive' || role === 'program';
	const needsProgram = role === 'program';

	const schoolBox = document.getElementById('schoolDropdownContainer');
	const programBox = document.getElementById('programDropdownContainer');
	const schoolSel = document.getElementById('school_id');
	const programSel = document.getElementById('program_id');

	schoolBox.style.display = needsSchool ? 'block' : 'none';
	schoolSel.disabled = !needsSchool;
	schoolSel.required = needsSchool;

	programBox.style.display = needsProgram ? 'block' : 'none';
	programSel.disabled = !needsProgram;
	programSel.required = needsProgram;
	programSel.innerHTML = '<option value="">Select a school first</option>';

	if (needsSchool) return loadUserFormSchools();
	return Promise.resolve();
}

function loadUserFormSchools() {
	// HANDLER now carries ?target=masterlist, so append with & not ?.
	return adminFetch(HANDLER + '&action=load_schools')
		.then(res => res.json())
		.then(schools => {
			const select = document.getElementById('school_id');
			const previous = select.value;
			select.innerHTML = '<option value="">Select a School</option>';
			schools.forEach(school => {
				const option = document.createElement('option');
				option.value = school.school_id;
				option.textContent = school.school_name;
				select.appendChild(option);
			});
			if (previous) select.value = previous;
		})
		.catch(err => console.error('Could not load schools:', err));
}

function loadUserFormPrograms() {
	if (currentRole() !== 'program') return Promise.resolve();
	const schoolId = document.getElementById('school_id').value;
	const programSel = document.getElementById('program_id');

	if (!schoolId) {
		programSel.innerHTML = '<option value="">Select a school first</option>';
		return Promise.resolve();
	}

	// Same as above: HANDLER already has a query string.
	return adminFetch(HANDLER + '&action=load_programs&school_id=' + encodeURIComponent(schoolId))
		.then(res => res.json())
		.then(programs => {
			programSel.innerHTML = '';
			if (programs.length === 0) {
				programSel.innerHTML = '<option value="">No programs for this school</option>';
				return;
			}
			programSel.innerHTML = '<option value="">Select a Program</option>';
			programs.forEach(program => {
				const option = document.createElement('option');
				option.value = program.program_id;
				option.textContent = program.program_name;
				programSel.appendChild(option);
			});
		})
		.catch(err => console.error('Could not load programs:', err));
}
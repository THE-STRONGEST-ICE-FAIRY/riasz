// =========================================================================
// officer_profile.js
// Officer self-service: header avatar, own-profile edit (aligned with Admin),
// change password, and read-only details for other officer-facing users.
// =========================================================================

function renderOfficerAvatar(user) {
	const trigger = document.getElementById('profileTrigger');
	if (!trigger) return;
	const src = resolvePhotoUrl(user);
	if (src !== '') {
		trigger.innerHTML = '<img src="' + src.replace(/"/g, '&quot;') +
			'" alt="Avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">';
		return;
	}
	const first = (user && (user.user_first_name || user.first_name)) || '';
	const last  = (user && (user.user_last_name  || user.last_name))  || '';
	const initials = ((first[0] || '') + (last[0] || '')).toUpperCase() || 'OF';
	trigger.textContent = initials;
}

function refreshOfficerAvatar() {
	return apiGet(API_OFFICER_USERS + '&action=me')
		.then(r => { if (r && r.success && r.user) renderOfficerAvatar(r.user); })
		.catch(err => console.warn('Could not render officer avatar:', err.message));
}

function openOfficerUserDetails(r) {
	const wrap = el('div');
	const avatarRow = el('div', 'detail-avatar-row');
	avatarRow.append(renderAvatar(r, 'avatar-lg'), el('div', 'detail-avatar-name', r.name));
	wrap.appendChild(avatarRow);

	const dl = el('dl', 'detail-list');
	[
		['Full name', r.name],
		['Email', r.email || '—'],
		['Given ID', r.given_id || '—'],
		['Role', r.roleLabel],
		['School', r.school || '—'],
		['Program', r.program || '—'],
		['Status', r.statusText],
		['Date created', fmtDay(r.created)]
	].forEach(([k, v]) => dl.append(el('dt', null, k), el('dd', null, v)));
	wrap.appendChild(dl);

	const actions = el('div', 'modal-actions');
	if (r.is_self) {
		actions.append(makeBtn('Edit', 'btn-outline', () => editOfficerSelf(r)));
	}
	actions.append(makeBtn('Close', 'btn-primary', () => closeModal('dynModal')));
	wrap.appendChild(actions);
	showDyn(r.name, wrap);
}

function openOfficerMyProfile() {
	if (!userTable || userTable.status !== 'ready') {
		toast('The user list is still loading. Try again in a moment.', 'error');
		return;
	}
	const me = userTable.rows.find(u => u.is_self);
	if (!me) {
		toast('Could not find your own account in the list.', 'error');
		return;
	}
	openOfficerUserDetails(me);
}

function editOfficerSelf(u) {
	const form = el('form', 'stacked-form flat two-col');
	form.enctype = 'multipart/form-data';

	// Avatar preview row (matches Admin's edit user modal design)
	const previewRow = el('div', 'edit-avatar-row fm-full');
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
	const existingSrc = resolvePhotoUrl(u);
	if (existingSrc) showImage(existingSrc); else showFallback();
	previewWrap.append(previewImg, fallback);

	const fileInput = document.createElement('input');
	fileInput.type = 'file';
	fileInput.name = 'profile_photo';
	fileInput.accept = 'image/jpeg,image/png,image/gif,image/webp';
	fileInput.id = 'fm_officer_profile_photo';
	fileInput.addEventListener('change', e => {
		const f = e.target.files && e.target.files[0];
		if (!f) return;
		if (f.size > 10 * 1024 * 1024) {
			toast('Profile picture must be 10 MB or smaller.', 'error');
			fileInput.value = '';
			return;
		}
		const reader = new FileReader();
		reader.onload = ev => showImage(ev.target.result);
		reader.readAsDataURL(f);
	});

	const uploadLabel = el('label', 'edit-upload-label', 'Change profile picture');
	uploadLabel.htmlFor = 'fm_officer_profile_photo';

	const controls = el('div', 'edit-avatar-controls');
	controls.append(uploadLabel, fileInput);
	previewRow.append(previewWrap, controls);
	form.appendChild(previewRow);

	const fields = [
		{ name: 'first_name', label: 'First name', required: true, value: u.first_name || '' },
		{ name: 'last_name', label: 'Last name', required: true, value: u.last_name || '' },
		{ name: 'email', label: 'Email', required: true, type: 'email', value: u.email || '', full: true },
		{ name: 'schooluser_given_id', label: 'Given ID', value: u.given_id || '' },
		{ name: 'contact_num', label: 'Contact number', value: u.contact_num || '' }
	];
	fields.forEach(f => {
		const wrap = el('div', 'fm-field' + (f.full ? ' fm-full' : ''));
		const label = el('label', null, f.label + (f.required ? ' *' : ''));
		label.htmlFor = 'fm_officer_' + f.name;
		const input = document.createElement('input');
		input.type = f.type || 'text';
		input.id = 'fm_officer_' + f.name;
		input.name = f.name;
		input.value = f.value;
		if (f.required) input.required = true;
		wrap.append(label, input);
		form.appendChild(wrap);
	});

	const actions = el('div', 'modal-actions');
	actions.appendChild(makeBtn('Change Password', 'btn-outline', () => {
		openOfficerChangePasswordDialog({ hasPassword: u.has_password !== false });
	}));
	const cancel = makeBtn('Cancel', 'btn-outline', () => closeModal('dynModal'));
	const save = el('button', 'btn btn-primary', 'Save changes');
	save.type = 'submit';
	actions.append(cancel, save);
	form.appendChild(actions);

	form.addEventListener('submit', async e => {
		e.preventDefault();
		const fd = new FormData(form);
		fd.append('action', 'update_self');

		save.disabled = true;
		save.textContent = 'Saving…';
		try {
			const res = await apiUpload(API_OFFICER_USERS, fd);
			if (!res || !res.success) {
				throw new Error((res && res.message) || 'Could not update profile.');
			}
			toast('Profile updated.', 'success');
			refreshOfficerAvatar();
			if (userTable) userTable.reload(true);
			closeModal('dynModal');
		} catch (err) {
			toast(err.message || 'Could not update profile.', 'error');
		} finally {
			save.disabled = false;
			save.textContent = 'Save changes';
		}
	});

	showDyn('Edit my profile', form, { wide: true });
}

function openOfficerChangePasswordDialog(opts) {
	opts = opts || {};
	const hasPassword = opts.hasPassword !== false;

	const fields = [];
	if (hasPassword) {
		fields.push({ name: 'current_password', label: 'Current password', required: true, type: 'password' });
	}
	fields.push(
		{ name: 'new_password', label: 'New password', required: true, type: 'password', attrs: { minlength: '8' } },
		{ name: 'confirm_password', label: 'Confirm new password', required: true, type: 'password', attrs: { minlength: '8' } }
	);

	formModal({
		modal: 'subModal',
		title: 'Change password',
		submit: 'Save new password',
		fields,
		onSubmit: async v => {
			if (v.new_password !== v.confirm_password) {
				throw new Error('New password and confirmation do not match.');
			}
			if (String(v.new_password || '').length < 8) {
				throw new Error('Password must be at least 8 characters.');
			}

			const tid = getTabId();
			const headers = {
				'Content-Type': 'application/json',
				'X-Requested-With': 'rias-officer'
			};
			if (tid) headers['X-Tab-Id'] = tid;

			const res = await fetch(CHANGE_PASSWORD_URL, {
				method: 'POST',
				credentials: 'same-origin',
				headers,
				body: JSON.stringify({
					tabId: tid,
					current_password: hasPassword ? v.current_password : '',
					new_password: v.new_password,
					confirm_password: v.confirm_password
				})
			});
			let data;
			try { data = await res.json(); } catch { data = { status: 'error', message: 'Unexpected response from server.' }; }
			if (!res.ok || data.status !== 'success') {
				throw new Error(data.message || 'Could not change password.');
			}
			toast(data.message || 'Password updated.', 'success');
		}
	});
}

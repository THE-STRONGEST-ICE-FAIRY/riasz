// =========================================================================
// officer_profile.js
// Officer self-service: header avatar, own-profile edit, change password,
// and read-only details for other officer-facing users.
// =========================================================================

// =========================================================================
// Officer self-service: header avatar, My Profile, edit-self, change-password
// =========================================================================

function renderOfficerAvatar(user) {
	const trigger = document.getElementById('profileTrigger');
	if (!trigger) return;
	const photo = user && user.profile_photo ? String(user.profile_photo).trim() : '';
	if (photo !== '') {
		const src = photo.startsWith('http') ? photo : '../../' + photo;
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
	return apiGet(API_OFFICER_USERS + '?action=me')
		.then(r => { if (r && r.success && r.user) renderOfficerAvatar(r.user); })
		.catch(err => console.warn('Could not render officer avatar:', err.message));
}

function openOfficerUserDetails(r) {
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

	const actions = el('div', 'modal-actions');
	actions.append(makeBtn('Close', 'btn-primary', () => closeModal('dynModal')));
	const wrap = el('div');
	wrap.append(dl, actions);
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
	editOfficerSelf(me);
}

function editOfficerSelf(u) {
	formModal({
		title: 'Edit my profile',
		columns: 2,
		wide: true,
		submit: 'Save changes',
		extraActions: [
			makeBtn('Change Password', 'btn-outline', () => {
				openOfficerChangePasswordDialog({ hasPassword: u.has_password !== false });
			})
		],
		fields: [
			{ name: 'first_name', label: 'First name', required: true, value: u.first_name || '' },
			{ name: 'last_name', label: 'Last name', required: true, value: u.last_name || '' },
			{ name: 'email', label: 'Email', required: true, type: 'email', value: u.email || '', full: true },
			{ name: 'schooluser_given_id', label: 'Given ID', value: u.given_id || '' },
			{ name: 'contact_num', label: 'Contact number', value: u.contact_num || '' },
			{ name: 'profile_photo', label: 'Profile photo (optional)', type: 'file', accept: 'image/*', full: true }
		],
		onSubmit: async v => {
			const fd = new FormData();
			fd.append('action', 'update_self');
			fd.append('first_name', String(v.first_name || '').trim());
			fd.append('last_name', String(v.last_name || '').trim());
			fd.append('email', String(v.email || '').trim());
			fd.append('schooluser_given_id', String(v.schooluser_given_id || '').trim());
			fd.append('contact_num', String(v.contact_num || '').trim());
			if (v.profile_photo instanceof File && v.profile_photo.size > 0) {
				fd.append('profile_photo', v.profile_photo);
			}

			const res = await apiUpload(API_OFFICER_USERS, fd);
			if (!res || !res.success) {
				throw new Error((res && res.message) || 'Could not update profile.');
			}
			toast('Profile updated.', 'success');

			// Refresh header avatar and the user table so both reflect the changes.
			refreshOfficerAvatar();
			if (userTable) userTable.reload(true);
		}
	});
}

// Change-password dialog for the officer. Opened as a sub-modal stacked on top
// of the edit-self modal. Uses the shared login/changepassword.php endpoint.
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
			const res = await fetch(CHANGE_PASSWORD_URL, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({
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
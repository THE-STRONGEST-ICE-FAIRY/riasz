// =========================================================================
// officer_interns.js
// Intern details, edit dialog, and delete handler.
// =========================================================================

// =========================================================================
// Interns: details, edit, delete
// =========================================================================

function openInternDetails(r) {
	const dl = el('dl', 'detail-list');
	[
		['Intern ID', '#' + r.intern_id], ['Full name', r.full_name || '—'], ['Email', r.email || '—'],
		['School user ID', r.schooluser_given_id || '—'], ['School', r.school_name || '—'], ['Program', r.program_name || '—'],
		['Birthdate', fmtDay(r.birthdate)], ['Gender', r.gender || '—'], ['City', r.city || '—'],
		['Province/State', r.province_or_state || '—'], ['Postal code', r.postal_code || '—'], ['Country', r.country || '—'],
		['Account status', r.account_status || '—']
	].forEach(([k, v]) => dl.append(el('dt', null, k), el('dd', null, v)));

	const actions = el('div', 'modal-actions');
	actions.append(
		makeBtn('Edit', 'btn-outline', () => editIntern(r)),
		makeBtn('Close', 'btn-primary', () => closeModal('dynModal'))
	);
	const wrap = el('div');
	wrap.append(dl, actions);
	showDyn(r.full_name || 'Intern', wrap);
}

function editIntern(r) {
	loadLookups().catch(err => {
		console.error(err);
		if (!lookupsLoaded) toast('Could not load schools and programs.', 'error');
	}).then(() => {
		const programOptions = sid => programsOfSchool(sid).map(p => ({ value: p.program_id, label: p.program_name }));
		const fallback = splitName(r.full_name);
		const nz = v => (v === undefined || v === null) ? '' : v;

		const form = formModal({
			title: 'Edit intern',
			columns: 2,
			wide: true,
			fields: [
				{ name: 'first_name', label: 'First name', required: true, value: r.first_name !== undefined ? r.first_name : fallback.first },
				{ name: 'last_name', label: 'Last name', required: true, value: r.last_name !== undefined ? r.last_name : fallback.last },
				{ name: 'email', label: 'Email', required: true, type: 'email', value: nz(r.email), full: true },
				{ name: 'schooluser_given_id', label: 'School user ID', required: true, value: nz(r.schooluser_given_id) },
				{ name: 'birthdate', label: 'Birthdate', type: 'date', value: nz(r.birthdate) },
				{
					name: 'gender', label: 'Gender', type: 'select', placeholder: 'Not set', value: nz(r.gender),
					options: [{ value: 'Male', label: 'Male' }, { value: 'Female', label: 'Female' }]
				},
				{ name: 'city', label: 'City', value: nz(r.city) },
				{ name: 'province_or_state', label: 'Province / State', value: nz(r.province_or_state) },
				{ name: 'postal_code', label: 'Postal code', value: nz(r.postal_code) },
				{ name: 'country', label: 'Country', value: nz(r.country) },
				{
					name: 'school_id', label: 'School', required: true, type: 'select', placeholder: 'Select school', value: nz(r.school_id),
					options: lookups.schools.map(s => ({ value: s.school_id, label: s.school_name }))
				},
				{
					name: 'program_id', label: 'Program', required: true, type: 'select', placeholder: 'Select program', value: nz(r.program_id),
					options: programOptions(r.school_id)
				}
			],
			onSubmit: v => {
				const blank = x => (x === undefined || String(x).trim() === '') ? null : String(x).trim();
				return apiPost(API_INTERNS + '?action=update', {
					intern_id: r.intern_id,
					first_name: v.first_name.trim(),
					last_name: v.last_name.trim(),
					email: v.email.trim(),
					schooluser_given_id: v.schooluser_given_id.trim(),
					birthdate: blank(v.birthdate),
					gender: blank(v.gender),
					city: blank(v.city),
					province_or_state: blank(v.province_or_state),
					postal_code: blank(v.postal_code),
					country: blank(v.country),
					program_id: v.program_id
				}).then(expectSuccess).then(() => { toast('Intern updated.', 'success'); return refreshAll(); });
			}
		});

		form.elements['school_id'].addEventListener('change', e => {
			setSelectOptions(form.elements['program_id'], programOptions(e.target.value), '', 'Select program');
		});
	});
}

// Shared delete handler for both the per-row "Delete" action and the bulk
// "Delete" bar. Mirrors admin's userAction(action, ids, confirmMsg): confirm,
// POST, toast the result, clear selection and refresh. The server refuses
// (returns success:false) if any selected intern has `internships` rows, so
// history is preserved — the toast surfaces that message verbatim.
function deleteInterns(ids, confirmMsg) {
	if (!confirm(confirmMsg)) return;
	return apiPost(API_INTERNS + '?action=delete', { intern_ids: ids })
		.then(expectSuccess)
		.then(data => {
			toast((data.deleted || ids.length) + ' intern(s) deleted.', 'success');
			if (internTable) internTable.selected.clear();
			return refreshAll();
		})
		.catch(err => toast(err.message || 'Could not delete intern(s).', 'error'));
}
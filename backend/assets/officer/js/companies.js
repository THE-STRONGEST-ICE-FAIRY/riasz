// =========================================================================
// officer_companies.js
// Company edit dialog, department/supervisor management.
// =========================================================================

// =========================================================================
// Companies: edit, departments and supervisors
// =========================================================================

function editCompany(c) {
	const nz = v => (v === undefined || v === null) ? '' : v;
	const num = { step: 'any' };
	formModal({
		title: 'Edit company',
		columns: 2,
		wide: true,
		fields: [
			{ name: 'company_name', label: 'Company name', required: true, value: nz(c.company_name) },
			{ name: 'company_email', label: 'Email', required: true, type: 'email', value: nz(c.company_email) },
			{ name: 'company_website', label: 'Website', value: nz(c.company_website) },
			{ name: 'company_address', label: 'Address', value: nz(c.company_address) },
			{ name: 'intern_allowance', label: 'Allowance', type: 'number', attrs: num, value: nz(c.intern_allowance) },
			{ name: 'partnership_status', label: 'Partnership status', value: nz(c.partnership_status) },
			{ name: 'max_internslots', label: 'Max intern slots', type: 'number', attrs: num, value: nz(c.max_internslots) },
			{ name: 'revenue_growth', label: 'Revenue growth', type: 'number', attrs: num, value: nz(c.revenue_growth) },
			{ name: 'profit_margins', label: 'Profit margins', type: 'number', attrs: num, value: nz(c.profit_margins) },
			{ name: 'roi', label: 'ROI', type: 'number', attrs: num, value: nz(c.roi) },
			{ name: 'roa', label: 'ROA', type: 'number', attrs: num, value: nz(c.roa) }
		],
		onSubmit: v => {
			const blank = x => (x === undefined || String(x).trim() === '') ? null : String(x).trim();
			const payload = { company_id: c.company_id };
			Object.keys(v).forEach(k => { payload[k] = blank(v[k]); });
			return apiPost(API_COMPANIES + '&action=update', payload)
				.then(expectSuccess)
				.then(() => { toast('Company updated.', 'success'); return refreshAll(); });
		}
	});
}

function refreshDepartmentsAndTables(companyId) {
	return Promise.all([openDepartments(companyId), companyTable.reload(true), supervisorTable.reload(true)]);
}

function openDepartments(companyId) {
	const company = companyTable.rows.find(r => String(r.company_id) === String(companyId));
	const title = (company ? company.company_name : 'Company') + ' — departments';
	const enc = encodeURIComponent(companyId);

	const loading = el('div');
	loading.appendChild(el('p', 'empty-state', 'Loading departments…'));
	showDyn(title, loading, { wide: true });

	return apiGet(API_DEPTS + '&action=get_departments&company_id=' + enc)
		.then(expectSuccess)
		.then(res => {
			const depts = res.data || [];
			return Promise.all(depts.map(d =>
				apiGet(API_DEPTS + '&action=get_supervisors_by_dept&department_id=' + encodeURIComponent(d.department_id))
					.then(expectSuccess)
					.then(r => r.data || [])
			)).then(sups => ({ depts, sups }));
		})
		.then(({ depts, sups }) => {
			if (document.getElementById('dynModal').hidden) return;

			const body = el('div');
			const head = el('div', 'dept-head');
			head.append(
				el('span', 'muted small', depts.length + (depts.length === 1 ? ' department' : ' departments')),
				makeBtn('+ Add department', 'btn-primary', () => departmentForm(companyId))
			);
			body.appendChild(head);

			if (!depts.length) body.appendChild(el('p', 'empty-state', 'This company has no departments yet.'));
			depts.forEach((d, i) => body.appendChild(buildDepartmentCard(companyId, d, sups[i])));
			showDyn(title, body, { wide: true });
		})
		.catch(err => {
			toast(err.message, 'error');
			closeModal('dynModal');
		});
}

function buildDepartmentCard(companyId, dept, supervisors) {
	const card = el('div', 'dept-card');
	const head = el('div', 'dept-card-head');
	const actions = el('div', 'dept-card-actions');
	actions.append(
		makeBtn('+ Add supervisor', 'btn-primary', () => supervisorForm(companyId, dept)),
		makeBtn('Edit', 'btn-outline', () => departmentForm(companyId, dept))
	);
	head.append(el('strong', null, dept.department_name), actions);
	card.appendChild(head);

	if (!supervisors.length) {
		card.appendChild(el('p', 'empty-state small', 'No supervisors yet.'));
		return card;
	}
	supervisors.forEach(s => {
		const row = el('div', 'mini-row');
		const left = el('div');
		const name = ((s.user_first_name || '') + ' ' + (s.user_last_name || '')).trim();
		const sub = [s.user_email, s.supervisor_jobrole, s.contact_no].filter(Boolean).join(' · ');
		left.append(el('div', 'mini-title', name), el('div', 'mini-sub', sub));
		row.append(left, makeBtn('Edit', 'btn-outline', () => supervisorForm(companyId, dept, s)));
		card.appendChild(row);
	});
	return card;
}

function departmentForm(companyId, dept) {
	formModal({
		modal: 'subModal',
		title: dept ? 'Edit department' : 'Add department',
		submit: dept ? 'Save changes' : 'Add department',
		fields: [{ name: 'department_name', label: 'Department name', required: true, value: dept ? dept.department_name : '', attrs: { placeholder: 'e.g. IT, HR' } }],
		onSubmit: v => apiPost(API_DEPTS + '&action=save_department', {
			department_id: dept ? dept.department_id : null,
			company_id: companyId,
			department_name: v.department_name.trim()
		}).then(expectSuccess).then(() => {
			toast(dept ? 'Department updated.' : 'Department added.', 'success');
			return refreshDepartmentsAndTables(companyId);
		})
	});
}

function supervisorForm(companyId, dept, s) {
	const nz = v => (v === undefined || v === null) ? '' : v;
	formModal({
		modal: 'subModal',
		title: s ? 'Edit supervisor' : 'Add supervisor — ' + dept.department_name,
		submit: s ? 'Save changes' : 'Add supervisor',
		fields: [
			{ name: 'first_name', label: 'First name', required: true, value: s ? nz(s.user_first_name) : '' },
			{ name: 'last_name', label: 'Last name', required: true, value: s ? nz(s.user_last_name) : '' },
			{ name: 'email', label: 'Email', required: true, type: 'email', value: s ? nz(s.user_email) : '' },
			{ name: 'jobrole', label: 'Job role', value: s ? nz(s.supervisor_jobrole) : '' },
			{ name: 'contact_no', label: 'Contact number', value: s ? nz(s.contact_no) : '' }
		],
		onSubmit: v => apiPost(API_DEPTS + '&action=save_supervisor', {
			user_id: s ? s.user_id : null,
			department_id: dept.department_id,
			first_name: v.first_name.trim(),
			last_name: v.last_name.trim(),
			email: v.email.trim(),
			jobrole: v.jobrole.trim(),
			contact_no: v.contact_no.trim()
		}).then(expectSuccess).then(() => {
			toast(s ? 'Supervisor updated.' : 'Supervisor added.', 'success');
			return refreshDepartmentsAndTables(companyId);
		})
	});
}
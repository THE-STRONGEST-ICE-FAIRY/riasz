// =========================================================================
// officer_tables.js
// DataTable instances for interns, companies, supervisors, and users,
// plus the shared refresh helper.
// =========================================================================

// =========================================================================
// Tables & shared state
// =========================================================================

let internTable, companyTable, supervisorTable, userTable;

function refreshAll() {
	const promises = [
		internTable.reload(true),
		companyTable.reload(true),
		supervisorTable.reload(true)
	];
	if (userTable) promises.push(userTable.reload(true));
	return Promise.all(promises);
}

function splitName(full) {
	const parts = String(full || '').trim().split(/\s+/);
	return { first: parts.shift() || '', last: parts.join(' ') };
}

function buildInternTable() {
	return new DataTable({
		key: 'interns',
		prefix: 'i_',
		mount: 'internTableMount',
		searchPlaceholder: 'Search name, email, school user ID, school…',
		id: r => r.intern_id,
		load: () => apiGet(API_INTERNS).then(d => {
			if (!Array.isArray(d)) throw new Error((d && d.message) || 'Could not load interns.');
			return d;
		}),
		onChange: renderHome,
		onAdd: () => openBulkAdd('interns'),
		addLabel: 'Add interns',
		columns: [
			{ key: 'id', label: 'ID', num: true, get: r => Number(r.intern_id), render: r => el('span', 'mono', '#' + r.intern_id) },
			{ key: 'name', label: 'Full name', sticky: true, get: r => r.full_name || '', render: r => el('strong', null, r.full_name || '—') },
			{ key: 'given_id', label: 'School user ID', get: r => r.schooluser_given_id || '' },
			{ key: 'program', label: 'Program', get: r => r.program_name || '' },
			{ key: 'school', label: 'School', get: r => r.school_name || '' },
			{ key: 'email', label: 'Email', get: r => r.email || '', render: r => el('span', 'muted', r.email || '') },
			{
				key: 'birthdate', label: 'Birthdate', get: r => r.birthdate || '',
				sortVal: r => Date.parse(r.birthdate || '') || 0,
				render: r => r.birthdate ? el('span', 'muted small', fmtDay(r.birthdate)) : mutedText('—')
			},
			{ key: 'gender', label: 'Gender', get: r => r.gender || '' },
			{ key: 'city', label: 'City', get: r => r.city || '' },
			{ key: 'province', label: 'Province/State', get: r => r.province_or_state || '' },
			{ key: 'postal', label: 'Postal code', get: r => r.postal_code || '' },
			{ key: 'country', label: 'Country', get: r => r.country || '' },
			{ key: 'status', label: 'Account status', get: r => r.account_status || '', render: r => statusBadge(r.account_status) }
		],
		filters: [
			{ key: 'school', label: 'Schools', get: r => r.school_name || 'No school' },
			{ key: 'status', label: 'Statuses', get: r => r.account_status || 'Unknown' },
			{ key: 'gender', label: 'Genders', get: r => r.gender || 'Not set' }
		],
		rowActions: r => [
			{ label: 'View details', run: () => openInternDetails(r) },
			{ label: 'Edit intern', run: () => editIntern(r) },
			{
				label: 'Delete', danger: true,
				run: () => deleteInterns([r.intern_id],
					'Permanently delete ' + (r.full_name || ('intern #' + r.intern_id)) + '? This cannot be undone.')
			}
		],
		bulkActions: [
			{
				label: 'Delete', danger: true,
				run: ids => deleteInterns(ids,
					'Permanently delete ' + ids.length + ' intern(s)? This cannot be undone.')
			}
		]
	});
}

function buildCompanyTable() {
	const numCol = (key, label, field) => ({
		key, label, num: true, get: r => numOrBlank(r[field]), sortVal: r => numSort(r[field])
	});
	return new DataTable({
		key: 'companies',
		prefix: 'c_',
		mount: 'companyTableMount',
		searchPlaceholder: 'Search company, email, address, status…',
		id: r => r.company_id,
		load: () => apiGet(API_COMPANIES).then(d => {
			if (!d || d.success === false) throw new Error((d && d.message) || 'Could not load companies.');
			return d.data || [];
		}),
		onChange: renderHome,
		onAdd: () => openBulkAdd('companies'),
		addLabel: 'Add companies',
		columns: [
			{ key: 'id', label: 'ID', num: true, get: r => Number(r.company_id), render: r => el('span', 'mono', '#' + r.company_id) },
			{ key: 'name', label: 'Company', sticky: true, get: r => r.company_name || '', render: r => el('strong', null, r.company_name || '—') },
			{ key: 'email', label: 'Email', get: r => r.company_email || '', render: r => el('span', 'muted', r.company_email || '') },
			{ key: 'website', label: 'Website', get: r => r.company_website || '' },
			{ key: 'address', label: 'Address', get: r => r.company_address || '' },
			numCol('allowance', 'Allowance', 'intern_allowance'),
			{ key: 'partnership', label: 'Partnership status', get: r => r.partnership_status || '', render: r => r.partnership_status ? el('span', 'chip', r.partnership_status) : mutedText('—') },
			numCol('slots', 'Max intern slots', 'max_internslots'),
			numCol('revenue', 'Revenue growth', 'revenue_growth'),
			numCol('margins', 'Profit margins', 'profit_margins'),
			numCol('roi', 'ROI', 'roi'),
			numCol('roa', 'ROA', 'roa'),
			{ key: 'departments', label: 'Departments', num: true, get: r => Number(r.departments) || 0 }
		],
		// Typable: text-input combobox with substring matching (see datatable.js).
		filters: [{ key: 'partnership', label: 'Partnership statuses', get: r => r.partnership_status || 'Not set', typable: true }],
		rowActions: r => [
			{ label: 'Manage departments', run: () => openDepartments(r.company_id) },
			{ label: 'Edit company', run: () => editCompany(r) }
		]
	});
}

function buildSupervisorTable() {
	return new DataTable({
		key: 'supervisors',
		prefix: 'sv_',
		mount: 'supervisorTableMount',
		searchPlaceholder: 'Search name, email, role, department, company…',
		id: r => r.supervisor_id,
		load: () => apiGet(API_DEPTS + '?action=get_all_supervisors_table').then(d => {
			if (!d || d.success === false) throw new Error((d && d.message) || 'Could not load supervisors.');
			return d.data || [];
		}),
		onChange: renderHome,
		columns: [
			{ key: 'id', label: 'ID', num: true, get: r => Number(r.supervisor_id), render: r => el('span', 'mono', '#' + r.supervisor_id) },
			{ key: 'name', label: 'Name', sticky: true, get: r => r.full_name || '', render: r => el('strong', null, r.full_name || '—') },
			{ key: 'email', label: 'Email', get: r => r.user_email || '', render: r => el('span', 'muted', r.user_email || '') },
			{ key: 'contact', label: 'Contact no.', get: r => r.contact_no || '' },
			{ key: 'role', label: 'Job role', get: r => r.supervisor_jobrole || '' },
			{ key: 'department', label: 'Department', get: r => r.department_name || '' },
			{ key: 'company', label: 'Company', get: r => r.company_name || '' }
		],
		filters: [
			{ key: 'company', label: 'Companies', get: r => r.company_name || 'No company', typable: true },
			{ key: 'department', label: 'Departments', get: r => r.department_name || 'No department', typable: true }
		]
	});
}

// Officer-facing users table. Read-only for other users; own row can be edited.
function buildUserTable() {
	return new DataTable({
		key: 'officer_users',
		prefix: 'ou_',
		mount: 'userTableMount',
		searchPlaceholder: 'Search name, email, given ID, school, program…',
		id: r => r.id,
		load: () => apiGet(API_OFFICER_USERS + '?action=list').then(d => {
			if (!d || d.success === false) throw new Error((d && d.message) || 'Could not load users.');
			return (d.users || []).map(u => Object.assign({}, u, {
				name: ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email || '—',
				roleLabel: ROLE_LABELS[u.role] || (u.role ? u.role.charAt(0).toUpperCase() + u.role.slice(1) : 'User'),
				statusText: u.archived ? 'Archived' : (u.has_password ? 'Active' : 'Pending')
			}));
		}),
		columns: [
			{ key: 'name', label: 'Full name', sticky: true, get: r => r.name, render: r => el('strong', null, r.name) },
			{ key: 'email', label: 'Email', get: r => r.email || '', render: r => el('span', 'muted', r.email || '') },
			{ key: 'given_id', label: 'Given ID', get: r => r.given_id || '' },
			{ key: 'role', label: 'Role', get: r => r.roleLabel, render: r => el('span', 'chip', r.roleLabel) },
			{ key: 'school', label: 'School', get: r => r.school || '', render: r => r.school || mutedText('—') },
			{ key: 'program', label: 'Program', get: r => r.program || '', render: r => r.program || mutedText('—') },
			{
				key: 'status', label: 'Status', get: r => r.statusText,
				render: r => el('span',
					'badge ' + (r.statusText === 'Active' ? 'badge-active' : (r.statusText === 'Pending' ? 'badge-pending' : 'badge-archived')),
					r.statusText)
			}
		],
		filters: [
			{ key: 'role', label: 'Roles', get: r => r.roleLabel, typable: true },
			{ key: 'school', label: 'Schools', get: r => r.school || 'No school', typable: true }
		],
		rowActions: r => r.is_self
			? [{ label: 'Edit my profile', run: () => editOfficerSelf(r) }]
			: [{ label: 'View details', run: () => openOfficerUserDetails(r) }]
	});
}
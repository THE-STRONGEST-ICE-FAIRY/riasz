// =========================================================================
// Init
// =========================================================================

function startAdminPage() {
	const roleSelect = document.getElementById('user_role');
	const schoolSelect = document.getElementById('school_id');
	if (roleSelect) roleSelect.addEventListener('change', updateDropdowns);
	if (schoolSelect) schoolSelect.addEventListener('change', loadUserFormPrograms);

	initAddForms();
	updateDropdowns();
	loadProgramFormSchools();

	const p = new URLSearchParams(location.search);
	const tab = p.get('tab');
	if (tab && document.getElementById(tab) && document.getElementById(tab).tagName === 'SECTION') showPage(tab);
	showMasterlistView(p.get('view') || 'home');
	loadAdminDashboard();

	schoolTable = buildSchoolTable();
	userTable = buildUserTable();

	wrapTableReload(schoolTable, 'schoolTableMount');
	wrapTableReload(userTable, 'userTableMount');
	observeTableMount('schoolTableMount');
	observeTableMount('userTableMount');

	renderHome();
	schoolTable.reload(true);
	userTable.reload(true);
	requestAnimationFrame(fitVisibleTables);
}

document.addEventListener('DOMContentLoaded', function () {
	if (!getTabId()) { goToLogin(); return; }

	postJson(HANDLER, { action: 'whoami' })
		.then(() => {
			document.documentElement.classList.remove('auth-pending');
			startAdminPage();
		})
		.catch(err => {
			if (err && err.authFailed) return;
			document.documentElement.classList.remove('auth-pending');
			document.body.textContent = 'Could not verify your session. Please reload the page.';
		});
});
// =========================================================================
// officer_layout.js
// Sidebar/navigation, profile menu, logout, and the DOMContentLoaded
// bootstrap that wires all modules together.
// =========================================================================

// =========================================================================
// Layout: sidebar, navigation, profile menu
// =========================================================================

if (window.lucide) lucide.createIcons();

const sidebar = document.getElementById('sidebar');
const mainContent = document.getElementById('mainContent');
const sidebarToggle = document.getElementById('sidebarToggle');
const profileTrigger = document.getElementById('profileTrigger');
const profilePanel = document.getElementById('profilePanel');
const profileMenuContainer = document.getElementById('profileMenu');
const navButtons = document.querySelectorAll('#mainNav .sidebar-item');

let isCollapsed = true;

function updateLayout(collapsedState) {
	isCollapsed = collapsedState;
	const isMobile = window.innerWidth < 768;

	if (isCollapsed) {
		sidebar.classList.add('sidebar-collapsed');
		sidebar.classList.remove('sidebar-expanded');
		mainContent.style.transform = 'translateX(0)';
	} else {
		sidebar.classList.add('sidebar-expanded');
		sidebar.classList.remove('sidebar-collapsed');
		mainContent.style.transform = isMobile ? 'translateX(256px)' : 'translateX(176px)';
	}
}

sidebarToggle.addEventListener('click', () => updateLayout(!isCollapsed));

sidebar.addEventListener('mouseleave', () => {
	if (!isCollapsed) updateLayout(true);
});

function showPage(pageId) {
	document.querySelectorAll('section').forEach(sec => sec.classList.remove('active'));
	const targetSection = document.getElementById(pageId);
	if (targetSection) targetSection.classList.add('active');

	navButtons.forEach(btn => {
		btn.classList.toggle('nav-active', btn.getAttribute('data-page') === pageId);
	});

	if (pageId === 'dashboard') initDashboardPage();
	if (pageId === 'rubrics') initRubricsPage();
	if (pageId === 'progress') initProgressPage();
	if (pageId === 'reports') initReportsPage();

	setParams({ tab: pageId === 'dashboard' ? null : pageId });
	if (window.innerWidth < 768) updateLayout(true);
}

navButtons.forEach(button => {
	button.addEventListener('click', () => showPage(button.getAttribute('data-page')));
});

profileTrigger.addEventListener('click', e => {
	e.stopPropagation();
	profilePanel.classList.toggle('show');
});

profileMenuContainer.addEventListener('mouseleave', () => profilePanel.classList.remove('show'));
document.addEventListener('click', () => profilePanel.classList.remove('show'));

function handleLogout() {
	window.location.replace('../login/logout.php');
}

window.addEventListener('resize', () => updateLayout(isCollapsed));

// =========================================================================
// Init
// =========================================================================

document.addEventListener('DOMContentLoaded', function () {
	const p = new URLSearchParams(location.search);
	const tab = p.get('tab');
	if (tab && document.getElementById(tab) && document.getElementById(tab).tagName === 'SECTION') showPage(tab);

	internTable = buildInternTable();
	companyTable = buildCompanyTable();
	supervisorTable = buildSupervisorTable();
	userTable = buildUserTable();
	renderHome();
	initDashboardPage();

	loadLookups().catch(err => console.error('Could not load schools and programs:', err));
	showMasterlistView(p.get('view') || 'home');

	// Verify the server session BEFORE firing the four table loads. This is
	// the fix for the "restored tab group" case: sessionStorage still has a
	// tabId from yesterday but $_SESSION['accounts'][tabId] is gone (GC'd or
	// lost with the PHPSESSID cookie), so every API call would 401. apiRequest
	// already redirects on a 401 — this probe just makes sure we don't fire
	// four table loads before that redirect happens.
	apiGet(API_OFFICER_USERS + '?action=me')
		.then(r => {
			if (!r || !r.success) {
				// Non-401 failure (e.g. 403 "wrong role"). apiRequest didn't
				// redirect, so don't log them out — just stop here.
				console.error('Session check failed:', r && (r.message || r.error));
				return;
			}
			renderOfficerAvatar(r.user);
			internTable.reload(true);
			companyTable.reload(true);
			supervisorTable.reload(true);
			userTable.reload(true);
		})
		.catch(err => {
			// 401 path: apiRequest already called handleAuthFailure, so the
			// browser is navigating to LOGIN_URL. Just log for the console.
			console.error('Session check failed:', err.message);
		});
});
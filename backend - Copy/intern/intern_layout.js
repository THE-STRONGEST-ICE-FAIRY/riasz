/* =========================================================
   Layout, navigation, profile panel, notification popover
   ========================================================= */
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
        if (isMobile) {
            mainContent.style.transform = 'translateX(256px)';
        } else {
            mainContent.style.transform = 'translateX(176px)';
        }
    }
}

sidebarToggle.addEventListener('click', () => {
    updateLayout(!isCollapsed);
});

sidebar.addEventListener('mouseleave', () => {
    if (!isCollapsed) updateLayout(true);
});

function showPage(pageId) {
    document.querySelectorAll('main > section').forEach(sec => sec.classList.remove('active'));
    const targetSection = document.getElementById(pageId);
    if (targetSection) targetSection.classList.add('active');

    navButtons.forEach(btn => {
        if (btn.getAttribute('data-page') === pageId) {
            btn.classList.add('nav-active');
        } else {
            btn.classList.remove('nav-active');
        }
    });

    if (window.innerWidth < 768) updateLayout(true);
}

navButtons.forEach(button => {
    button.addEventListener('click', () => {
        showPage(button.getAttribute('data-page'));
    });
});

document.querySelectorAll('.subtab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.subtab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.subtab-panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(btn.dataset.ptab).classList.add('active');
    });
});

profileTrigger.addEventListener('click', (e) => {
    e.stopPropagation();
    profilePanel.classList.toggle('show');
});

profileMenuContainer.addEventListener('mouseleave', () => {
    profilePanel.classList.remove('show');
});

const notifBellBtn = document.getElementById('notifBellBtn');
const notifPopover = document.getElementById('notifPopover');
notifBellBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    notifPopover.classList.toggle('open');
});
document.addEventListener('click', (e) => {
    if (!notifPopover.contains(e.target) && e.target !== notifBellBtn) {
        notifPopover.classList.remove('open');
    }
});
document.querySelectorAll('.notif-pop-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.notif-pop-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        const isNotifs = tab.dataset.ntab === 'notifs';
        document.getElementById('notifList').style.display = isNotifs ? 'flex' : 'none';
        document.getElementById('eventList').style.display = isNotifs ? 'none' : 'flex';
    });
});
/* =========================================================
   Core utilities (shared by all intern scripts)
   ========================================================= */

/* Backdrop-click close: only when BOTH press and release are on the backdrop
   itself. Pressing inside the modal and releasing outside no longer closes it. */
function trapBackdrop(modalEl, closeFn) {
    let downOn = false;
    modalEl.addEventListener('mousedown', e => { downOn = (e.target === modalEl); });
    modalEl.addEventListener('mouseup', e => {
        if (downOn && e.target === modalEl) closeFn();
        downOn = false;
    });
}

function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function getTimeGreeting() {
    const hour = new Date().getHours();
    if (hour < 12) return "Morning";
    if (hour < 18) return "Afternoon";
    return "Evening";
}

function formatDate() {
    const d = new Date();
    return d.toLocaleDateString("en-US", {
        weekday: "long",
        month: "long",
        day: "2-digit",
        year: "numeric"
    });
}

async function apiJson(endpoint, action, payload = null) {
    const tabId = getActiveTabId();
    const url = new URL(endpoint, window.location.href);
    url.searchParams.set('action', action);
    if (tabId) url.searchParams.set('tabId', tabId);

    const opts = { method: 'GET' };
    if (payload instanceof FormData) {
        opts.method = 'POST';
        if (tabId && !payload.has('tabId')) payload.append('tabId', tabId);
        opts.body = payload;
    } else if (payload !== null) {
        opts.method = 'POST';
        opts.headers = { 'Content-Type': 'application/json' };
        opts.body = JSON.stringify({ ...payload, tabId });
    }

    const res = await fetch(url.toString(), opts);
    const data = await res.json();
    if (!res.ok || data.status === 'error' || data.error) {
        throw new Error(data.error || data.message || 'Request failed');
    }
    return data;
}
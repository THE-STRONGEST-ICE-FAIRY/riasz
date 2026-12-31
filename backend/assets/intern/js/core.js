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

function resolveApiUrl(endpoint) {
    const normalized = String(endpoint || '').trim();
    const targetMap = {
        'intern_api.php': 'intern_api',
        'intern-api.php': 'intern-api',
        'intern_api': 'intern_api',
        'intern-api': 'intern-api',
        'get-user-tab.php': 'get-user-tab',
        'getusertab.php': 'get-user-tab',
        'get-user-tab': 'get-user-tab',
        'getusertab': 'get-user-tab'
    };

    if (targetMap[normalized]) {
        const url = new URL('handler.php', window.location.href);
        url.searchParams.set('target', targetMap[normalized]);
        return url;
    }

    return new URL(normalized, window.location.href);
}

async function apiJson(endpoint, action, payload = null) {
    const tabId = getActiveTabId();
    const url = resolveApiUrl(endpoint);
    url.searchParams.set('action', action);
    if (tabId) url.searchParams.set('tabId', tabId);

    const headers = {
        'X-Requested-With': 'rias-intern'
    };
    if (tabId) headers['X-Tab-Id'] = tabId;

    const opts = { method: 'GET', headers };
    if (payload instanceof FormData) {
        opts.method = 'POST';
        if (tabId && !payload.has('tabId')) payload.append('tabId', tabId);
        opts.body = payload;
    } else if (payload !== null) {
        opts.method = 'POST';
        headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify({ ...payload, tabId });
    }

    const res = await fetch(url.toString(), opts);
    const data = await res.json();
    if (!res.ok || data.status === 'error' || data.error) {
        throw new Error(data.error || data.message || 'Request failed');
    }
    return data;
}

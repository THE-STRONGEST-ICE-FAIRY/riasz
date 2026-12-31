// =========================================================================
// Dashboard, system maintenance, and audit activity
// =========================================================================
// All routed through the admin proxy (public/admin/handler.php); app/ stays non-web-accessible.
const SYSTEM_HANDLERS = {
	dashboard:        'handler.php?target=dashboard',
	overview:         'handler.php?target=database',
	health:           'handler.php?target=database',
	backup:           'handler.php?target=database',
	cleanup_preview:  'handler.php?target=cleanup',
	cleanup_run:      'handler.php?target=cleanup',
	revoke_resets:    'handler.php?target=cleanup',
	clear_ratelimits: 'handler.php?target=cleanup',
	logs:             'handler.php?target=logs',
};
let activityPage = 1;
let activityPages = 1;
function adminEsc(value) {
	return String(value == null ? '' : value).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
}
function adminDate(value) {
	if (!value) return '—';
	const d = new Date(String(value).replace(' ', 'T'));
	return Number.isNaN(d.getTime()) ? adminEsc(value) : d.toLocaleString();
}
function systemRequest(action, params = {}, method = 'GET') {
	const handler = SYSTEM_HANDLERS[action];
	if (!handler) return Promise.reject(new Error('Unknown system action: ' + action));
	const url = new URL(handler, location.href);
	if (method === 'GET') { url.searchParams.set('action', action); Object.entries(params).forEach(([k,v]) => url.searchParams.set(k, v)); return adminFetch(url.toString()).then(r => r.json()).then(data => { if (!data || data.status !== 'success') throw new Error(data?.message || 'Request failed'); return data; }); }
	const fd = toFormData(Object.assign({action}, params));
	return adminFetch(url.toString(), {method:'POST', body:fd}).then(r => r.json()).then(data => { if (!data || data.status !== 'success') throw new Error(data?.message || 'Request failed'); return data; });
}
function loadAdminDashboard() {
	systemRequest('dashboard').then(data => {
		const s=data.stats;
		[['dashUsers',s.users],['dashInterns',s.interns],['dashInternships',s.activeInternships],['dashArchived',s.archived]]
  .forEach(([id,v])=>{const e=document.getElementById(id);if(e)e.textContent=Number(v).toLocaleString();});
const sp=document.getElementById('dashSchoolsPrograms');
if(sp) sp.textContent=`${Number(s.schools).toLocaleString()} / ${Number(s.programs).toLocaleString()}`;
		const roles=document.getElementById('dashRoles'); if(roles) roles.innerHTML=data.roles.length?data.roles.map(r=>`<div class="admin-data-row"><span>${adminEsc(r.role)}</span><strong>${Number(r.total).toLocaleString()}</strong></div>`).join(''):'<div class="admin-data-empty">No user records.</div>';
		const recent=document.getElementById('dashRecentUsers'); if(recent) recent.innerHTML=data.recent_users.length?data.recent_users.map(u=>`<div class="admin-data-row"><span>${adminEsc((u.user_first_name||'')+' '+(u.user_last_name||''))}<small>${adminEsc(u.user_email)} · ${adminEsc(u.user_role)}</small></span><small>${adminDate(u.user_date_created)}</small></div>`).join(''):'<div class="admin-data-empty">No accounts found.</div>';
		const logs=document.getElementById('dashRecentLogs'); if(logs) logs.innerHTML=data.recent_logs.length?data.recent_logs.map(l=>`<div class="admin-data-row"><span>${adminEsc(l.userlog_type)}<small>${adminEsc((l.user_first_name||'Unknown user')+' '+(l.user_last_name||''))} · ${adminEsc(l.userlog_ip_address||'IP unavailable')}</small></span><small>${adminDate(l.userlog_timestamp)}</small></div>`).join(''):'<div class="admin-data-empty">No activity has been recorded.</div>';
	}).catch(e=>{console.error(e); const el=document.getElementById('dashRecentLogs');if(el)el.textContent='Could not load dashboard data.';});
}
function loadSystemOverview(silent) {
	const btn = document.getElementById('refreshOverviewBtn');
	const summary = document.getElementById('dbOverviewSummary');
	const mount   = document.getElementById('dbTableOverview');
	if (btn) { btn.disabled = true; btn.textContent = 'Refreshing…'; }
	if (summary) summary.textContent = 'Loading…';

	return systemRequest('overview').then(data => {
		if (summary) {
			summary.textContent = `${data.table_count} tables · ${Number(data.row_count).toLocaleString()} estimated rows · ${formatBytes(data.size_bytes)}`;
		}
		if (mount) {
			const tables = Array.isArray(data.tables) ? data.tables : [];
			if (!tables.length) {
				mount.innerHTML = '<div class="admin-data-empty">No tables found in this database.</div>';
			} else {
				mount.innerHTML = `
					<div class="system-table-wrap">
						<table class="system-table">
							<thead>
								<tr>
									<th>Table</th>
									<th class="num">Rows (estimated)</th>
									<th class="num">Size</th>
								</tr>
							</thead>
							<tbody>
								${tables.map(t => `
									<tr>
										<td><strong>${adminEsc(t.table_name)}</strong></td>
										<td class="num">${Number(t.row_count).toLocaleString()}</td>
										<td class="num">${formatBytes(t.size_bytes)}</td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>
				`;
			}
		}
		if (!silent) toast('Database overview refreshed.', 'success');
	}).catch(e => {
		if (mount) mount.textContent = e.message;
		toast(e.message, 'error');
	}).finally(() => {
		if (btn) { btn.disabled = false; btn.textContent = 'Refresh overview'; }
	});
}
function formatBytes(bytes){bytes=Number(bytes)||0;if(!bytes)return '0 B';const units=['B','KB','MB','GB'];const i=Math.min(Math.floor(Math.log(bytes)/Math.log(1024)),3);return `${(bytes/Math.pow(1024,i)).toFixed(i?2:0)} ${units[i]}`;}
function loadDataHealth(){const mount=document.getElementById('dataHealthResults');if(mount)mount.textContent='Checking records…';systemRequest('health').then(data=>{if(!mount)return;mount.innerHTML=data.checks.map(c=>`<div class="health-group"><h4>${adminEsc(c.label)} <span class="health-count ${c.count?'':'health-ok'}">${c.count}</span></h4>${c.count?c.rows.map(r=>`<div class="health-issue"><span>${adminEsc(r.label)}</span><span>#${adminEsc(r.id)}</span></div>`).join(''):'<div class="system-muted">No issues found.</div>'}</div>`).join('');}).catch(e=>{if(mount)mount.textContent=e.message;});}
function downloadDatabaseBackup(){const btn=document.getElementById('downloadBackupBtn');if(btn){btn.disabled=true;btn.textContent='Generating…';}
	// SYSTEM_HANDLERS.backup already contains ?target=database, so append with &.
	adminFetch(SYSTEM_HANDLERS.backup+'&action=backup',{method:'POST'}).then(async r=>{if(!r.ok)throw new Error(await r.text()||'Backup failed');const blob=await r.blob();const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download=`riasz-backup-${new Date().toISOString().replace(/[:.]/g,'-')}.sql`;document.body.appendChild(a);a.click();a.remove();URL.revokeObjectURL(url);const s=document.getElementById('backupStatus');if(s)s.textContent='Backup generated and downloaded just now.';}).catch(e=>alert(e.message)).finally(()=>{if(btn){btn.disabled=false;btn.textContent='Download SQL backup';}});}
function previewSystemCleanup(){const mount=document.getElementById('cleanupPreview');if(mount)mount.textContent='Calculating…';systemRequest('cleanup_preview',{},'POST').then(data=>{if(!mount)return;const rows=Object.entries(data.counts);mount.innerHTML=`<p><strong>${data.total.toLocaleString()}</strong> expired/stale records eligible for removal:</p><ul>${rows.map(([k,v])=>`<li>${adminEsc(k)}: ${Number(v).toLocaleString()}</li>`).join('')}</ul><button type="button" class="btn btn-danger btn-sm" ${data.total?'':'disabled'} onclick="runSystemCleanup()">Confirm cleanup</button>`;}).catch(e=>{if(mount)mount.textContent=e.message;});}
function runSystemCleanup(){if(!confirm('Permanently delete the expired password resets, expired one-time passwords, and rate-limit records older than 30 days?'))return;systemRequest('cleanup_run',{},'POST').then(d=>{alert(`${d.total} records removed.`);previewSystemCleanup();loadSystemOverview();}).catch(e=>alert(e.message));}
function revokeResetLinks(){if(!confirm('Revoke every unused password-reset link? Users will need a new reset link.'))return;systemRequest('revoke_resets',{},'POST').then(d=>alert(`${d.deleted} reset link(s) revoked.`)).catch(e=>alert(e.message));}
function clearRateLimits(){if(!confirm('Clear every stored rate-limit entry? This resets current rate-limit history.'))return;systemRequest('clear_ratelimits',{},'POST').then(d=>alert(`${d.deleted} rate-limit record(s) cleared.`)).catch(e=>alert(e.message));}
function loadActivityLogs(page=activityPage){activityPage=page;const mount=document.getElementById('activityLogTable');if(mount)mount.textContent='Loading activity…';const params={page,q:document.getElementById('activitySearch')?.value||'',type:document.getElementById('activityType')?.value||''};systemRequest('logs',params).then(data=>{activityPages=data.pages;if(mount){mount.innerHTML=data.rows.length?`<div class="system-table-wrap"><table class="system-table"><thead><tr><th>Date / time</th><th>User</th><th>Event</th><th>IP address</th><th>Details</th></tr></thead><tbody>${data.rows.map(l=>`<tr><td>${adminDate(l.userlog_timestamp)}</td><td>${adminEsc(l.user_first_name||'Unknown')} ${adminEsc(l.user_last_name||'')}<small>${adminEsc(l.user_email||'')}</small></td><td>${adminEsc(l.userlog_type)}</td><td>${adminEsc(l.userlog_ip_address||'—')}</td><td class="log-detail">${adminEsc(l.userlog_device_info||'—')}</td></tr>`).join('')}</tbody></table></div>`:'<div class="admin-data-empty">No matching activity records.</div>';}
		const count=document.getElementById('activityLogCount');if(count)count.textContent=`${data.total.toLocaleString()} record(s) · Page ${data.page} of ${data.pages}`;const prev=document.getElementById('activityPrev'),next=document.getElementById('activityNext');if(prev)prev.disabled=data.page<=1;if(next)next.disabled=data.page>=data.pages;
	}).catch(e=>{if(mount)mount.textContent=e.message;});}
function changeActivityPage(delta){loadActivityLogs(Math.min(activityPages,Math.max(1,activityPage+delta)));}
function resetActivityFilters(){const q=document.getElementById('activitySearch'),t=document.getElementById('activityType');if(q)q.value='';if(t)t.value='';loadActivityLogs(1);}
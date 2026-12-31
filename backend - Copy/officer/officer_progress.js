// =========================================================================
// officer_progress.js
// Progress section: filters, stats cards, by-school deployment,
// grading status, and dashboard loading.
// =========================================================================

// =========================================================================
// Progress
// =========================================================================

let progressInitialised = false;

function initProgressPage() {
	if (progressInitialised) return;
	progressInitialised = true;

	loadLookups().then(() => {
		const schoolSel = document.getElementById('progressSchool');
		const progSel = document.getElementById('progressProgram');
		lookups.schools.forEach(s => {
			const o = el('option', null, s.school_name); o.value = String(s.school_id);
			schoolSel.appendChild(o);
		});
		schoolSel.addEventListener('change', () => {
			if (!schoolSel.value) {
				setSelectOptions(progSel, [], '', 'All programs');
				progSel.disabled = true;
			} else {
				setSelectOptions(progSel, programsOfSchool(schoolSel.value).map(p => ({ value: p.program_id, label: p.program_name })), '', 'All programs');
				progSel.disabled = false;
			}
		});
	}).catch(err => console.error(err));

	apiGet(API_PROGRESS + '?action=dashboard').then(r => {
		if (!r || r.success === false) return;
		const years = r.data.years || [];
		const sel = document.getElementById('progressYear');
		years.forEach(y => {
			const o = el('option', null, String(y)); o.value = String(y);
			sel.appendChild(o);
		});
	}).catch(() => {});

	loadProgress();
}

function loadProgress() {
	const year = document.getElementById('progressYear').value || '';
	const school = document.getElementById('progressSchool').value || '';
	const prog = document.getElementById('progressProgram').value || '';
	const params = new URLSearchParams({ action: 'dashboard' });
	if (year) params.set('year', year);
	if (school) params.set('school_id', school);
	if (prog) params.set('program_id', prog);

	apiGet(API_PROGRESS + '?' + params.toString()).then(r => {
		if (!r || r.success === false) throw new Error(r && r.message);
		const d = r.data;

		const stats = document.getElementById('progressStats');
		stats.replaceChildren();
		const card = (label, val, sub, trendClass) => {
			const c = el('div', 'stat-card');
			c.append(
				el('p', 'stat-label', label),
				el('h3', 'stat-value', String(val)),
				el('p', 'stat-trend ' + (trendClass || ''), sub)
			);
			return c;
		};
		stats.append(
			card('Total interns', d.total_interns, d.undeployed + ' undeployed', 'trend-blue'),
			card('Deployed', d.deployed, d.total_interns ? Math.round((d.deployed / d.total_interns) * 100) + '% of total' : '—', 'trend-up'),
			card('Undeployed', d.undeployed, 'Awaiting deployment', ''),
			card('Grading complete', d.grading.total_graded, d.grading.total ? Math.round((d.grading.total_graded / d.grading.total) * 100) + '% of internships' : '—', '')
		);

		const bySchool = document.getElementById('progressBySchool');
		bySchool.replaceChildren();
		if (!d.by_school.length) {
			bySchool.appendChild(el('p', 'empty-state', 'No data to display.'));
		} else {
			d.by_school.forEach(s => {
				const pct = s.total ? Math.round((s.deployed / s.total) * 100) : 0;
				bySchool.appendChild(buildBar(s.school_name, pct, s.deployed + ' of ' + s.total + ' interns deployed'));
			});
		}

		const grade = document.getElementById('progressGrading');
		grade.replaceChildren();
		if (!d.grading.total) {
			grade.appendChild(el('p', 'empty-state', 'No internships in scope yet.'));
		} else {
			grade.appendChild(buildBar('Industry partner grading', Math.round((d.grading.supervisor_graded / d.grading.total) * 100),
				d.grading.supervisor_graded + ' of ' + d.grading.total + ' complete'));
			grade.appendChild(buildBar('IO grading', Math.round((d.grading.io_graded / d.grading.total) * 100),
				d.grading.io_graded + ' of ' + d.grading.total + ' complete'));
			grade.appendChild(buildBar('Total grade finalized', Math.round((d.grading.total_graded / d.grading.total) * 100),
				d.grading.total_graded + ' of ' + d.grading.total + ' complete'));
		}
	}).catch(err => {
		const stats = document.getElementById('progressStats');
		stats.replaceChildren();
		stats.appendChild(el('p', 'empty-state', 'Could not load progress data: ' + err.message));
	});
}
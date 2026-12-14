(() => {
    const getEl = (id) => document.getElementById(id);
    let yearsInitialized = false;
    let programsInitialized = false;

    const menuToggle = getEl('menuToggle');
    const sidebar = getEl('sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => sidebar.classList.toggle('expanded'));
    }

    const yearEl = getEl('current-year');
    if (yearEl) {
        yearEl.textContent = String(new Date().getFullYear());
    }

    function populateProgramOptions(programs) {
        const select = getEl('programFilter');
        if (!select || programsInitialized) return;
        programs.forEach((prog) => {
            const opt = document.createElement('option');
            opt.value = String(prog.program_id);
            opt.textContent = prog.program_name;
            select.appendChild(opt);
        });
        programsInitialized = true;
    }

    function populateYearOptions(availableYears, selectedYear) {
        const select = getEl('reportingYearSelect');
        if (!select || yearsInitialized) return;

        select.replaceChildren();
        if (availableYears.length > 0) {
            availableYears.forEach((yr, index) => {
                const opt = document.createElement('option');
                opt.value = String(yr);
                opt.textContent = index === 0 ? `AY ${yr} (latest)` : `AY ${yr}`;
                if (String(yr) === String(selectedYear)) {
                    opt.selected = true;
                }
                select.appendChild(opt);
            });
        }

        const allOpt = document.createElement('option');
        allOpt.value = 'all';
        allOpt.textContent = 'All years';
        if (selectedYear === 'all' || availableYears.length === 0) {
            allOpt.selected = true;
        }
        select.appendChild(allOpt);
        yearsInitialized = true;
    }

    function toneClass(tone) {
        switch (tone) {
            case 'success':
                return 'ml-status-success';
            case 'info':
                return 'ml-status-info';
            case 'danger':
                return 'ml-status-danger';
            default:
                return 'ml-status-muted';
        }
    }

    function openInternModal(intern) {
        const backdrop = getEl('internModal');
        const title = getEl('internModalTitle');
        const body = getEl('internModalBody');
        if (!backdrop || !title || !body) return;

        title.textContent = intern.name || 'Student Details';
        body.replaceChildren();

        const fields = [
            ['Student ID', intern.student_number || 'Not recorded'],
            ['Email', intern.email || 'Not recorded'],
            ['Program', intern.program_name || '—'],
            ['Placement Status', intern.placement_status || '—'],
            ['Assessment Status', intern.assessment_status || '—'],
            ['Reporting Year', intern.reporting_year_label || 'Not recorded'],
            ['Start Date', intern.date_started || 'Not recorded'],
            ['End Date', intern.date_ended || 'Not recorded'],
            ['Overall Grade', intern.total_grade !== null ? intern.total_grade.toFixed(2) : 'Not recorded'],
        ];

        fields.forEach(([label, val]) => {
            const dt = document.createElement('dt');
            dt.textContent = label;
            const dd = document.createElement('dd');
            dd.textContent = String(val);
            body.append(dt, dd);
        });

        backdrop.hidden = false;
    }

    function closeInternModal() {
        const backdrop = getEl('internModal');
        if (backdrop) backdrop.hidden = true;
    }

    getEl('closeInternModal')?.addEventListener('click', closeInternModal);
    getEl('internModal')?.addEventListener('click', (e) => {
        if (e.target === getEl('internModal')) closeInternModal();
    });

    function renderRows(interns) {
        const tbody = getEl('masterListTbody');
        if (!tbody) return;
        tbody.replaceChildren();

        if (!interns.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.textContent = 'No student interns match the current filters.';
            td.style.color = '#6b7280';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        interns.forEach((intern) => {
            const tr = document.createElement('tr');

            const nameTd = document.createElement('td');
            nameTd.textContent = intern.name;

            const progTd = document.createElement('td');
            progTd.textContent = intern.program_name;

            const placementTd = document.createElement('td');
            placementTd.textContent = intern.placement_status;
            placementTd.className = toneClass(intern.placement_tone);

            const assessmentTd = document.createElement('td');
            assessmentTd.textContent = intern.assessment_status;
            assessmentTd.className = toneClass(intern.assessment_tone);

            const yearTd = document.createElement('td');
            yearTd.textContent = intern.reporting_year_label;

            const infoTd = document.createElement('td');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ml-info-btn';
            btn.textContent = 'View Info';
            btn.addEventListener('click', () => openInternModal(intern));
            infoTd.appendChild(btn);

            tr.append(nameTd, progTd, placementTd, assessmentTd, yearTd, infoTd);
            tbody.appendChild(tr);
        });
    }

    async function loadMasterList() {
        const errorEl = getEl('masterListError');
        const url = new URL('master_list_api.php', window.location.href);

        const searchVal = (getEl('searchInput')?.value || '').trim();
        const programVal = getEl('programFilter')?.value || 'all';
        const placementVal = getEl('placementStatusFilter')?.value || 'all';
        const assessmentVal = getEl('assessmentStatusFilter')?.value || 'all';
        const yearVal = getEl('reportingYearSelect')?.value || 'latest';

        if (searchVal) url.searchParams.set('search', searchVal);
        if (programVal !== 'all') url.searchParams.set('program_id', programVal);
        if (placementVal !== 'all') url.searchParams.set('placement_status', placementVal);
        if (assessmentVal !== 'all') url.searchParams.set('assessment_status', assessmentVal);
        url.searchParams.set('year', yearVal);

        try {
            const res = await fetch(url.toString(), { cache: 'no-store' });
            const payload = await res.json();
            if (!res.ok || payload.status !== 'success') {
                throw new Error(payload.message || 'Master list could not be loaded.');
            }

            const data = payload.data;
            populateProgramOptions(data.programs || []);
            populateYearOptions(data.available_years || [], data.selected_year);

            const schoolNames = [...new Set((data.programs || []).map((p) => p.school_name).filter(Boolean))];
            const subtitle = getEl('edSchoolSubtitle');
            if (subtitle && schoolNames.length) {
                subtitle.textContent = `${schoolNames.join(', ')} — All programs in your assigned school`;
            }

            renderRows(data.interns || []);

            const countEl = getEl('masterListCount');
            if (countEl) {
                countEl.textContent = `Showing ${data.filtered_count} of ${data.total_count} interns`;
            }
            if (errorEl) errorEl.hidden = true;
        } catch (err) {
            if (errorEl) {
                errorEl.textContent = err.message || 'Could not load master list.';
                errorEl.hidden = false;
            }
        }
    }

    let searchTimer = null;
    getEl('searchInput')?.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(loadMasterList, 180);
    });
    getEl('programFilter')?.addEventListener('change', loadMasterList);
    getEl('placementStatusFilter')?.addEventListener('change', loadMasterList);
    getEl('assessmentStatusFilter')?.addEventListener('change', loadMasterList);
    getEl('reportingYearSelect')?.addEventListener('change', loadMasterList);
    getEl('clearFiltersBtn')?.addEventListener('click', () => {
        if (getEl('searchInput')) getEl('searchInput').value = '';
        if (getEl('programFilter')) getEl('programFilter').value = 'all';
        if (getEl('placementStatusFilter')) getEl('placementStatusFilter').value = 'all';
        if (getEl('assessmentStatusFilter')) getEl('assessmentStatusFilter').value = 'all';
        loadMasterList();
    });

    loadMasterList();
})();

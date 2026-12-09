(() => {
    const getElement = (id) => document.getElementById(id);
    const setText = (id, value) => {
        const element = getElement(id);
        if (element) element.textContent = value == null ? '' : String(value);
    };

    function updateClock() {
        const now = new Date();
        setText('real-time-date', now.toLocaleDateString(undefined, {
            month: 'long',
            day: 'numeric',
            year: 'numeric'
        }));
        setText('real-time-clock', now.toLocaleTimeString(undefined, {
            hour: 'numeric',
            minute: '2-digit',
            second: '2-digit'
        }));
        setText('current-year', now.getFullYear());
    }

    function initialsFor(firstName, lastName) {
        return `${firstName.trim().charAt(0)}${lastName.trim().charAt(0)}`.toUpperCase() || 'ED';
    }

    function appendEmptyRow(tbody, columns, message) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = columns;
        cell.className = 'exd-empty-cell';
        cell.textContent = message;
        row.appendChild(cell);
        tbody.appendChild(row);
    }

    function renderProfile(profile) {
        const firstName = String(profile.first_name || '').trim();
        const lastName = String(profile.last_name || '').trim();
        const fullName = [firstName, lastName].filter(Boolean).join(' ') || 'Executive Director';
        const initials = initialsFor(firstName, lastName);
        const avatars = [getElement('profileAvatar'), getElement('profilePageAvatar')].filter(Boolean);
        const headerAvatar = getElement('headerProfile');

        setText('dashboardGreeting', `Welcome, ${firstName || 'Executive Director'}`);
        setText('profileName', fullName);
        setText('profileEmail', profile.email || 'Not provided');
        setText('profileSchools', profile.schools.length ? profile.schools.join(', ') : 'No school assigned');
        setText('profilePageName', fullName);
        setText('profilePageEmail', profile.email || 'Not provided');
        setText('profilePageSchools', profile.schools.length ? profile.schools.join(', ') : 'No school assigned');
        setText('headerInitials', initials);
        if (headerAvatar) headerAvatar.setAttribute('aria-label', `Account options for ${fullName}`);

        avatars.forEach((avatar) => {
            avatar.textContent = initials;
            if (profile.photo) {
                const image = document.createElement('img');
                image.src = profile.photo;
                image.alt = '';
                image.addEventListener('error', () => {
                    image.remove();
                    avatar.textContent = initials;
                }, { once: true });
                avatar.replaceChildren(image);
            }
        });
    }

    function renderSummary(summary) {
        const counts = summary.status_counts;
        setText('statPrograms', summary.program_count);
        setText('statInterns', summary.interns);
        setText('statDeployed', counts.deployed);
        setText(
            'statAssessmentProgress',
            summary.assessment_completion === null ? '—' : `${summary.assessment_completion}%`
        );
        setText('statusDeployed', counts.deployed);
        setText('statusWaiting', counts.waiting);
        setText('statusNeedsPlacement', counts.needs_placement);
        setText('statusOther', counts.completed + counts.unlisted);
        setText(
            'assessmentProgress',
            summary.assessment_completion === null ? '—' : `${summary.assessment_completion}%`
        );
        setText(
            'assessmentCounts',
            summary.total_internships > 0
                ? `${summary.assessed_internships} of ${summary.total_internships} internships assessed`
                : 'No internship records for this reporting year'
        );
        setText(
            'averageGrade',
            summary.average_grade === null ? '—' : Number(summary.average_grade).toFixed(2)
        );

        const progress = getElement('assessmentProgressBar');
        const progressTrack = progress && progress.parentElement;
        if (progress) progress.style.width = `${summary.assessment_completion || 0}%`;
        if (progressTrack) {
            progressTrack.setAttribute('aria-valuenow', String(summary.assessment_completion || 0));
            progressTrack.setAttribute(
                'aria-valuetext',
                summary.assessment_completion === null
                    ? 'No assessments yet'
                    : `${summary.assessment_completion}% complete`
            );
        }
    }

    function renderYearFilter(years, selectedYear) {
        ['academicYearFilter', 'masterListYearFilter', 'reportsYearFilter'].forEach((id) => {
            const select = getElement(id);
            if (!select) return;
            select.replaceChildren();

            if (!years.length) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'No reporting years';
                select.appendChild(option);
                select.disabled = true;
                return;
            }

            select.disabled = false;
            years.forEach((year) => {
                const option = document.createElement('option');
                option.value = String(year);
                option.textContent = `AY ${year}${year === years[0] ? ' (latest)' : ''}`;
                select.appendChild(option);
            });
            select.value = selectedYear === null ? '' : String(selectedYear);
        });
    }

    function renderPrograms(programs) {
        const tbody = getElement('programTableBody');
        const filters = ['programFilter', 'masterProgramFilter']
            .map(getElement)
            .filter(Boolean);
        filters.forEach((filter) => {
            filter.replaceChildren();
            const allPrograms = document.createElement('option');
            allPrograms.value = '';
            allPrograms.textContent = 'All programs';
            filter.appendChild(allPrograms);
        });
        if (tbody) tbody.replaceChildren();

        programs.forEach((program) => {
            filters.forEach((filter) => {
                const filterOption = document.createElement('option');
                filterOption.value = String(program.program_id);
                filterOption.textContent = program.program_name;
                filter.appendChild(filterOption);
            });

            if (!tbody) return;
            const row = document.createElement('tr');
            const nameCell = row.insertCell();
            const programButton = document.createElement('button');
            programButton.type = 'button';
            programButton.className = 'exd-program-link';
            programButton.dataset.programId = String(program.program_id);
            programButton.textContent = program.program_name;
            nameCell.appendChild(programButton);

            const directorCell = row.insertCell();
            directorCell.textContent = program.program_directors.length
                ? program.program_directors.join(', ')
                : 'Unassigned';

            row.insertCell().textContent = String(program.interns);
            row.insertCell().textContent = `${program.deployed} / ${program.interns}`;
            row.insertCell().textContent = program.assessment_completion === null
                ? 'No assessments'
                : `${program.assessed_internships} / ${program.total_internships} (${program.assessment_completion}%)`;
            row.insertCell().textContent = program.average_grade === null
                ? '—'
                : Number(program.average_grade).toFixed(2);
            tbody.appendChild(row);
        });

        if (tbody && programs.length === 0) {
            appendEmptyRow(tbody, 6, 'No programs are assigned to your school scope.');
        }
        setText('programRangeSummary', `${programs.length} program${programs.length === 1 ? '' : 's'} in your assigned school scope`);
    }

    function renderInternTable(interns, tbodyId, searchId, filterId, summaryId, showActions = false) {
        const tbody = getElement(tbodyId);
        const search = getElement(searchId);
        const programFilter = getElement(filterId);
        if (!tbody || !search || !programFilter) return;
        tbody.replaceChildren();

        if (!interns.length) {
            appendEmptyRow(tbody, showActions ? 6 : 5, 'No interns are available for this reporting year.');
            setText(summaryId, '0 intern records');
            return;
        }

        interns.forEach((intern) => {
            const row = document.createElement('tr');
            row.dataset.internSearch = [
                intern.name,
                intern.student_id,
                intern.program_name,
                intern.placement_status,
                intern.assessment_status
            ].join(' ').toLowerCase();
            row.dataset.programId = String(intern.program_id);
            row.dataset.internName = intern.name || intern.student_id || 'Student intern';
            row.dataset.studentId = intern.student_id || '';
            row.dataset.programName = intern.program_name || '';
            row.dataset.placementStatus = intern.placement_status || '';
            row.dataset.assessmentStatus = intern.assessment_status || '';
            row.dataset.internshipYear = intern.internship_year ? `AY ${intern.internship_year}` : 'Not recorded';

            const nameCell = row.insertCell();
            nameCell.textContent = row.dataset.internName;
            if (intern.student_id && !showActions) {
                const identifier = document.createElement('small');
                identifier.className = 'exd-student-id';
                identifier.textContent = intern.student_id;
                nameCell.appendChild(identifier);
            }

            row.insertCell().textContent = intern.program_name;
            const placementCell = row.insertCell();
            const placement = document.createElement('span');
            const statusClass = showActions ? 'exd-master-status' : 'exd-status-text';
            placement.className = statusClass;
            if (intern.placement_status === 'Deployed') {
                placement.classList.add(`${statusClass}--positive`);
            } else if (intern.placement_status === 'Waiting' || intern.placement_status === 'Needs placement') {
                placement.classList.add(intern.placement_status === 'Needs placement'
                    ? `${statusClass}--negative`
                    : `${statusClass}--attention`);
            } else {
                placement.classList.add(`${statusClass}--neutral`);
            }
            placement.textContent = intern.placement_status;
            placementCell.appendChild(placement);

            const assessmentCell = row.insertCell();
            const assessment = document.createElement('span');
            assessment.className = statusClass;
            if (intern.assessment_status === 'Scored') {
                assessment.classList.add(`${statusClass}--positive`);
            } else if (intern.assessment_status === 'Pending') {
                assessment.classList.add(`${statusClass}--attention`);
            } else {
                assessment.classList.add(`${statusClass}--neutral`);
            }
            assessment.textContent = intern.assessment_status;
            assessmentCell.appendChild(assessment);

            row.insertCell().textContent = row.dataset.internshipYear;
            if (showActions) {
                const actionCell = row.insertCell();
                const viewButton = document.createElement('button');
                viewButton.type = 'button';
                viewButton.className = 'view-info-btn';
                viewButton.textContent = 'View Info';
                viewButton.setAttribute('aria-label', `View information for ${row.dataset.internName}`);
                actionCell.appendChild(viewButton);
            }
            tbody.appendChild(row);
        });

        const applyFilters = () => {
            const term = search.value.trim().toLowerCase();
            const programId = programFilter.value;
            let visible = 0;
            tbody.querySelectorAll('tr[data-intern-search]').forEach((row) => {
                const matchesSearch = row.dataset.internSearch.includes(term);
                const matchesProgram = !programId || row.dataset.programId === programId;
                row.hidden = !(matchesSearch && matchesProgram);
                if (!row.hidden) visible++;
            });
            setText(summaryId, `Showing ${visible} of ${interns.length} intern${interns.length === 1 ? '' : 's'}`);
        };

        search.oninput = applyFilters;
        programFilter.onchange = applyFilters;
        applyFilters();
    }

    function renderInterns(interns) {
        renderInternTable(interns, 'internTableBody', 'internSearch', 'programFilter', 'internRangeSummary');
        renderInternTable(
            interns,
            'masterInternTableBody',
            'masterInternSearch',
            'masterProgramFilter',
            'masterInternRangeSummary',
            true
        );
    }

    function renderReports(summary, programs, selectedYear) {
        setText('reportProgramCount', summary.program_count);
        setText('reportInternCount', summary.interns);
        setText('reportDeployedCount', summary.status_counts.deployed);
        setText(
            'reportAssessmentCoverage',
            summary.assessment_completion === null ? '—' : `${summary.assessment_completion}%`
        );
        setText('reportRangeSummary', selectedYear === null
            ? 'No archived reporting year is available for this scope.'
            : `School-wide summary for AY ${selectedYear}`);

        const tbody = getElement('reportProgramTableBody');
        if (!tbody) return;
        tbody.replaceChildren();
        programs.forEach((program) => {
            const row = document.createElement('tr');
            row.insertCell().textContent = program.program_name;
            row.insertCell().textContent = String(program.interns);
            row.insertCell().textContent = `${program.deployed} / ${program.interns}`;
            row.insertCell().textContent = program.assessment_completion === null
                ? 'No assessments'
                : `${program.assessed_internships} / ${program.total_internships} (${program.assessment_completion}%)`;
            row.insertCell().textContent = program.average_grade === null
                ? '—'
                : Number(program.average_grade).toFixed(2);
            tbody.appendChild(row);
        });
        if (!programs.length) appendEmptyRow(tbody, 5, 'No program data is available for this reporting year.');
    }

    function renderRubrics(programs) {
        const select = getElement('rubricProgramFilter');
        const studentList = getElement('studentOutcomeList');
        const courseList = getElement('courseOutcomeList');
        if (!select || !studentList || !courseList) return;

        select.replaceChildren();
        if (!programs.length) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'No programs available';
            select.appendChild(option);
            select.disabled = true;
        } else {
            select.disabled = false;
        }
        programs.forEach((program) => {
            const option = document.createElement('option');
            option.value = String(program.program_id);
            option.textContent = program.program_name;
            select.appendChild(option);
        });

        const renderSelectedProgram = () => {
            const program = programs.find((item) => String(item.program_id) === select.value);
            studentList.replaceChildren();
            courseList.replaceChildren();
            if (!program) {
                setText('rubricProgramTitle', 'Program outcomes');
                setText('rubricVersionSummary', 'No programs are assigned to your school scope.');
                const item = document.createElement('li');
                item.textContent = 'No outcomes are available.';
                studentList.appendChild(item);
                courseList.textContent = 'No course outcomes are available.';
                return;
            }

            setText('rubricProgramTitle', program.program_name);
            setText(
                'rubricVersionSummary',
                `Current Student Outcome version ${program.student_outcome_version ?? 'not available'} · Current Course Outcome version ${program.course_outcome_version ?? 'not available'} · Read only`
            );
            if (program.student_outcomes.length) {
                program.student_outcomes.forEach((outcome) => {
                    const item = document.createElement('li');
                    item.textContent = outcome.text || 'Outcome text not provided.';
                    studentList.appendChild(item);
                });
            } else {
                const item = document.createElement('li');
                item.textContent = 'No current Student Outcomes are available.';
                studentList.appendChild(item);
            }

            if (!program.course_outcomes.length) {
                courseList.textContent = 'No current Course Outcomes are available.';
                return;
            }
            program.course_outcomes.forEach((outcome, index) => {
                const card = document.createElement('article');
                card.className = 'exd-course-outcome';
                const title = document.createElement('h3');
                title.textContent = `CO ${index + 1}`;
                const text = document.createElement('p');
                text.textContent = outcome.text || 'Outcome text not provided.';
                card.append(title, text);

                const mappedHeading = document.createElement('h4');
                mappedHeading.textContent = 'Mapped Student Outcomes';
                card.appendChild(mappedHeading);
                if (outcome.student_outcomes.length) {
                    const mappedList = document.createElement('ul');
                    outcome.student_outcomes.forEach((mappedOutcome) => {
                        const item = document.createElement('li');
                        item.textContent = mappedOutcome;
                        mappedList.appendChild(item);
                    });
                    card.appendChild(mappedList);
                } else {
                    const empty = document.createElement('p');
                    empty.className = 'exd-muted';
                    empty.textContent = 'No current Student Outcome mapping.';
                    card.appendChild(empty);
                }

                const criteriaHeading = document.createElement('h4');
                criteriaHeading.textContent = 'Assessment Criteria';
                card.appendChild(criteriaHeading);
                if (outcome.assessment_criteria.length) {
                    const criteriaList = document.createElement('ul');
                    outcome.assessment_criteria.forEach((criterion) => {
                        const item = document.createElement('li');
                        item.textContent = criterion;
                        criteriaList.appendChild(item);
                    });
                    card.appendChild(criteriaList);
                } else {
                    const empty = document.createElement('p');
                    empty.className = 'exd-muted';
                    empty.textContent = 'No active assessment criteria are mapped.';
                    card.appendChild(empty);
                }
                courseList.appendChild(card);
            });
        };

        select.onchange = renderSelectedProgram;
        renderSelectedProgram();
    }

    function updateViewLinks(year) {
        document.querySelectorAll('[data-view-link]').forEach((link) => {
            const url = new URL(window.location.href);
            url.search = '';
            url.searchParams.set('view', link.dataset.viewLink);
            if (year) url.searchParams.set('year', year);
            link.href = `${url.pathname}${url.search}`;
        });
    }

    function showViewError(message) {
        const view = document.body.dataset.view || 'overview';
        const errorId = {
            overview: 'dashboardError',
            masterlist: 'masterListError',
            rubrics: 'rubricsError',
            reports: 'reportsError',
            profile: 'profileError'
        }[view] || 'dashboardError';
        const errorElement = getElement(errorId);
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.hidden = false;
        }
    }

    async function loadRubrics() {
        const errorMessage = getElement('rubricsError');
        try {
            const response = await fetch('rubrics_api.php', { cache: 'no-store' });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Rubric data could not be loaded.');
            }
            renderRubrics(result.data.programs);
            if (errorMessage) errorMessage.hidden = true;
        } catch (error) {
            console.error('Could not load Executive Director rubrics:', error);
            if (errorMessage) {
                errorMessage.textContent = error.message || 'Rubric data could not be loaded.';
                errorMessage.hidden = false;
            }
        }
    }

    function renderNotifications(items, unreadCount) {
        const dropdown = getElement('notifDropdown');
        const emptyMessage = getElement('noNotifMsg');
        const badge = getElement('notifBadge');
        const detailPanel = getElement('notifDetailPanel');
        const detailBody = getElement('detailBody');
        if (!dropdown || !emptyMessage || !badge || !detailPanel || !detailBody) return;

        dropdown.querySelectorAll('.notif-item').forEach((item) => item.remove());
        emptyMessage.hidden = items.length > 0;
        badge.hidden = unreadCount <= 0;
        badge.textContent = String(unreadCount);

        items.forEach((item) => {
            const notification = document.createElement('button');
            notification.type = 'button';
            notification.className = 'notif-item';
            notification.textContent = item.message || 'Notification';
            notification.addEventListener('click', () => {
                detailBody.replaceChildren();
                const type = document.createElement('strong');
                type.textContent = item.type || 'Notification';
                const message = document.createElement('p');
                message.textContent = item.message || '';
                const created = document.createElement('time');
                created.textContent = item.created_at || '';
                detailBody.append(type, message, created);
                detailPanel.hidden = false;
            });
            dropdown.insertBefore(notification, emptyMessage);
        });
    }

    async function loadDashboard(year = null) {
        try {
            const url = new URL('dashboard_api.php', window.location.href);
            if (year) url.searchParams.set('year', year);
            const response = await fetch(url.toString(), { cache: 'no-store' });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Dashboard data could not be loaded.');
            }

            renderProfile(result.data.profile);
            renderSummary(result.data.summary);
            renderYearFilter(result.data.available_years, result.data.selected_year);
            renderPrograms(result.data.programs);
            renderInterns(result.data.interns);
            renderReports(result.data.summary, result.data.programs, result.data.selected_year);
            renderNotifications(result.data.notifications, result.data.unread_count);
            updateViewLinks(result.data.selected_year);
            document.querySelectorAll('.dashboard-error').forEach((element) => {
                element.hidden = true;
            });
        } catch (error) {
            console.error('Could not load Executive Director dashboard:', error);
            showViewError(error.message || 'Dashboard data could not be loaded.');
        }
    }

    const menuToggle = getElement('menuToggle');
    const sidebar = getElement('sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => {
            const expanded = sidebar.classList.toggle('expanded');
            menuToggle.classList.toggle('active', expanded);
            menuToggle.setAttribute('aria-expanded', String(expanded));
        });
    }

    const bellIcon = getElement('bellIcon');
    const notifDropdown = getElement('notifDropdown');
    const notifDetailPanel = getElement('notifDetailPanel');
    if (bellIcon && notifDropdown) {
        bellIcon.addEventListener('click', (event) => {
            event.stopPropagation();
            notifDropdown.classList.toggle('active');
            if (!notifDropdown.classList.contains('active') && notifDetailPanel) {
                notifDetailPanel.hidden = true;
            }
        });
        notifDropdown.addEventListener('click', (event) => event.stopPropagation());
        if (notifDetailPanel) notifDetailPanel.addEventListener('click', (event) => event.stopPropagation());
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.top-nav-right')) {
                notifDropdown.classList.remove('active');
                if (notifDetailPanel) notifDetailPanel.hidden = true;
            }
        });
    }

    ['academicYearFilter', 'masterListYearFilter', 'reportsYearFilter'].forEach((id) => {
        const yearFilter = getElement(id);
        if (yearFilter) yearFilter.addEventListener('change', () => loadDashboard(yearFilter.value || null));
    });

    const programFilter = getElement('programFilter');
    const programTableBody = getElement('programTableBody');
    if (programTableBody && programFilter) {
        programTableBody.addEventListener('click', (event) => {
            const button = event.target.closest('.exd-program-link');
            if (!button) return;
            programFilter.value = button.dataset.programId || '';
            programFilter.dispatchEvent(new Event('change'));
            getElement('internMonitoringPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    const masterInternBody = getElement('masterInternTableBody');
    const sortButton = getElement('masterInternSort');
    if (masterInternBody && sortButton) {
        let sortAscending = true;
        sortButton.addEventListener('click', () => {
            const rows = Array.from(masterInternBody.querySelectorAll('tr[data-intern-search]'));
            rows.sort((left, right) => {
                const comparison = left.dataset.internName.localeCompare(right.dataset.internName);
                return sortAscending ? comparison : -comparison;
            });
            rows.forEach((row) => masterInternBody.appendChild(row));
            const label = getElement('masterInternSortLabel');
            if (label) label.textContent = `Filter (${sortAscending ? 'A-Z' : 'Z-A'})`;
            sortAscending = !sortAscending;
        });
    }

    const infoModal = getElement('masterInfoModal');
    const closeInfoModal = getElement('masterInfoClose');
    let lastInfoButton = null;
    function closeInternInfo() {
        if (!infoModal) return;
        infoModal.classList.remove('active');
        infoModal.setAttribute('aria-hidden', 'true');
        if (lastInfoButton && lastInfoButton.isConnected) lastInfoButton.focus();
    }
    if (masterInternBody && infoModal) {
        masterInternBody.addEventListener('click', (event) => {
            const button = event.target.closest('.view-info-btn');
            const row = button && button.closest('tr[data-intern-search]');
            if (!row) return;

            lastInfoButton = button;
            setText('masterInfoName', row.dataset.internName);
            setText('masterInfoStudentId', row.dataset.studentId || 'Not provided');
            setText('masterInfoProgram', row.dataset.programName || 'Not provided');
            setText('masterInfoPlacement', row.dataset.placementStatus || 'Not recorded');
            setText('masterInfoAssessment', row.dataset.assessmentStatus || 'Not recorded');
            setText('masterInfoYear', row.dataset.internshipYear || 'Not recorded');
            infoModal.classList.add('active');
            infoModal.setAttribute('aria-hidden', 'false');
            closeInfoModal.focus();
        });
    }
    if (closeInfoModal) closeInfoModal.addEventListener('click', closeInternInfo);
    if (infoModal) {
        infoModal.addEventListener('click', (event) => {
            if (event.target === infoModal) closeInternInfo();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && infoModal.classList.contains('active')) closeInternInfo();
        });
    }

    const viewLabels = {
        overview: 'Overview',
        masterlist: 'Master List',
        rubrics: 'Rubrics & Outcomes',
        reports: 'Reports',
        profile: 'Profile'
    };
    const currentView = document.body.dataset.view || 'overview';
    const lastVisitedLink = getElement('last-visited-link');
    const previousView = localStorage.getItem('exdLastVisitedView');
    if (lastVisitedLink && viewLabels[previousView] && previousView !== currentView) {
        const linkUrl = new URL(window.location.href);
        const year = linkUrl.searchParams.get('year');
        linkUrl.search = '';
        linkUrl.searchParams.set('view', previousView);
        if (year) linkUrl.searchParams.set('year', year);
        lastVisitedLink.href = `${linkUrl.pathname}${linkUrl.search}`;
        lastVisitedLink.textContent = `Go to your last visited page: ${viewLabels[previousView]} ↩`;
        lastVisitedLink.hidden = false;
    }
    if (viewLabels[currentView]) localStorage.setItem('exdLastVisitedView', currentView);

    updateClock();
    window.setInterval(updateClock, 1000);
    const requestedYear = new URLSearchParams(window.location.search).get('year');
    loadDashboard(requestedYear || null);
    if (document.body.dataset.view === 'rubrics') loadRubrics();
})();

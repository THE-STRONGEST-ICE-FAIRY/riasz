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

    function renderEvents(events, eventRange = null) {
        const tbody = getElement('calendar-events-tbody');
        if (!tbody) return;
        tbody.replaceChildren();

        if (!events.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 2;
            cell.textContent = eventRange
                ? 'No events are available for the selected date range.'
                : 'No upcoming events are available for your school.';
            row.appendChild(cell);
            tbody.appendChild(row);
            return;
        }

        events.forEach((event) => {
            const row = document.createElement('tr');
            const dateCell = document.createElement('td');
            const eventCell = document.createElement('td');
            const eventDate = new Date(`${event.date}T00:00:00`);
            dateCell.textContent = Number.isNaN(eventDate.getTime())
                ? event.date
                : eventDate.toLocaleDateString(undefined, {
                    month: 'long',
                    day: 'numeric',
                    year: 'numeric'
                });

            const time = [event.start_time, event.end_time].filter(Boolean).join(' - ');
            eventCell.textContent = `${event.title || 'Internship event'}${time ? ` (${time})` : ''}`;
            if (event.description) eventCell.title = event.description;
            row.append(dateCell, eventCell);
            tbody.appendChild(row);
        });
    }

    function renderCalendarRange(range) {
        const title = getElement('calendarTitle');
        const subtitle = getElement('calendarSubtitle');
        const summary = getElement('calendarRangeSummary');
        if (!title || !subtitle || !summary) return;

        if (!range) {
            title.textContent = 'Upcoming Internship Events';
            subtitle.textContent = 'Events for your school, programs, and direct notifications';
            summary.textContent = 'Showing upcoming events';
            return;
        }

        const startYear = range.start.slice(0, 4);
        const endYear = range.end.slice(0, 4);
        const academicYear = startYear === endYear ? startYear : `${startYear}-${endYear}`;
        title.textContent = `Internship Calendar Events for the Academic Year ${academicYear}`;
        subtitle.textContent = `Events from ${range.start} through ${range.end}`;
        summary.textContent = `Showing ${range.start} to ${range.end}`;
    }

    function renderProfile(profile) {
        const firstName = String(profile.first_name || '').trim();
        const lastName = String(profile.last_name || '').trim();
        const fullName = [firstName, lastName].filter(Boolean).join(' ') || 'Executive Director';
        const initials = initialsFor(firstName, lastName);
        const avatar = getElement('profileAvatar');
        const headerAvatar = getElement('headerProfile');
        const schools = Array.isArray(profile.schools) ? profile.schools : [];
        const programs = Array.isArray(profile.programs) ? profile.programs : [];

        setText('dashboardGreeting', `Good ${new Date().getHours() < 12 ? 'morning' : new Date().getHours() < 17 ? 'afternoon' : 'evening'}, ${firstName || 'Executive Director'}`);
        setText('profileName', fullName);
        setText('profileEmail', profile.email || 'Not provided');
        setText('profileSchools', schools.length ? schools.join(', ') : 'No school assigned');
        setText('profilePrograms', programs.length ? programs.join(', ') : 'No programs under assigned school');
        setText('headerInitials', initials);
        if (headerAvatar) headerAvatar.setAttribute('aria-label', `Account options for ${fullName}`);

        if (avatar) {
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
        }
    }

    function renderSummary(summary) {
        const statuses = summary.status_counts;
        setText('statInterns', summary.interns);
        setText('statDeployed', statuses.deployed);
        setText('statWaiting', statuses.waiting);
        setText('statAssessed', summary.assessed_internships);
        setText('statusDeployed', statuses.deployed);
        setText('statusWaitingDetail', statuses.waiting);
        setText('statusUndeployed', statuses.undeployed);
        setText('statusUnlisted', statuses.unlisted);
        setText('assessmentProgress', summary.assessment_completion === null ? '—' : `${summary.assessment_completion}%`);
        setText(
            'assessmentCounts',
            summary.total_internships > 0
                ? `${summary.assessed_internships} of ${summary.total_internships} internships assessed`
                : 'No internship records yet'
        );
        setText('averageGrade', summary.average_grade === null ? '—' : Number(summary.average_grade).toFixed(2));

        const progress = getElement('assessmentProgressBar');
        const progressTrack = progress && progress.parentElement;
        if (progress) progress.style.width = `${summary.assessment_completion || 0}%`;
        if (progressTrack) {
            progressTrack.setAttribute('aria-valuenow', String(summary.assessment_completion || 0));
            progressTrack.setAttribute(
                'aria-valuetext',
                summary.assessment_completion === null ? 'No assessments yet' : `${summary.assessment_completion}% complete`
            );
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

    async function loadDashboard(eventRange = null) {
        const errorMessage = getElement('dashboardError');
        try {
            const url = new URL('dashboard_api.php', window.location.href);
            if (eventRange) {
                url.searchParams.set('start_date', eventRange.start_date);
                url.searchParams.set('end_date', eventRange.end_date);
            }
            const response = await fetch(url.toString(), { cache: 'no-store' });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Dashboard data could not be loaded.');
            }

            renderProfile(result.data.profile);
            renderSummary(result.data.summary);
            renderEvents(result.data.events, result.data.event_range);
            renderCalendarRange(result.data.event_range);
            renderNotifications(result.data.notifications, result.data.unread_count);
            if (errorMessage) errorMessage.hidden = true;
            return true;
        } catch (error) {
            console.error('Could not load Executive Director dashboard:', error);
            if (errorMessage) {
                errorMessage.textContent = error.message || 'Dashboard data could not be loaded.';
                errorMessage.hidden = false;
            }
            return false;
        }
    }

    const menuToggle = getElement('menuToggle');
    const sidebar = getElement('sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => sidebar.classList.toggle('expanded'));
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

    const changeYearButton = getElement('changeYearBtn');
    const yearDropdown = getElement('yearDropdown');
    const startDateInput = getElement('acadStartDate');
    const endDateInput = getElement('acadEndDate');
    const applyYearButton = getElement('applyAcadYearBtn');
    const clearYearButton = getElement('clearYearBtn');
    const yearRangeError = getElement('yearRangeError');

    function closeYearDropdown() {
        if (!yearDropdown || !changeYearButton) return;
        yearDropdown.classList.remove('active');
        yearDropdown.hidden = true;
        changeYearButton.setAttribute('aria-expanded', 'false');
    }

    if (changeYearButton && yearDropdown) {
        changeYearButton.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = !yearDropdown.hidden;
            yearDropdown.hidden = isOpen;
            yearDropdown.classList.toggle('active', !isOpen);
            changeYearButton.setAttribute('aria-expanded', String(!isOpen));
        });
        yearDropdown.addEventListener('click', (event) => event.stopPropagation());
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.pd-year-control')) closeYearDropdown();
        });
    }

    if (applyYearButton && startDateInput && endDateInput) {
        applyYearButton.addEventListener('click', async () => {
            if (yearRangeError) yearRangeError.hidden = true;
            if (!startDateInput.value || !endDateInput.value) {
                if (yearRangeError) {
                    yearRangeError.textContent = 'Select both a start date and an end date.';
                    yearRangeError.hidden = false;
                }
                return;
            }
            if (startDateInput.value > endDateInput.value) {
                if (yearRangeError) {
                    yearRangeError.textContent = 'The end date must be on or after the start date.';
                    yearRangeError.hidden = false;
                }
                return;
            }

            const originalText = applyYearButton.textContent;
            applyYearButton.disabled = true;
            applyYearButton.textContent = 'Loading...';
            const loaded = await loadDashboard({
                start_date: startDateInput.value,
                end_date: endDateInput.value
            });
            applyYearButton.disabled = false;
            applyYearButton.textContent = originalText;
            if (loaded) closeYearDropdown();
        });
    }

    if (clearYearButton && startDateInput && endDateInput) {
        clearYearButton.addEventListener('click', async () => {
            startDateInput.value = '';
            endDateInput.value = '';
            if (yearRangeError) yearRangeError.hidden = true;
            const loaded = await loadDashboard();
            if (loaded) closeYearDropdown();
        });
    }

    const pageNames = {
        '_index.php': 'Home',
        'master_list.php': 'Master List',
        'mapping.php': 'Rubrics & Outcomes',
        'requirements.php': 'Progress'
    };
    const currentPath = window.location.pathname.split('/').pop() || '_index.php';
    const lastVisitedLink = getElement('last-visited-link');
    const previousPath = localStorage.getItem('currentPagePath');
    if (previousPath && previousPath !== currentPath) {
        localStorage.setItem('lastVisitedPath', previousPath);
    }
    localStorage.setItem('currentPagePath', currentPath);
    const lastVisitedPath = localStorage.getItem('lastVisitedPath');
    if (lastVisitedLink && lastVisitedPath && pageNames[lastVisitedPath] && lastVisitedPath !== currentPath) {
        lastVisitedLink.href = lastVisitedPath;
        lastVisitedLink.textContent = `Go to your last visited page: ${pageNames[lastVisitedPath]} ↩`;
        lastVisitedLink.hidden = false;
    }

    updateClock();
    window.setInterval(updateClock, 1000);
    loadDashboard();
})();

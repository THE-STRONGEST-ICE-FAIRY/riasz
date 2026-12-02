(function () {
    'use strict';

    const apiUrl = 'requirements_api.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const searchInput = document.getElementById('studentSearch');
    const filterSelect = document.getElementById('statusFilter');
    const tableBody = document.getElementById('requirements-list');
    const refreshButton = document.getElementById('refreshRequirementsBtn');
    const messageBox = document.getElementById('requirementsMessage');

    function showMessage(message, isError) {
        messageBox.textContent = message || '';
        messageBox.hidden = !message;
        messageBox.classList.toggle('requirements-message--error', Boolean(message && isError));
    }

    function setSummaryCount(id, count) {
        document.getElementById(id).textContent = String(count);
    }

    function completionText(submitted, due) {
        return due > 0
            ? `${Math.round((submitted / due) * 100)}% submitted`
            : 'No reports due yet';
    }

    function renderSummary(summary, programs) {
        setSummaryCount('attendance-submitted', summary.attendance_submitted);
        setSummaryCount('attendance-due', summary.attendance_due);
        document.getElementById('attendance-completion').textContent =
            completionText(summary.attendance_submitted, summary.attendance_due);

        setSummaryCount('accomplishment-submitted', summary.accomplishment_submitted);
        setSummaryCount('accomplishment-due', summary.accomplishment_due);
        document.getElementById('accomplishment-completion').textContent =
            completionText(summary.accomplishment_submitted, summary.accomplishment_due);

        setSummaryCount('final-submitted', summary.final_submitted);
        setSummaryCount('final-due', summary.final_due);
        document.getElementById('final-completion').textContent =
            summary.final_due > 0 ? 'Complete when report and narrative are received' : 'Required at internship end';

        setSummaryCount('student-count', summary.student_count);
        const statuses = summary.status_counts;
        const statusBreakdown = [
            `${statuses.ongoing} ongoing`,
            `${statuses.completed} completed`,
            `${statuses.failed} failed`,
            `${statuses.withdrawn} withdrawn`,
            `${statuses.not_started} not started`
        ];
        if (statuses.start_date_missing > 0) {
            statusBreakdown.push(`${statuses.start_date_missing} missing start date`);
        }
        if (statuses.other > 0) statusBreakdown.push(`${statuses.other} other statuses`);
        document.getElementById('status-breakdown').textContent = statusBreakdown.join(' · ');

        const scope = document.getElementById('requirementsScope');
        if (programs.length === 0) {
            scope.textContent = 'No programs are currently assigned to your account.';
        } else if (programs.length === 1) {
            scope.textContent = `Program: ${programs[0].program_name}`;
        } else {
            scope.textContent = `Showing students across ${programs.length} assigned programs.`;
        }
    }

    function appendStatus(cell, text, tone) {
        const status = document.createElement('span');
        status.className = `requirements-status${tone ? ` requirements-status--${tone}` : ''}`;
        status.textContent = text;
        cell.appendChild(status);
    }

    function reportStatus(submitted, due, startDateMissing) {
        if (due === 0) {
            return startDateMissing
                ? { text: 'Start date missing', tone: 'warning' }
                : { text: 'Not due', tone: '' };
        }
        if (submitted >= due) return { text: `${submitted} / ${due} submitted`, tone: 'success' };
        if (submitted > 0) return { text: `${submitted} / ${due} submitted`, tone: 'warning' };
        return { text: `0 / ${due} submitted`, tone: 'error' };
    }

    function appendEmptyRow(message) {
        const row = tableBody.insertRow();
        row.id = 'requirementsEmptyRow';
        const cell = row.insertCell();
        cell.colSpan = 6;
        cell.style.textAlign = 'center';
        cell.style.padding = '24px';
        cell.textContent = message;
        return row;
    }

    function applyFilters() {
        const searchTerm = searchInput.value.trim().toLowerCase();
        const filterValue = filterSelect.value;
        const rows = Array.from(tableBody.querySelectorAll('tr[data-student-name]'));
        let visibleCount = 0;

        rows.forEach(function (row) {
            const matchesSearch = row.dataset.studentName.includes(searchTerm);
            let matchesFilter = true;
            if (filterValue === 'attendance') matchesFilter = row.dataset.attendanceSubmitted === 'true';
            if (filterValue === 'accomplishment') matchesFilter = row.dataset.accomplishmentSubmitted === 'true';
            if (filterValue === 'final') matchesFilter = row.dataset.finalComplete === 'true';
            if (filterValue === 'incomplete') matchesFilter = row.dataset.incomplete === 'true';
            row.hidden = !(matchesSearch && matchesFilter);
            if (!row.hidden) visibleCount++;
        });

        const emptyRow = document.getElementById('requirementsEmptyRow');
        if (emptyRow && rows.length > 0) {
            emptyRow.hidden = visibleCount > 0;
        }
    }

    function sendReminder(button, student) {
        button.disabled = true;
        button.textContent = 'Sending...';
        showMessage('', false);

        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({ user_id: student.user_id })
        })
            .then(async function (response) {
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'The reminder could not be sent.');
                }
                button.textContent = 'Reminder Sent';
                button.title = 'Reminder sent. Reload the checklist to send another reminder.';
                showMessage(result.message, false);
            })
            .catch(function (error) {
                button.disabled = false;
                button.textContent = 'Notify Student';
                showMessage(error.message || 'The reminder could not be sent.', true);
            });
    }

    function renderStudents(students) {
        tableBody.replaceChildren();
        if (students.length === 0) {
            appendEmptyRow('No students are assigned to your programs.');
            return;
        }

        students.forEach(function (student) {
            const row = tableBody.insertRow();
            const fullName = `${student.last_name}, ${student.first_name}`.trim();
            row.dataset.studentName = [
                fullName,
                student.student_id,
                student.program_name
            ].join(' ').toLowerCase();
            row.dataset.attendanceSubmitted = String(student.attendance_submitted > 0);
            row.dataset.accomplishmentSubmitted = String(student.accomplishment_submitted > 0);
            row.dataset.finalComplete = String(student.final_complete);
            row.dataset.incomplete = String(
                student.requirements_due > student.requirements_submitted
            );

            const studentCell = row.insertCell();
            studentCell.className = 'requirements-student-name';
            studentCell.textContent = fullName;
            const details = document.createElement('small');
            details.className = 'requirements-student-details';
            details.textContent = [
                student.student_id,
                student.program_name,
                student.internship_year ? `Placement year ${student.internship_year}` : ''
            ].filter(Boolean).join(' · ');
            studentCell.appendChild(details);

            const attendanceCell = row.insertCell();
            const attendance = reportStatus(
                student.attendance_submitted,
                student.attendance_due,
                student.internship_start_date_missing
            );
            appendStatus(attendanceCell, attendance.text, attendance.tone);

            const accomplishmentCell = row.insertCell();
            const accomplishment = reportStatus(
                student.accomplishment_submitted,
                student.accomplishment_due,
                student.internship_start_date_missing
            );
            appendStatus(accomplishmentCell, accomplishment.text, accomplishment.tone);

            const finalCell = row.insertCell();
            if (!student.final_due) {
                appendStatus(finalCell, 'Not due', '');
            } else if (student.final_complete) {
                appendStatus(finalCell, 'Report + narrative received', 'success');
            } else if (student.final_report_submitted) {
                appendStatus(finalCell, 'Report received · narrative pending', 'warning');
            } else if (student.final_narrative_submitted) {
                appendStatus(finalCell, 'Narrative received · report pending', 'warning');
            } else {
                appendStatus(finalCell, 'Pending', 'error');
            }

            const statusCell = row.insertCell();
            statusCell.textContent = student.internship_status;

            const actionCell = row.insertCell();
            actionCell.style.textAlign = 'center';
            const notifyButton = document.createElement('button');
            notifyButton.type = 'button';
            notifyButton.className = 'requirements-notify';
            const hasOutstandingRequirements =
                student.requirements_due > student.requirements_submitted;
            notifyButton.disabled = !hasOutstandingRequirements;
            if (hasOutstandingRequirements) {
                notifyButton.textContent = 'Notify Student';
                notifyButton.title = 'Send a reminder for outstanding requirements.';
            } else if (student.internship_start_date_missing) {
                notifyButton.textContent = 'Start date needed';
                notifyButton.title = 'Report deadlines cannot be calculated until the internship has a start date.';
            } else if (student.requirements_due === 0) {
                notifyButton.textContent = 'No items due';
                notifyButton.title = 'There are no report requirements due yet.';
            } else {
                notifyButton.textContent = 'All submitted';
                notifyButton.title = 'All currently due requirements have been submitted.';
            }
            notifyButton.addEventListener('click', function () {
                sendReminder(notifyButton, student);
            });
            actionCell.appendChild(notifyButton);
        });

        appendEmptyRow('No students match your search and filters.');
        applyFilters();
    }

    async function loadRequirements() {
        refreshButton.disabled = true;
        showMessage('', false);
        tableBody.replaceChildren();
        appendEmptyRow('Loading student requirements...');
        try {
            const response = await fetch(apiUrl, {
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Student requirements could not be loaded.');
            }
            renderSummary(result.summary, result.programs);
            renderStudents(result.students);
        } catch (error) {
            console.error('Unable to load student requirements:', error);
            tableBody.replaceChildren();
            appendEmptyRow('Student requirements could not be loaded. Please try again.');
            showMessage(error.message || 'Student requirements could not be loaded.', true);
            document.getElementById('requirementsScope').textContent = 'Unable to load assigned programs.';
            document.getElementById('attendance-completion').textContent = 'Unable to load data';
            document.getElementById('accomplishment-completion').textContent = 'Unable to load data';
            document.getElementById('final-completion').textContent = 'Unable to load data';
            document.getElementById('status-breakdown').textContent = 'Unable to load data';
        } finally {
            refreshButton.disabled = false;
        }
    }

    searchInput.addEventListener('input', applyFilters);
    filterSelect.addEventListener('change', applyFilters);
    refreshButton.addEventListener('click', loadRequirements);
    loadRequirements();
}());

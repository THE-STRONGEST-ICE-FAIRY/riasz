(function () {
    'use strict';

    const apiUrl = 'mapping_proposals_api.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const statusBox = document.getElementById('proposalStatus');
    const internshipSelect = document.getElementById('internshipSelect');
    const editor = document.getElementById('mappingEditor');
    const mappingMeta = document.getElementById('mappingMeta');
    const mappingTable = document.getElementById('proposalMappingTable');
    const submitButton = document.getElementById('submitProposalButton');
    const proposalHistory = document.getElementById('proposalHistory');
    let activeBaseline = null;

    function showStatus(message, type) {
        statusBox.textContent = message;
        statusBox.className = `proposal-status proposal-status--${type}`;
        statusBox.hidden = !message;
    }

    async function request(url, options) {
        const response = await fetch(url, options);
        const payload = await response.json();
        if (!response.ok || payload.status !== 'success') {
            throw new Error(payload.message || 'The request could not be completed.');
        }
        return payload.data;
    }

    function renderHistory(proposals) {
        proposalHistory.textContent = '';
        if (!proposals.length) {
            const empty = document.createElement('p');
            empty.className = 'proposal-empty';
            empty.textContent = 'You have not submitted any mapping proposals.';
            proposalHistory.appendChild(empty);
            return;
        }

        proposals.forEach(function (proposal) {
            const item = document.createElement('article');
            item.className = 'proposal-history-item';
            const heading = document.createElement('strong');
            const status = proposal.status.charAt(0).toUpperCase() + proposal.status.slice(1);
            heading.textContent = `Proposal #${proposal.proposal_id} · ${proposal.program_name} · ${status}`;
            item.appendChild(heading);

            const details = document.createElement('p');
            details.textContent = `Submitted ${proposal.created_at || 'date unavailable'} · Based on PD SO version ${proposal.base_version ?? 'unknown'}`;
            item.appendChild(details);

            if (proposal.approved_version !== null) {
                const approved = document.createElement('p');
                approved.textContent = `Approved as PD version ${proposal.approved_version}.`;
                item.appendChild(approved);
            }
            if (proposal.note) {
                const note = document.createElement('p');
                note.textContent = `Your note: ${proposal.note}`;
                item.appendChild(note);
            }
            if (proposal.review_note) {
                const review = document.createElement('p');
                review.textContent = `PD review: ${proposal.review_note}`;
                item.appendChild(review);
            }
            proposalHistory.appendChild(item);
        });
    }

    function renderMapping(baseline) {
        mappingTable.textContent = '';
        const head = document.createElement('thead');
        const headingRow = document.createElement('tr');
        const courseHeading = document.createElement('th');
        courseHeading.textContent = 'Course Learning Outcome';
        headingRow.appendChild(courseHeading);

        baseline.student_outcomes.forEach(function (outcome, index) {
            const th = document.createElement('th');
            th.textContent = `SO${index + 1}`;
            const description = document.createElement('span');
            description.className = 'proposal-so-heading';
            description.textContent = outcome.text;
            th.appendChild(description);
            headingRow.appendChild(th);
        });
        head.appendChild(headingRow);
        mappingTable.appendChild(head);

        const body = document.createElement('tbody');
        baseline.course_outcomes.forEach(function (courseOutcome) {
            const row = document.createElement('tr');
            row.dataset.coId = String(courseOutcome.id);
            const description = document.createElement('td');
            description.textContent = courseOutcome.text;
            row.appendChild(description);

            baseline.student_outcomes.forEach(function (studentOutcome) {
                const cell = document.createElement('td');
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.value = String(studentOutcome.id);
                checkbox.setAttribute('aria-label', `Map this Course Outcome to ${studentOutcome.text}`);
                const existing = baseline.mapping[String(courseOutcome.id)] || [];
                checkbox.checked = existing.includes(studentOutcome.id);
                cell.appendChild(checkbox);
                row.appendChild(cell);
            });
            body.appendChild(row);
        });
        mappingTable.appendChild(body);

        mappingMeta.textContent =
            `${baseline.program_name} · Current PD CLO version ${baseline.course_version.version ?? baseline.course_version.id}` +
            ` · Current PD SO version ${baseline.student_version.version ?? baseline.student_version.id}`;
        editor.hidden = false;
        activeBaseline = baseline;
    }

    async function loadBaseline(internshipId) {
        activeBaseline = null;
        editor.hidden = true;
        if (!internshipId) {
            return;
        }
        showStatus('Loading the current PD mapping…', 'info');
        try {
            const baseline = await request(
                `${apiUrl}?action=baseline&internship_id=${encodeURIComponent(internshipId)}`
            );
            renderMapping(baseline);
            showStatus('', 'info');
        } catch (error) {
            showStatus(error.message, 'error');
        }
    }

    async function initialize() {
        try {
            const data = await request(`${apiUrl}?action=initialize`);
            internshipSelect.textContent = '';
            if (!data.internships.length) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'No active assigned internships';
                internshipSelect.appendChild(option);
                internshipSelect.disabled = true;
                showStatus('You need an active internship assignment with a current PD mapping before submitting a proposal.', 'info');
            } else {
                const prompt = document.createElement('option');
                prompt.value = '';
                prompt.textContent = 'Select an assigned internship';
                internshipSelect.appendChild(prompt);
                data.internships.forEach(function (internship) {
                    const option = document.createElement('option');
                    option.value = String(internship.internship_id);
                    const courseVersion = internship.course_version
                        ? `CLO v${internship.course_version.version ?? internship.course_version.id}`
                        : 'No current CLO version';
                    const studentVersion = internship.student_version
                        ? `SO v${internship.student_version.version ?? internship.student_version.id}`
                        : 'No current SO version';
                    option.textContent =
                        `${internship.intern_name} — ${internship.program_name} · ${courseVersion} · ${studentVersion}`;
                    option.disabled = !internship.course_version || !internship.student_version;
                    internshipSelect.appendChild(option);
                });
            }
            renderHistory(data.proposals);
        } catch (error) {
            showStatus(error.message, 'error');
            internshipSelect.disabled = true;
        }
    }

    async function submitProposal() {
        if (!activeBaseline) {
            showStatus('Select an active internship and load its current mapping first.', 'error');
            return;
        }

        const mapping = Array.from(mappingTable.querySelectorAll('tbody tr')).map(function (row) {
            return {
                co_id: Number(row.dataset.coId),
                so_ids: Array.from(row.querySelectorAll('input[type="checkbox"]:checked'))
                    .map(function (checkbox) { return Number(checkbox.value); }),
            };
        });

        submitButton.disabled = true;
        showStatus('Submitting your proposal to the PD…', 'info');
        try {
            await request(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({
                    action: 'submit_proposal',
                    internship_id: activeBaseline.internship_id,
                    base_co_id: activeBaseline.course_version.id,
                    base_so_id: activeBaseline.student_version.id,
                    mapping: mapping,
                    note: document.getElementById('proposalNote').value.trim(),
                }),
            });
            document.getElementById('proposalNote').value = '';
            activeBaseline = null;
            editor.hidden = true;
            mappingTable.textContent = '';
            showStatus('Proposal submitted. It will not affect the official mapping unless the PD approves it.', 'success');
            await initialize();
        } catch (error) {
            showStatus(error.message, 'error');
        } finally {
            submitButton.disabled = false;
        }
    }

    internshipSelect.addEventListener('change', function () {
        loadBaseline(internshipSelect.value);
    });
    submitButton.addEventListener('click', submitProposal);
    initialize();
}());

(function () {
    'use strict';

    const apiUrl = 'mapping_proposals_api.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const statusBox = document.getElementById('proposalStatus');
    const proposalList = document.getElementById('proposalList');
    const refreshButton = document.getElementById('refreshProposals');
    const updatedLabel = document.getElementById('proposalUpdated');
    const lockNotice = document.getElementById('proposalLockNotice');
    let activeProgramId = null;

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

    function appendText(parent, tagName, text, className) {
        const element = document.createElement(tagName);
        element.textContent = text;
        if (className) {
            element.className = className;
        }
        parent.appendChild(element);
        return element;
    }

    function appendMappingCheck(cell, checked, type, label) {
        const check = document.createElement('input');
        check.type = 'checkbox';
        check.checked = checked;
        check.disabled = true;
        check.className = `proposal-matrix-check proposal-matrix-check--${type}`;
        check.setAttribute('aria-label', label);
        check.title = label;
        cell.appendChild(check);
    }

    function renderMatrix(proposal) {
        const table = document.createElement('table');
        table.className = 'proposal-table proposal-matrix';
        const head = document.createElement('thead');
        const headers = document.createElement('tr');
        const outcomeHeader = appendText(headers, 'th', 'Course Learning Outcome');
        outcomeHeader.rowSpan = 2;
        proposal.student_outcomes.forEach(function (outcome, index) {
            const header = appendText(headers, 'th', `SO${index + 1}`);
            header.colSpan = 2;
            header.title = outcome.text;
        });
        head.appendChild(headers);
        const subheaders = document.createElement('tr');
        proposal.student_outcomes.forEach(function () {
            appendText(subheaders, 'th', 'PD');
            appendText(subheaders, 'th', 'Request');
        });
        head.appendChild(subheaders);
        table.appendChild(head);

        const body = document.createElement('tbody');
        proposal.course_outcomes.forEach(function (courseOutcome) {
            const row = document.createElement('tr');
            appendText(row, 'td', courseOutcome.text);
            const baseIds = new Set((proposal.base_mapping[String(courseOutcome.id)] || []).map(Number));
            const proposedIds = new Set((proposal.proposed_mapping[String(courseOutcome.id)] || []).map(Number));
            proposal.student_outcomes.forEach(function (studentOutcome, index) {
                const wasLinked = baseIds.has(studentOutcome.id);
                const isRequested = proposedIds.has(studentOutcome.id);
                const changedClass = !wasLinked && isRequested
                    ? 'proposal-matrix-cell--added'
                    : wasLinked && !isRequested
                        ? 'proposal-matrix-cell--removed'
                        : '';
                const baseCell = document.createElement('td');
                baseCell.className = 'proposal-matrix-cell';
                appendMappingCheck(baseCell, wasLinked, 'base', `SO${index + 1} in PD mapping at submission`);
                row.appendChild(baseCell);
                const proposedCell = document.createElement('td');
                proposedCell.className = `proposal-matrix-cell ${changedClass}`;
                appendMappingCheck(proposedCell, isRequested, 'requested', `SO${index + 1} requested by ${proposal.submission_role.toUpperCase()}`);
                row.appendChild(proposedCell);
            });
            body.appendChild(row);
        });
        table.appendChild(body);
        const wrap = document.createElement('div');
        wrap.className = 'proposal-table-wrap';
        const legend = document.createElement('div');
        legend.className = 'proposal-matrix-legend';
        appendText(legend, 'span', 'Filled mark: PD mapping at submission');
        appendText(legend, 'span', 'Translucent mark: requested mapping');
        appendText(legend, 'span', 'Green cell: added link');
        appendText(legend, 'span', 'Red cell: removed link');
        const outcomeKey = document.createElement('details');
        outcomeKey.className = 'proposal-so-key';
        appendText(outcomeKey, 'summary', 'Student Outcome descriptions');
        const outcomeList = document.createElement('ul');
        proposal.student_outcomes.forEach(function (outcome, index) {
            appendText(outcomeList, 'li', `SO${index + 1}: ${outcome.text}`);
        });
        outcomeKey.appendChild(outcomeList);
        wrap.appendChild(legend);
        wrap.appendChild(outcomeKey);
        wrap.appendChild(table);
        return wrap;
    }

    function countMappingChanges(proposal) {
        let added = 0;
        let removed = 0;
        proposal.course_outcomes.forEach(function (courseOutcome) {
            const baseIds = new Set((proposal.base_mapping[String(courseOutcome.id)] || []).map(Number));
            const proposedIds = new Set((proposal.proposed_mapping[String(courseOutcome.id)] || []).map(Number));
            proposal.student_outcomes.forEach(function (studentOutcome) {
                if (!baseIds.has(studentOutcome.id) && proposedIds.has(studentOutcome.id)) added += 1;
                if (baseIds.has(studentOutcome.id) && !proposedIds.has(studentOutcome.id)) removed += 1;
            });
        });
        return { added: added, removed: removed };
    }

    async function reviewProposal(proposal, decision, note, buttons) {
        if (decision === 'approve' && !window.confirm(
            'Approve this proposal as a new official PD mapping version? It will apply program-wide to all internships that have not ended.'
        )) {
            return;
        }
        if (decision === 'reject' && !note.trim()) {
            showStatus('Add a reason before rejecting a proposal.', 'error');
            return;
        }

        buttons.forEach(function (button) { button.disabled = true; });
        showStatus(`Processing proposal #${proposal.proposal_id}…`, 'info');
        try {
            const result = await request(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({
                    action: 'review_proposal',
                    proposal_id: proposal.proposal_id,
                    decision: decision,
                    review_note: note.trim(),
                }),
            });
            if (result.status === 'stale') {
                showStatus(result.message, 'error');
            } else if (result.status === 'approved') {
                showStatus(
                    `Approved as PD SO version ${result.version}. Updated ${result.updated_internship_count} incomplete internship assignment(s).`,
                    'success'
                );
            } else {
                showStatus(result.message || 'The proposal was rejected.', 'success');
            }
            await loadProposals(proposal.program_id);
            if (typeof window.refreshMappingProgramAfterProposal === 'function') {
                await window.refreshMappingProgramAfterProposal(proposal.program_id, result.status);
            }
        } catch (error) {
            showStatus(error.message, 'error');
            buttons.forEach(function (button) { button.disabled = false; });
        }
    }

    function renderProposal(proposal) {
        const card = document.createElement('article');
        card.className = 'panel proposal-card';

        const header = document.createElement('div');
        header.className = 'proposal-card-header';
        const headingGroup = document.createElement('div');
        appendText(headingGroup, 'h2', `${proposal.program_name} · Proposal #${proposal.proposal_id}`);
        appendText(
            headingGroup,
            'div',
            proposal.submission_role === 'io'
                ? `Submitted by IO ${proposal.submitter_name || 'Unknown'} · ${proposal.created_at || 'date unavailable'} · Based on CLO v${proposal.base_co_version ?? '—'} / SO v${proposal.base_so_version ?? '—'}`
                : `Submitted by IP ${proposal.submitter_name || 'Unknown'} for ${proposal.intern_name || 'an internship'} · ${proposal.created_at || 'date unavailable'} · Based on CLO v${proposal.base_co_version ?? '—'} / SO v${proposal.base_so_version ?? '—'}`,
            'proposal-card-meta'
        );
        header.appendChild(headingGroup);
        appendText(header, 'span', proposal.status, `proposal-state proposal-state--${proposal.status}`);
        card.appendChild(header);

        const content = document.createElement('div');
        content.className = 'proposal-card-body';
        const changes = countMappingChanges(proposal);
        appendText(
            content,
            'p',
            `Compared with the PD mapping at submission: ${changes.added} link(s) added, ${changes.removed} removed.`,
            'proposal-diff-summary'
        );
        if (proposal.note) {
            appendText(content, 'p', `${proposal.submission_role === 'io' ? 'IO' : 'IP'} note: ${proposal.note}`, 'proposal-note');
        }

        const matrix = renderMatrix(proposal);
        const reviewSection = document.createElement('section');
        reviewSection.className = 'proposal-review-section';
        appendText(reviewSection, 'h3', 'Mapping comparison');
        reviewSection.appendChild(matrix);
        content.appendChild(reviewSection);

        if (proposal.status === 'pending') {
            const form = document.createElement('div');
            form.className = 'proposal-review-form';
            const label = document.createElement('label');
            label.textContent = 'Review note (required when rejecting)';
            const note = document.createElement('textarea');
            note.maxLength = 2000;
            label.htmlFor = `reviewNote-${proposal.proposal_id}`;
            note.id = label.htmlFor;
            form.appendChild(label);
            form.appendChild(note);

            const actions = document.createElement('div');
            actions.className = 'proposal-actions';
            const approve = document.createElement('button');
            approve.type = 'button';
            approve.className = 'proposal-approve';
            approve.textContent = 'APPROVE AS NEW PD VERSION';
            const reject = document.createElement('button');
            reject.type = 'button';
            reject.className = 'proposal-reject';
            reject.textContent = 'REJECT';
            actions.appendChild(approve);
            actions.appendChild(reject);
            form.appendChild(actions);
            content.appendChild(form);

            const buttons = [approve, reject];
            approve.addEventListener('click', function () {
                reviewProposal(proposal, 'approve', note.value, buttons);
            });
            reject.addEventListener('click', function () {
                reviewProposal(proposal, 'reject', note.value, buttons);
            });
        } else {
            if (proposal.status === 'approved' && proposal.approved_so_version !== null) {
                appendText(content, 'p', `Approved as PD SO version ${proposal.approved_so_version}.`, 'proposal-card-meta');
            }
            if (proposal.review_note) {
                appendText(content, 'p', `PD review: ${proposal.review_note}`, 'proposal-note');
            }
            if (proposal.status === 'stale') {
                appendText(content, 'p', 'The PD mapping changed after submission. This proposal cannot be approved; ask the submitter to create a proposal against the current version.', 'proposal-card-meta');
            }
        }

        card.appendChild(content);
        return card;
    }

    async function loadProposals(programId) {
        activeProgramId = Number(programId);
        if (!Number.isInteger(activeProgramId) || activeProgramId <= 0) return false;
        refreshButton.disabled = true;
        try {
            const data = await request(`${apiUrl}?action=initialize`);
            proposalList.textContent = '';
            updatedLabel.textContent = `Updated ${new Date().toLocaleTimeString()}`;
            const proposals = data.proposals.filter(function (proposal) {
                return Number(proposal.program_id) === activeProgramId;
            });
            const pendingProposals = proposals.filter(function (proposal) {
                return proposal.status === 'pending';
            });
            const pastProposals = proposals.filter(function (proposal) {
                return proposal.status !== 'pending';
            });
            lockNotice.hidden = pendingProposals.length === 0;
            lockNotice.textContent = pendingProposals.length
                ? `The current mapping is hidden and locked while proposal #${pendingProposals[0].proposal_id} awaits your decision. Approve or reject it to continue editing.`
                : '';
            if (
                !statusBox.textContent
                || statusBox.classList.contains('proposal-status--info')
                || statusBox.classList.contains('proposal-status--error')
            ) {
                statusBox.textContent = '';
                statusBox.hidden = true;
            }
            pendingProposals.forEach(function (proposal) {
                proposalList.appendChild(renderProposal(proposal));
            });
            if (pendingProposals.length === 0) {
                appendText(proposalList, 'p', 'There is no request awaiting a decision for this program.', 'proposal-empty');
            }
            if (pastProposals.length > 0) {
                const history = document.createElement('details');
                history.className = 'proposal-history';
                appendText(history, 'summary', `Past requests (${pastProposals.length})`);
                const historyItems = document.createElement('div');
                historyItems.className = 'proposal-history__items';
                pastProposals.forEach(function (proposal) {
                    historyItems.appendChild(renderProposal(proposal));
                });
                history.appendChild(historyItems);
                proposalList.appendChild(history);
            }
            return true;
        } catch (error) {
            showStatus(error.message, 'error');
            return false;
        } finally {
            refreshButton.disabled = false;
        }
    }

    window.loadMappingProposals = loadProposals;
    refreshButton.addEventListener('click', async function () {
        try {
            const loaded = await loadProposals(activeProgramId);
            if (loaded && typeof window.refreshMappingProgramAfterProposal === 'function') {
                await window.refreshMappingProgramAfterProposal(activeProgramId);
            }
        } catch (error) {
            showStatus(error.message, 'error');
        }
    });
}());

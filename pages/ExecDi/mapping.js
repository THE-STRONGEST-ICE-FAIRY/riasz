const mappingState = {
    programs: [],
    currentProgramId: null,
    currentHistory: null,
    editorBackStage: 'viewEditStage'
};

const mappingStages = [
    'stageOneView',
    'viewEditStage',
    'previousYearsStage',
    'programActionsStage',
    'studentOutcomesStage',
    'mappingEditorStage'
];

function escapeMappingHtml(value) {
    return String(value == null ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function setMappingStatus(message, isError) {
    const status = document.getElementById('mappingStatus');
    if (!status) return;
    status.textContent = message || '';
    status.hidden = !message;
    status.classList.toggle('mapping-status--error', !!message && isError);
    status.classList.toggle('mapping-status--success', !!message && !isError);
}

async function mappingRequest(url, options) {
    const response = await fetch(url, Object.assign({
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
    }, options || {}));
    let payload;
    try {
        payload = await response.json();
    } catch (error) {
        throw new Error('The mapping service returned an invalid response.');
    }
    if (!response.ok || payload.status !== 'success') {
        const requestError = new Error(payload.message || 'The mapping request failed.');
        requestError.code = payload.code || null;
        throw requestError;
    }
    return payload;
}

function showStage(stageId) {
    mappingStages.forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.hidden = id !== stageId;
    });
}

function programLabel(program) {
    const base = [program.school_name, program.program_name].filter(Boolean).join(' — ');
    const directors = Array.isArray(program.program_directors) && program.program_directors.length
        ? ` (PD: ${program.program_directors.join(', ')})`
        : ' (No Program Director assigned)';
    return `${base}${directors}`;
}

function currentProgram(programId) {
    return mappingState.programs.find(function (program) {
        return Number(program.program_id) === Number(programId);
    }) || null;
}

function versionLabel(version) {
    return version == null ? 'Ongoing (unversioned)' : `Ongoing v${version}`;
}

function renderProgramCard(program, title, detail, action, label, versionId) {
    return `<div class="landing-box">
        <h2>${escapeMappingHtml(title)}</h2>
        <p>${escapeMappingHtml(detail)}</p>
        <button type="button" class="view-btn" data-mapping-action="${action}"
            data-program-id="${Number(program.program_id)}"
            ${versionId == null ? '' : `data-version-id="${Number(versionId)}"`}>
            ${escapeMappingHtml(label)}
        </button>
    </div>`;
}

function attachCardActions(container) {
    container.querySelectorAll('[data-mapping-action]').forEach(function (button) {
        button.addEventListener('click', function () {
            const action = button.getAttribute('data-mapping-action');
            const programId = Number(button.getAttribute('data-program-id'));
            if (action === 'view_ongoing') {
                mappingState.editorBackStage = 'viewEditStage';
                openCurrentMapping(programId);
            } else if (action === 'history') {
                mappingState.editorBackStage = 'previousYearsStage';
                openPreviousMapping(programId, Number(button.getAttribute('data-version-id')));
            }
        });
    });
}

function renderOngoingPrograms() {
    const container = document.getElementById('ongoingProgramCards');
    if (mappingState.programs.length === 0) {
        container.innerHTML = '<p class="mapping-empty-state">No programs are configured under your assigned school.</p>';
        return;
    }
    container.innerHTML = mappingState.programs.map(function (program) {
        const directors = Array.isArray(program.program_directors) && program.program_directors.length
            ? `PD: ${program.program_directors.join(', ')}`
            : 'PD: Unassigned';
        const hasCurrentFile = program.student_outcome_id != null;
        const versionInfo = hasCurrentFile
            ? `${versionLabel(program.student_outcome_version)} · ${program.student_outcomes.length} Student Outcomes`
            : 'No ongoing Student Outcomes file yet';
        const pendingInfo = program.pending_mapping_proposal
            ? ` · Pending Request #${program.pending_mapping_proposal.proposal_id}`
            : '';

        return renderProgramCard(
            program,
            program.program_name,
            `${directors}\n${versionInfo}${pendingInfo}`,
            'view_ongoing',
            'VIEW MAPPING',
            null
        );
    }).join('');
    attachCardActions(container);
}

function renderPreviousPrograms() {
    const container = document.getElementById('previousProgramCards');
    const cards = [];
    mappingState.programs.forEach(function (program) {
        (program.student_outcome_versions || []).filter(function (version) {
            return version.is_archived;
        }).forEach(function (version) {
            const created = version.created_at ? ` · ${version.created_at}` : '';
            const vLabel = version.version == null ? version.id : version.version;
            cards.push(renderProgramCard(
                program,
                `${program.program_name} — Version ${vLabel}`,
                `${program.school_name ? `${program.school_name} · ` : ''}${version.item_count} Student Outcomes${created}`,
                'history',
                'VIEW PREVIOUS VERSION',
                version.id
            ));
        });
    });
    container.innerHTML = cards.length
        ? cards.join('')
        : '<p class="mapping-empty-state">No archived mapping versions are available across your school’s programs yet.</p>';
    attachCardActions(container);
}

async function loadMappingData() {
    const payload = await mappingRequest('mapping_api.php?action=initialize');
    mappingState.programs = payload.programs || [];
    renderOngoingPrograms();
    renderPreviousPrograms();
}

function renderStudentOutcomeList(outcomes) {
    const container = document.getElementById('studentOutcomeEditor');
    container.replaceChildren();
    if (!outcomes || outcomes.length === 0) {
        container.innerHTML = '<p class="mapping-empty-state">No Student Outcomes are configured for this version yet.</p>';
        return;
    }
    const list = document.createElement('ol');
    list.className = 'mapping-outcome-legend';
    outcomes.forEach(function (outcome) {
        const item = document.createElement('li');
        item.textContent = outcome.text;
        list.appendChild(item);
    });
    container.appendChild(list);
}

function renderStudentOutcomeHeaders(studentOutcomes) {
    return studentOutcomes.map(function (outcome, index) {
        const label = `SO${index + 1}`;
        return `<th scope="col" title="${escapeMappingHtml(outcome.text)}">
            ${escapeMappingHtml(label)}<span class="mapping-so-heading">${escapeMappingHtml(outcome.text)}</span>
        </th>`;
    }).join('');
}

function renderMatrixMarkup(courseOutcomes, studentOutcomes) {
    if (!courseOutcomes || courseOutcomes.length === 0) {
        return '<p class="mapping-empty-state">No Course Learning Outcomes are configured for this program yet.</p>';
    }
    if (!studentOutcomes || studentOutcomes.length === 0) {
        return '<p class="mapping-empty-state">No Student Outcomes are configured for this mapping yet.</p>';
    }
    const headers = renderStudentOutcomeHeaders(studentOutcomes);
    const rows = courseOutcomes.map(function (outcome) {
        const selected = new Set((outcome.student_outcome_ids || []).map(Number));
        const cells = studentOutcomes.map(function (studentOutcome, index) {
            const isSelected = selected.has(Number(studentOutcome.id));
            const checked = isSelected ? ' checked' : '';
            const label = `SO${index + 1}: ${studentOutcome.text}`;
            return `<td class="mapping-checkbox-cell">
                <input type="checkbox"${checked} disabled aria-label="${escapeMappingHtml(label)}" title="${escapeMappingHtml(label)}">
            </td>`;
        }).join('');
        return `<tr><th scope="row">${escapeMappingHtml(outcome.text)}</th>${cells}</tr>`;
    }).join('');
    return `<div class="table-responsive mapping-table-wrap">
        <table class="excel-mapping-table pd-mapping-table">
            <thead><tr><th scope="col">Course Learning Outcome</th>${headers}</tr></thead>
            <tbody>${rows}</tbody>
        </table>
    </div>`;
}

function openCurrentMapping(programId) {
    const program = currentProgram(programId);
    if (!program) {
        setMappingStatus('Program details could not be loaded.', true);
        return;
    }
    mappingState.currentProgramId = Number(program.program_id);
    mappingState.currentHistory = null;

    const summary = [
        program.course_outcome_version == null ? 'Course outcomes: not configured' : `Course outcomes v${program.course_outcome_version}`,
        program.student_outcome_version == null ? 'Student outcomes: not configured' : `Student outcomes v${program.student_outcome_version}`
    ].join(' · ');

    const badgeText = program.pending_mapping_proposal
        ? `VIEW ONLY · PENDING REQUEST #${program.pending_mapping_proposal.proposal_id}`
        : 'ONGOING — VIEW ONLY';

    document.getElementById('programActionsTitle').textContent = program.program_name;
    document.getElementById('programActionsBadge').textContent = badgeText;
    document.getElementById('programActionsProgramLabel').textContent = programLabel(program);
    document.getElementById('programActionsMeta').textContent = summary;
    document.getElementById('studentOutcomeActionDescription').textContent =
        `${program.student_outcomes.length} saved Student Outcomes`;
    document.getElementById('outcomeMappingActionDescription').textContent =
        'View the Course Learning Outcome to Student Outcome mapping.';
    document.getElementById('manageStudentOutcomesButton').textContent = 'VIEW OUTCOMES';
    document.getElementById('openCloMappingButton').textContent = 'VIEW MAPPING';

    document.getElementById('studentOutcomesPageTitle').textContent = 'Student Outcomes';
    document.getElementById('studentOutcomesBadge').textContent = badgeText;
    document.getElementById('studentOutcomesProgram').textContent = programLabel(program);
    document.getElementById('studentOutcomesMeta').textContent = summary;
    document.getElementById('studentOutcomesNote').textContent =
        'View-only mode for Executive Director. Mapping changes are managed by the assigned Program Director.';
    document.getElementById('studentOutcomesHeading').textContent = program.student_outcome_version != null
        ? `Student Outcomes — Version ${program.student_outcome_version}`
        : 'Student Outcomes';
    renderStudentOutcomeList(program.student_outcomes);

    document.getElementById('mappingEditorTitle').textContent = 'CLO-to-SO Mapping';
    document.getElementById('mappingEditorBadge').textContent = badgeText;
    document.getElementById('mappingEditorProgram').textContent = programLabel(program);
    document.getElementById('mappingVersionSummary').textContent = summary;
    document.getElementById('mappingEditorNote').textContent = program.pending_mapping_proposal
        ? `A mapping proposal (#${program.pending_mapping_proposal.proposal_id}) is currently pending Program Director review.`
        : 'View-only mode for Executive Director.';
    document.getElementById('courseOutcomeMapping').innerHTML = renderMatrixMarkup(
        program.course_outcomes,
        program.student_outcomes
    );

    showStage('programActionsStage');
    setMappingStatus('', false);
}

function renderHistoricalCourseVersions(container, versions, studentOutcomes) {
    if (versions.length === 0) {
        container.innerHTML = '<p class="mapping-empty-state">No CLO-to-SO mappings were saved for this archived version.</p>';
        return;
    }
    container.innerHTML = versions.map(function (version) {
        return `<section class="mapping-history-version">
            <h3>Course Outcomes v${escapeMappingHtml(version.version)}${version.is_archived ? ' — Archived' : ' — Ongoing'}</h3>
            ${renderMatrixMarkup(version.course_outcomes, studentOutcomes)}
        </section>`;
    }).join('');
}

async function openPreviousMapping(programId, versionId) {
    setMappingStatus('', false);
    try {
        const payload = await mappingRequest(
            `mapping_api.php?action=history&program_id=${encodeURIComponent(programId)}&version_id=${encodeURIComponent(versionId)}`
        );
        const history = payload.data;
        mappingState.currentProgramId = Number(programId);
        mappingState.currentHistory = history;

        const summary = `Student Outcomes v${history.version}${history.created_at ? ` · ${history.created_at}` : ''}`;
        document.getElementById('programActionsTitle').textContent = `Previous Years — Version ${history.version}`;
        document.getElementById('programActionsBadge').textContent = 'ARCHIVED — VIEW ONLY';
        document.getElementById('programActionsProgramLabel').textContent = history.program_label;
        document.getElementById('programActionsMeta').textContent = summary;
        document.getElementById('studentOutcomeActionDescription').textContent = 'View the Student Outcomes saved in this archived version.';
        document.getElementById('outcomeMappingActionDescription').textContent = 'View the CLO-to-SO mapping saved in this archived version.';
        document.getElementById('manageStudentOutcomesButton').textContent = 'VIEW OUTCOMES';
        document.getElementById('openCloMappingButton').textContent = 'VIEW MAPPING';

        document.getElementById('studentOutcomesPageTitle').textContent = `Student Outcomes — Version ${history.version}`;
        document.getElementById('studentOutcomesBadge').textContent = 'ARCHIVED — VIEW ONLY';
        document.getElementById('studentOutcomesProgram').textContent = history.program_label;
        document.getElementById('studentOutcomesMeta').textContent = summary;
        document.getElementById('studentOutcomesNote').textContent = 'This version is archived and view-only.';
        document.getElementById('studentOutcomesHeading').textContent = 'Student Outcomes — Archived Version';
        renderStudentOutcomeList(history.student_outcomes);

        document.getElementById('mappingEditorTitle').textContent = `CLO-to-SO Mapping — Version ${history.version}`;
        document.getElementById('mappingEditorBadge').textContent = 'ARCHIVED — VIEW ONLY';
        document.getElementById('mappingEditorProgram').textContent = history.program_label;
        document.getElementById('mappingVersionSummary').textContent = summary;
        document.getElementById('mappingEditorNote').textContent = 'This archived mapping is view-only.';
        renderHistoricalCourseVersions(
            document.getElementById('courseOutcomeMapping'),
            history.course_outcome_versions,
            history.student_outcomes
        );

        showStage('programActionsStage');
    } catch (error) {
        setMappingStatus(error.message || 'Could not load this archived version.', true);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('openOngoingButton').addEventListener('click', function () {
        showStage('viewEditStage');
    });
    document.getElementById('openPreviousButton').addEventListener('click', function () {
        showStage('previousYearsStage');
    });
    document.querySelectorAll('[data-back-home]').forEach(function (button) {
        button.addEventListener('click', function () {
            showStage('stageOneView');
            setMappingStatus('', false);
        });
    });
    document.getElementById('programActionsBack').addEventListener('click', function () {
        showStage(mappingState.editorBackStage);
        setMappingStatus('', false);
    });
    document.getElementById('studentOutcomesBack').addEventListener('click', function () {
        showStage('programActionsStage');
        setMappingStatus('', false);
    });
    document.getElementById('mappingEditorBack').addEventListener('click', function () {
        showStage('programActionsStage');
        setMappingStatus('', false);
    });
    document.getElementById('manageStudentOutcomesButton').addEventListener('click', function () {
        showStage('studentOutcomesStage');
        setMappingStatus('', false);
    });
    document.getElementById('openCloMappingButton').addEventListener('click', function () {
        showStage('mappingEditorStage');
        setMappingStatus('', false);
    });

    loadMappingData().catch(function (error) {
        setMappingStatus(error.message || 'Could not load school programs.', true);
        document.getElementById('ongoingProgramCards').innerHTML =
            '<p class="mapping-empty-state">Could not load school programs.</p>';
        showStage('viewEditStage');
    });
});

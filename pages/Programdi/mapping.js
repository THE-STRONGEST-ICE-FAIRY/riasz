const mappingState = {
    programs: [],
    currentProgramId: null,
    currentHistory: null,
    editorBackStage: 'stageTwoView',
    readOnly: false,
    pendingProposal: null,
    dirtyOutcomes: false,
    dirtyMapping: false,
    canSubmitVersion: false,
    selectedPreviousVersionId: null,
    busy: false
};

const mappingStages = [
    'stageOneView',
    'stageTwoView',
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
        document.getElementById(id).hidden = id !== stageId;
    });
}

function programLabel(program) {
    return [program.school_name, program.program_name].filter(Boolean).join(' — ');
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
            if (action === 'open') {
                mappingState.editorBackStage = 'stageTwoView';
                openCurrentMapping(programId);
            } else if (action === 'create') {
                createMappingFile(programId);
            } else if (action === 'edit') {
                mappingState.editorBackStage = 'viewEditStage';
                openCurrentMapping(programId);
            } else if (action === 'history') {
                mappingState.editorBackStage = 'previousYearsStage';
                openPreviousMapping(programId, Number(button.getAttribute('data-version-id')));
            }
        });
    });
}

function renderMappingPrograms() {
    const container = document.getElementById('mappingProgramCards');
    if (mappingState.programs.length === 0) {
        container.innerHTML = '<p class="mapping-empty-state">Your account has no assigned programs.</p>';
        return;
    }
    container.innerHTML = mappingState.programs.map(function (program) {
        const hasCurrentFile = program.student_outcome_id != null;
        const detail = hasCurrentFile
            ? `${versionLabel(program.student_outcome_version)} · ${program.student_outcomes.length} Student Outcomes`
            : 'No ongoing file. Start a file to enter this program’s Student Outcomes.';
        return renderProgramCard(
            program,
            program.program_name,
            [program.school_name, detail].filter(Boolean).join(' · '),
            hasCurrentFile ? 'open' : 'create',
            hasCurrentFile ? 'OPEN PROGRAM' : '+ NEW FILE',
            null
        );
    }).join('');
    attachCardActions(container);
}

function renderOngoingPrograms() {
    const container = document.getElementById('ongoingProgramCards');
    const ongoing = mappingState.programs.filter(function (program) {
        return program.student_outcome_id != null;
    });
    if (ongoing.length === 0) {
        container.innerHTML = '<p class="mapping-empty-state">There are no ongoing mapping files. Open Mapping to create one for an assigned program.</p>';
        return;
    }
    container.innerHTML = ongoing.map(function (program) {
        return renderProgramCard(
            program,
            program.program_name,
            `${program.school_name ? `${program.school_name} · ` : ''}${versionLabel(program.student_outcome_version)} · ${program.student_outcomes.length} Student Outcomes`,
            'edit',
            'VIEW AND EDIT',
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
            const versionLabel = version.version == null ? version.id : version.version;
            cards.push(renderProgramCard(
                program,
                `${program.program_name} — Version ${versionLabel}`,
                `${program.school_name ? `${program.school_name} · ` : ''}${version.item_count} Student Outcomes${created}`,
                'history',
                'VIEW PREVIOUS VERSION',
                version.id
            ));
        });
    });
    container.innerHTML = cards.length
        ? cards.join('')
        : '<p class="mapping-empty-state">No archived mapping versions are available for your assigned programs yet.</p>';
    attachCardActions(container);
}

async function loadMappingData() {
    const payload = await mappingRequest('mapping_api.php?action=initialize');
    mappingState.programs = payload.programs || [];
    renderMappingPrograms();
    renderOngoingPrograms();
    renderPreviousPrograms();
}

function mappingStudentOutcomeChoices(program, previousVersionId) {
    const currentOutcomes = program.student_outcomes || [];
    if (previousVersionId == null) return currentOutcomes;
    return (program.previous_student_outcomes || [])
        .filter(function (outcome) {
            return Number(outcome.version_id) === Number(previousVersionId);
        })
        .map(function (outcome) {
            return Object.assign({}, outcome, { isPrevious: true });
        });
}

function renderPreviousOutcomeVersionSelector(program) {
    const wrapper = document.getElementById('previousOutcomeVersionChooser');
    const select = document.getElementById('mappingPreviousVersion');
    const versions = (program.student_outcome_versions || []).filter(function (version) {
        return version.is_archived && version.item_count > 0;
    });
    const currentLabel = program.student_outcome_version == null
        ? 'Current Student Outcomes'
        : `Current Student Outcomes (v${program.student_outcome_version})`;
    select.replaceChildren(new Option(currentLabel, ''));
    versions.forEach(function (version) {
        const label = version.version == null ? `Version ${version.id}` : `Version ${version.version}`;
        select.add(new Option(label, String(version.id)));
    });
    select.value = '';
    wrapper.hidden = versions.length === 0;
    mappingState.selectedPreviousVersionId = null;
}

function createOutcomeEditorRow(outcome, index) {
    const row = document.createElement('div');
    row.className = 'so-editor-row';
    row.setAttribute('data-so-row', '');
    if (outcome && outcome.id) row.setAttribute('data-so-id', String(outcome.id));

    const label = document.createElement('label');
    label.textContent = `SO${index + 1}`;
    const textarea = document.createElement('textarea');
    textarea.maxLength = 10000;
    textarea.value = outcome ? outcome.text : '';
    textarea.setAttribute('aria-label', `Student Outcome ${index + 1}`);
    label.appendChild(textarea);

    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'so-remove-button';
    remove.textContent = 'REMOVE';
    remove.setAttribute('aria-label', `Remove Student Outcome ${index + 1}`);

    row.append(label, remove);
    return row;
}

function renderStudentOutcomeEditor(outcomes, readOnly) {
    const container = document.getElementById('studentOutcomeEditor');
    const addButton = document.getElementById('addStudentOutcomeButton');
    const saveButton = document.getElementById('saveStudentOutcomesButton');
    const help = document.getElementById('studentOutcomesHelp');
    container.replaceChildren();
    help.textContent = readOnly
        ? 'Archived Student Outcomes are read-only.'
        : 'Enter and save this version’s Student Outcomes. To reuse an older outcome, select it in CLO-to-SO Mapping; it will be copied here when the mapping is saved.';
    addButton.hidden = readOnly;
    saveButton.hidden = readOnly;
    addButton.disabled = readOnly || mappingState.busy;
    saveButton.disabled = readOnly || mappingState.busy || !mappingState.dirtyOutcomes;

    if (readOnly) {
        const list = document.createElement('ol');
        list.className = 'mapping-outcome-legend';
        outcomes.forEach(function (outcome) {
            const item = document.createElement('li');
            item.textContent = outcome.text;
            list.appendChild(item);
        });
        if (outcomes.length === 0) {
            container.innerHTML = '<p class="mapping-empty-state">This version has no Student Outcomes.</p>';
        } else {
            container.appendChild(list);
        }
        return;
    }

    const list = document.createElement('div');
    list.className = 'so-editor-list';
    outcomes.forEach(function (outcome, index) {
        list.appendChild(createOutcomeEditorRow(outcome, index));
    });
    if (outcomes.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'mapping-empty-state';
        empty.textContent = 'No Student Outcomes are saved in this version. Add one or more here, then save them.';
        container.appendChild(empty);
    }
    container.appendChild(list);
}

function renderStudentOutcomeHeaders(studentOutcomes) {
    let currentIndex = 0;
    const previousIndexes = {};
    return studentOutcomes.map(function (outcome) {
        let label;
        if (outcome.isPrevious) {
            const versionLabel = outcome.version == null ? 'Previous' : `v${outcome.version}`;
            previousIndexes[versionLabel] = (previousIndexes[versionLabel] || 0) + 1;
            label = `${versionLabel} SO${previousIndexes[versionLabel]}`;
        } else {
            label = `SO${++currentIndex}`;
        }
        return `<th scope="col" title="${escapeMappingHtml(outcome.text)}">
            ${escapeMappingHtml(label)}<span class="mapping-so-heading">${escapeMappingHtml(outcome.text)}</span>
        </th>`;
    }).join('');
}

function renderMappingTable(container, courseOutcomes, studentOutcomes, readOnly) {
    if (courseOutcomes.length === 0) {
        container.innerHTML = '<p class="mapping-empty-state">No current Course Learning Outcomes are configured for this program. An Internship Officer must create a program outcomes version before CLO-to-SO mapping can be completed.</p>';
        return;
    }
    if (studentOutcomes.length === 0) {
        container.innerHTML = '<p class="mapping-empty-state">No current or previous Student Outcomes are available for this program.</p>';
        return;
    }

    const headers = renderStudentOutcomeHeaders(studentOutcomes);
    let currentOutcomeIndex = 0;
    const previousOutcomeIndexes = {};
    const outcomeLabels = studentOutcomes.map(function (studentOutcome) {
        if (studentOutcome.isPrevious) {
            const versionLabel = studentOutcome.version == null ? 'previous version' : `version ${studentOutcome.version}`;
            previousOutcomeIndexes[versionLabel] = (previousOutcomeIndexes[versionLabel] || 0) + 1;
            return `${versionLabel} SO${previousOutcomeIndexes[versionLabel]}`;
        }
        return `SO${++currentOutcomeIndex}`;
    });
    const rows = courseOutcomes.map(function (outcome) {
        const selected = new Set((outcome.student_outcome_ids || []).map(Number));
        const cells = studentOutcomes.map(function (studentOutcome, index) {
            const checked = selected.has(Number(studentOutcome.id)) ? ' checked' : '';
            const disabled = readOnly ? ' disabled' : '';
            const label = `Map ${outcome.text} to ${outcomeLabels[index]}: ${studentOutcome.text}`;
            return `<td class="mapping-checkbox-cell">
                <input type="checkbox" data-so-id="${Number(studentOutcome.id)}"${checked}${disabled}
                    aria-label="${escapeMappingHtml(label)}" title="${escapeMappingHtml(label)}">
            </td>`;
        }).join('');
        return `<tr data-co-id="${Number(outcome.id)}">
            <th scope="row">${escapeMappingHtml(outcome.text)}</th>${cells}
        </tr>`;
    }).join('');
    container.innerHTML = `<div class="table-responsive mapping-table-wrap">
        <table class="excel-mapping-table pd-mapping-table">
            <thead><tr><th scope="col">Course Learning Outcome</th>${headers}</tr></thead>
            <tbody>${rows}</tbody>
        </table>
    </div>`;
}

function mappingRowsForSave(program, visibleMappings, preserveCurrentMappings) {
    return program.course_outcomes.map(function (outcome) {
        const selectedIds = new Set(visibleMappings.get(Number(outcome.id)) || []);
        if (preserveCurrentMappings) {
            (outcome.student_outcome_ids || []).forEach(function (studentOutcomeId) {
                selectedIds.add(Number(studentOutcomeId));
            });
        }
        return {
            co_content_id: Number(outcome.id),
            so_content_ids: Array.from(selectedIds)
        };
    });
}

function captureMappingDraft() {
    const draft = new Map();
    document.querySelectorAll('#courseOutcomeMapping tr[data-co-id]').forEach(function (row) {
        draft.set(Number(row.getAttribute('data-co-id')), new Set(
            Array.from(row.querySelectorAll('input[type="checkbox"]:checked')).map(function (checkbox) {
                return Number(checkbox.getAttribute('data-so-id'));
            })
        ));
    });
    return draft;
}

function restoreMappingDraft(draft) {
    document.querySelectorAll('#courseOutcomeMapping tr[data-co-id]').forEach(function (row) {
        const selected = draft.get(Number(row.getAttribute('data-co-id')));
        if (!selected) return;
        row.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
            checkbox.checked = selected.has(Number(checkbox.getAttribute('data-so-id')));
        });
    });
}

function setEditorBusy(isBusy) {
    mappingState.busy = isBusy;
    const locked = mappingState.readOnly || !!mappingState.pendingProposal;
    const addButton = document.getElementById('addStudentOutcomeButton');
    const saveOutcomesButton = document.getElementById('saveStudentOutcomesButton');
    const saveMappingButton = document.getElementById('saveMappingButton');
    const submitButton = document.getElementById('submitMappingVersionButton');
    const previousVersionSelect = document.getElementById('mappingPreviousVersion');
    const createNextButtons = document.querySelectorAll('[data-create-next-version]');
    if (addButton) addButton.disabled = isBusy || locked;
    if (saveOutcomesButton) saveOutcomesButton.disabled =
        isBusy || locked || !mappingState.dirtyOutcomes;
    if (saveMappingButton) saveMappingButton.disabled =
        isBusy || locked || !mappingState.dirtyMapping;
    if (submitButton) submitButton.disabled =
        isBusy || locked || !mappingState.canSubmitVersion
        || mappingState.dirtyOutcomes || mappingState.dirtyMapping;
    if (previousVersionSelect) previousVersionSelect.disabled = isBusy || locked;
    createNextButtons.forEach(function (button) {
        button.disabled = isBusy || locked;
    });
    document.querySelectorAll('#courseOutcomeMapping input[type="checkbox"]').forEach(function (checkbox) {
        checkbox.disabled = isBusy || locked;
    });
    document.querySelectorAll('#studentOutcomeEditor textarea, #studentOutcomeEditor .so-remove-button').forEach(function (control) {
        control.disabled = isBusy || locked;
    });
}

function renderCurrentEditor(program) {
    mappingState.currentProgramId = Number(program.program_id);
    mappingState.currentHistory = null;
    mappingState.readOnly = false;
    mappingState.pendingProposal = program.pending_mapping_proposal || null;
    mappingState.dirtyOutcomes = false;
    mappingState.dirtyMapping = false;
    mappingState.canSubmitVersion = program.student_outcomes.length > 0;
    const summary = [
        program.course_outcome_version == null ? 'Course outcomes: not configured' : `Course outcomes v${program.course_outcome_version}`,
        program.student_outcome_version == null ? 'Student outcomes: not configured' : `Student outcomes v${program.student_outcome_version}`
    ].join(' · ');

    document.getElementById('programActionsTitle').textContent = 'Choose a Program Task';
    const editorBadge = mappingState.pendingProposal ? 'PD REVIEW — LOCKED' : 'ONGOING — EDITABLE';
    const pendingMessage = mappingState.pendingProposal
        ? `Editing and version creation are locked while proposal #${mappingState.pendingProposal.proposal_id} awaits a PD decision. Review it in CLO-to-SO Mapping.`
        : '';
    document.getElementById('programActionsBadge').textContent = editorBadge;
    document.getElementById('programActionsProgramLabel').textContent = programLabel(program);
    document.getElementById('programActionsMeta').textContent = summary;
    document.getElementById('studentOutcomeActionDescription').textContent =
        `${program.student_outcomes.length} saved Student Outcomes`;
    document.getElementById('outcomeMappingActionDescription').textContent =
        'Select current or previous Student Outcomes for each Course Learning Outcome.';
    document.getElementById('manageStudentOutcomesButton').textContent = 'MANAGE OUTCOMES';
    document.getElementById('openCloMappingButton').textContent = 'OPEN MAPPING';

    document.getElementById('studentOutcomesPageTitle').textContent = 'Student Outcomes';
    document.getElementById('studentOutcomesBadge').textContent = editorBadge;
    document.getElementById('studentOutcomesProgram').textContent = programLabel(program);
    document.getElementById('studentOutcomesMeta').textContent = summary;
    document.getElementById('studentOutcomesNote').textContent = pendingMessage;
    document.getElementById('studentOutcomesNote').hidden = !pendingMessage;
    document.getElementById('studentOutcomesHeading').textContent = `Student Outcomes — Version ${program.student_outcome_version}`;
    document.getElementById('studentOutcomeActions').hidden = false;
    document.getElementById('mappingVersionActions').hidden = false;

    document.getElementById('mappingEditorTitle').textContent = 'CLO-to-SO Mapping';
    document.getElementById('mappingEditorBadge').textContent = editorBadge;
    document.getElementById('mappingEditorProgram').textContent = programLabel(program);
    document.getElementById('mappingEditorWorkspace').hidden = !!mappingState.pendingProposal;
    document.getElementById('mappingVersionSummary').textContent = summary;
    document.getElementById('mappingEditorNote').textContent = pendingMessage;
    document.getElementById('mappingEditorNote').hidden = !pendingMessage;
    document.getElementById('mappingActions').hidden = false;
    document.getElementById('courseOutcomesHelp').textContent =
        'Choose a Student Outcome version to map. Previous versions show only their own outcomes; selected older outcomes are copied into the current version when you save.';

    renderPreviousOutcomeVersionSelector(program);
    renderStudentOutcomeEditor(program.student_outcomes, false);
    renderMappingTable(
        document.getElementById('courseOutcomeMapping'),
        program.course_outcomes,
        mappingStudentOutcomeChoices(program, mappingState.selectedPreviousVersionId),
        !!mappingState.pendingProposal
    );
    setEditorBusy(false);
    showStage('programActionsStage');
}

function openStudentOutcomes() {
    showStage('studentOutcomesStage');
    setMappingStatus('', false);
}

async function openCloMapping() {
    showStage('mappingEditorStage');
    setMappingStatus('', false);
    if (typeof window.loadMappingProposals === 'function') {
        const programId = mappingState.currentProgramId;
        try {
            const loaded = await window.loadMappingProposals(programId);
            if (loaded) {
                await refreshMappingProgramAfterProposal(programId);
            }
        } catch (error) {
            setMappingStatus(error.message || 'Could not refresh mapping requests.', true);
        }
    }
}

async function refreshMappingProgramAfterProposal(programId, decision) {
    if (
        !decision
        && (mappingState.dirtyOutcomes || mappingState.dirtyMapping)
        && !window.confirm('Refreshing proposal status will discard your unsaved mapping edits. Continue?')
    ) {
        return;
    }
    await loadMappingData();
    if (Number(mappingState.currentProgramId) !== Number(programId)) return;
    const program = currentProgram(programId);
    if (!program) return;
    renderCurrentEditor(program);
    showStage('mappingEditorStage');
    if (decision === 'approved') {
        setMappingStatus('Proposal approved. The new official CLO-to-SO mapping is loaded.', false);
    } else if (decision === 'rejected') {
        setMappingStatus('Proposal rejected. The official mapping is unchanged and editing is available again.', false);
    } else if (decision === 'stale') {
        setMappingStatus('This request is stale and cannot be approved. The current mapping is loaded and editable.', true);
    } else if (program.pending_mapping_proposal) {
        setMappingStatus(
            `Proposal #${program.pending_mapping_proposal.proposal_id} is pending. Resolve it before editing or creating another mapping version.`,
            false
        );
    } else {
        setMappingStatus('', false);
    }
}

window.refreshMappingProgramAfterProposal = refreshMappingProgramAfterProposal;

function returnToProgramActions() {
    showStage('programActionsStage');
    setMappingStatus('', false);
}

function leaveProgramActions() {
    if ((mappingState.dirtyOutcomes || mappingState.dirtyMapping)
        && !window.confirm('Discard unsaved changes and leave this program?')) {
        return;
    }
    mappingState.dirtyOutcomes = false;
    mappingState.dirtyMapping = false;
    showStage(mappingState.editorBackStage);
    setMappingStatus('', false);
}

async function openCurrentMapping(programId) {
    const program = currentProgram(programId);
    if (!program || program.student_outcome_id == null) {
        setMappingStatus('There is no ongoing mapping file for this program.', true);
        return;
    }
    renderCurrentEditor(program);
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

function renderMatrixMarkup(courseOutcomes, studentOutcomes) {
    if (courseOutcomes.length === 0 || studentOutcomes.length === 0) {
        return '<p class="mapping-empty-state">No outcomes are available for this mapping.</p>';
    }
    const headers = renderStudentOutcomeHeaders(studentOutcomes);
    const rows = courseOutcomes.map(function (outcome) {
        const selected = new Set((outcome.student_outcome_ids || []).map(Number));
        const cells = studentOutcomes.map(function (studentOutcome, index) {
            const isSelected = selected.has(Number(studentOutcome.id));
            const label = `SO${index + 1}: ${studentOutcome.text}`;
            return `<td class="mapping-checkbox-cell" aria-label="${escapeMappingHtml(label)}">${isSelected ? '&#10003;' : '—'}</td>`;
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

async function openPreviousMapping(programId, versionId) {
    setMappingStatus('', false);
    try {
        const payload = await mappingRequest(
            `mapping_api.php?action=history&program_id=${encodeURIComponent(programId)}&version_id=${encodeURIComponent(versionId)}`
        );
        const history = payload.data;
        mappingState.currentProgramId = Number(programId);
        mappingState.currentHistory = history;
        mappingState.readOnly = true;
        mappingState.dirtyOutcomes = false;
        mappingState.dirtyMapping = false;
        mappingState.canSubmitVersion = false;

        const summary = `Student Outcomes v${history.version}${history.created_at ? ` · ${history.created_at}` : ''}`;
        document.getElementById('programActionsTitle').textContent = `Previous Years — Version ${history.version}`;
        document.getElementById('programActionsBadge').textContent = 'READ ONLY';
        document.getElementById('programActionsProgramLabel').textContent = history.program_label;
        document.getElementById('programActionsMeta').textContent = summary;
        document.getElementById('studentOutcomeActionDescription').textContent = 'View the Student Outcomes saved in this archived version.';
        document.getElementById('outcomeMappingActionDescription').textContent = 'View the CLO-to-SO mapping saved in this archived version.';
        document.getElementById('manageStudentOutcomesButton').textContent = 'VIEW OUTCOMES';
        document.getElementById('openCloMappingButton').textContent = 'VIEW MAPPING';

        document.getElementById('studentOutcomesPageTitle').textContent = `Student Outcomes — Version ${history.version}`;
        document.getElementById('studentOutcomesBadge').textContent = 'READ ONLY';
        document.getElementById('studentOutcomesProgram').textContent = history.program_label;
        document.getElementById('studentOutcomesMeta').textContent = summary;
        const outcomesNote = document.getElementById('studentOutcomesNote');
        outcomesNote.textContent = 'This version is archived and cannot be changed.';
        outcomesNote.hidden = false;
        document.getElementById('studentOutcomesHeading').textContent = 'Student Outcomes — Archived Version';
        document.getElementById('studentOutcomeActions').hidden = true;
        document.getElementById('mappingVersionActions').hidden = true;
        renderStudentOutcomeEditor(history.student_outcomes, true);

        document.getElementById('mappingEditorTitle').textContent = `CLO-to-SO Mapping — Version ${history.version}`;
        document.getElementById('mappingEditorBadge').textContent = 'READ ONLY';
        document.getElementById('mappingEditorProgram').textContent = history.program_label;
        document.getElementById('mappingVersionSummary').textContent = summary;
        const mappingNote = document.getElementById('mappingEditorNote');
        mappingNote.textContent = 'This archived mapping is read-only.';
        mappingNote.hidden = false;
        document.getElementById('mappingActions').hidden = true;
        document.getElementById('previousOutcomeVersionChooser').hidden = true;
        renderHistoricalCourseVersions(
            document.getElementById('courseOutcomeMapping'),
            history.course_outcome_versions,
            history.student_outcomes
        );
        setEditorBusy(false);
        showStage('programActionsStage');
    } catch (error) {
        setMappingStatus(error.message || 'Could not load this archived version.', true);
    }
}

async function createMappingFile(programId) {
    if (mappingState.busy) return;
    mappingState.busy = true;
    setMappingStatus('', false);
    try {
        await mappingRequest('mapping_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ action: 'create_file', program_id: Number(programId) })
        });
        await loadMappingData();
        mappingState.editorBackStage = 'stageTwoView';
        await openCurrentMapping(programId);
        setMappingStatus('New mapping file created. Enter or update its Student Outcomes, then map them to the program’s Course Learning Outcomes.', false);
    } catch (error) {
        setMappingStatus(error.message || 'Could not create a mapping file.', true);
    } finally {
        mappingState.busy = false;
    }
}

function addStudentOutcome() {
    if (mappingState.pendingProposal) {
        setMappingStatus('Resolve the pending mapping request before editing Student Outcomes.', true);
        return;
    }
    const container = document.getElementById('studentOutcomeEditor');
    const empty = container.querySelector('.mapping-empty-state');
    if (empty) empty.remove();
    let list = container.querySelector('.so-editor-list');
    if (!list) {
        list = document.createElement('div');
        list.className = 'so-editor-list';
        container.appendChild(list);
    }
    list.appendChild(createOutcomeEditorRow(null, list.children.length));
    mappingState.dirtyOutcomes = true;
    setEditorBusy(false);
}

async function saveStudentOutcomes() {
    const program = currentProgram(mappingState.currentProgramId);
    if (mappingState.pendingProposal) {
        setMappingStatus('Resolve the pending mapping request before editing Student Outcomes.', true);
        return;
    }
    if (!program || mappingState.busy || !mappingState.dirtyOutcomes) return;

    const outcomes = Array.from(document.querySelectorAll('#studentOutcomeEditor [data-so-row]'))
        .map(function (row) {
            return {
                id: row.getAttribute('data-so-id') || null,
                text: row.querySelector('textarea').value.trim()
            };
        });
    if (outcomes.some(function (outcome) { return !outcome.text; })) {
        setMappingStatus('Each Student Outcome needs a description before it can be saved.', true);
        return;
    }

    const mappingDraft = mappingState.dirtyMapping ? captureMappingDraft() : null;
    mappingState.busy = true;
    setEditorBusy(true);
    setMappingStatus('', false);
    try {
        await mappingRequest('mapping_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                action: 'save_student_outcomes',
                program_id: Number(program.program_id),
                version_id: Number(program.student_outcome_id),
                outcomes: outcomes
            })
        });
        await loadMappingData();
        const updatedProgram = currentProgram(program.program_id);
        mappingState.dirtyOutcomes = false;
        mappingState.canSubmitVersion = updatedProgram.student_outcomes.length > 0;
        const summary = [
            updatedProgram.course_outcome_version == null ? 'Course outcomes: not configured' : `Course outcomes v${updatedProgram.course_outcome_version}`,
            updatedProgram.student_outcome_version == null ? 'Student outcomes: not configured' : `Student outcomes v${updatedProgram.student_outcome_version}`
        ].join(' · ');
        document.getElementById('programActionsMeta').textContent = summary;
        document.getElementById('studentOutcomesMeta').textContent = summary;
        document.getElementById('mappingVersionSummary').textContent = summary;
        document.getElementById('studentOutcomeActionDescription').textContent =
            `${updatedProgram.student_outcomes.length} saved Student Outcomes`;
        renderStudentOutcomeEditor(updatedProgram.student_outcomes, false);
        renderMappingTable(
            document.getElementById('courseOutcomeMapping'),
            updatedProgram.course_outcomes,
            mappingStudentOutcomeChoices(updatedProgram, mappingState.selectedPreviousVersionId),
            false
        );
        if (mappingDraft) restoreMappingDraft(mappingDraft);
        setMappingStatus('Student Outcomes saved.', false);
    } catch (error) {
        if (error.code === 'historical_outcome_locked') {
            try {
                await loadMappingData();
                const restoredProgram = currentProgram(program.program_id);
                mappingState.dirtyOutcomes = false;
                mappingState.canSubmitVersion = restoredProgram.student_outcomes.length > 0;
                const restoredSummary = [
                    restoredProgram.course_outcome_version == null
                        ? 'Course outcomes: not configured'
                        : `Course outcomes v${restoredProgram.course_outcome_version}`,
                    restoredProgram.student_outcome_version == null
                        ? 'Student outcomes: not configured'
                        : `Student outcomes v${restoredProgram.student_outcome_version}`
                ].join(' · ');
                document.getElementById('programActionsMeta').textContent = restoredSummary;
                document.getElementById('studentOutcomesMeta').textContent = restoredSummary;
                document.getElementById('mappingVersionSummary').textContent = restoredSummary;
                renderStudentOutcomeEditor(restoredProgram.student_outcomes, false);
                renderMappingTable(
                    document.getElementById('courseOutcomeMapping'),
                    restoredProgram.course_outcomes,
                    mappingStudentOutcomeChoices(restoredProgram, mappingState.selectedPreviousVersionId),
                    false
                );
                if (mappingDraft) restoreMappingDraft(mappingDraft);
                setMappingStatus(
                    'This Student Outcome is used by a previous-year mapping and cannot be changed in this file. ' +
                    'Your saved outcomes have been restored. To reuse an older outcome, select it in CLO-to-SO Mapping; ' +
                    'saving the mapping copies it into this version without changing previous-year records.',
                    true
                );
            } catch (reloadError) {
                setMappingStatus(
                    `Could not restore the saved Student Outcomes after the rejected change. ${reloadError.message}`,
                    true
                );
            }
        } else {
            setMappingStatus(error.message || 'Could not save Student Outcomes.', true);
        }
    } finally {
        mappingState.busy = false;
        setEditorBusy(false);
    }
}

async function saveProgramMapping() {
    const program = currentProgram(mappingState.currentProgramId);
    if (mappingState.pendingProposal) {
        setMappingStatus('Resolve the pending mapping request before editing the CLO-to-SO mapping.', true);
        return;
    }
    if (!program || mappingState.busy || !mappingState.dirtyMapping) return;
    if (program.course_outcome_id == null || program.student_outcome_id == null) {
        setMappingStatus('Both current Course Outcomes and Student Outcomes are required before mapping.', true);
        return;
    }

    const visibleMappings = new Map();
    document.querySelectorAll('#courseOutcomeMapping tr[data-co-id]').forEach(function (row) {
        visibleMappings.set(Number(row.getAttribute('data-co-id')), new Set(
            Array.from(row.querySelectorAll('input[type="checkbox"]:checked')).map(function (checkbox) {
                return Number(checkbox.getAttribute('data-so-id'));
            })
        ));
    });
    const mappings = mappingRowsForSave(
        program,
        visibleMappings,
        mappingState.selectedPreviousVersionId != null
    );
    const selectedPreviousVersionId = mappingState.selectedPreviousVersionId;
    mappingState.busy = true;
    setEditorBusy(true);
    setMappingStatus('', false);
    try {
        await mappingRequest('mapping_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                action: 'save_mapping',
                program_id: Number(program.program_id),
                course_outcome_version_id: Number(program.course_outcome_id),
                student_outcome_version_id: Number(program.student_outcome_id),
                mappings: mappings
            })
        });
        await loadMappingData();
        const updatedProgram = currentProgram(program.program_id);
        mappingState.dirtyMapping = false;
        mappingState.canSubmitVersion = updatedProgram.student_outcomes.length > 0;
        mappingState.selectedPreviousVersionId = null;
        document.getElementById('mappingPreviousVersion').value = '';
        document.getElementById('studentOutcomeActionDescription').textContent =
            `${updatedProgram.student_outcomes.length} saved Student Outcomes`;
        renderStudentOutcomeEditor(updatedProgram.student_outcomes, false);
        renderMappingTable(
            document.getElementById('courseOutcomeMapping'),
            updatedProgram.course_outcomes,
            mappingStudentOutcomeChoices(updatedProgram, null),
            false
        );
        document.getElementById('programActionsMeta').textContent = [
            updatedProgram.course_outcome_version == null ? 'Course outcomes: not configured' : `Course outcomes v${updatedProgram.course_outcome_version}`,
            updatedProgram.student_outcome_version == null ? 'Student outcomes: not configured' : `Student outcomes v${updatedProgram.student_outcome_version}`
        ].join(' · ');
        setMappingStatus(
            selectedPreviousVersionId == null
                ? 'CLO-to-SO mapping saved.'
                : 'Mapping saved. Selected previous outcomes were copied into the current version; their mapping is now shown with the current Student Outcomes.',
            false
        );
    } catch (error) {
        setMappingStatus(error.message || 'Could not save the mapping.', true);
    } finally {
        mappingState.busy = false;
        setEditorBusy(false);
    }
}

async function submitMappingVersion() {
    const program = currentProgram(mappingState.currentProgramId);
    if (mappingState.pendingProposal) {
        setMappingStatus('Resolve the pending mapping request before submitting this version.', true);
        return;
    }
    if (!program || mappingState.busy || mappingState.dirtyOutcomes || mappingState.dirtyMapping) return;
    if (!window.confirm('Submit this version? It will move to Previous Years and become read-only.')) return;

    mappingState.busy = true;
    setEditorBusy(true);
    setMappingStatus('', false);
    try {
        await mappingRequest('mapping_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                action: 'submit_file',
                program_id: Number(program.program_id),
                version_id: Number(program.student_outcome_id)
            })
        });
        await loadMappingData();
        showStage('stageTwoView');
        setMappingStatus('Version submitted and moved to Previous Years.', false);
    } catch (error) {
        setMappingStatus(error.message || 'Could not submit this version.', true);
    } finally {
        mappingState.busy = false;
    }
}

async function createNextMappingVersion() {
    const program = currentProgram(mappingState.currentProgramId);
    if (mappingState.pendingProposal) {
        setMappingStatus('Resolve the pending mapping request before creating another mapping version.', true);
        return;
    }
    if (!program || mappingState.busy || mappingState.readOnly) return;

    const hasUnsavedChanges = mappingState.dirtyOutcomes || mappingState.dirtyMapping;
    const confirmation = 'Create a new editable version? The saved version will move to Previous Years and its saved Student Outcomes and mapping will be copied into the new version.'
        + (hasUnsavedChanges ? ' Unsaved changes in this editor will be discarded.' : '');
    if (!window.confirm(confirmation)) return;

    mappingState.busy = true;
    setEditorBusy(true);
    setMappingStatus('', false);
    try {
        await mappingRequest('mapping_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                action: 'submit_file',
                program_id: Number(program.program_id),
                version_id: Number(program.student_outcome_id)
            })
        });
        mappingState.dirtyOutcomes = false;
        mappingState.dirtyMapping = false;
        await mappingRequest('mapping_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                action: 'create_file',
                program_id: Number(program.program_id)
            })
        });
        await loadMappingData();
        mappingState.editorBackStage = 'stageTwoView';
        await openCurrentMapping(program.program_id);
        await openCloMapping();
        setMappingStatus(
            'New version created. Choose the Student Outcomes for each Course Learning Outcome, then select SAVE MAPPING.',
            false
        );
    } catch (error) {
        let message = error.message || 'Could not create the next version.';
        try {
            await loadMappingData();
            const refreshedProgram = currentProgram(program.program_id);
            if (refreshedProgram && refreshedProgram.student_outcome_id != null) {
                renderCurrentEditor(refreshedProgram);
            } else {
                showStage('stageTwoView');
            }
        } catch (reloadError) {
            message += ` The program state could not be refreshed: ${reloadError.message}`;
        }
        setMappingStatus(message, true);
    } finally {
        mappingState.busy = false;
        setEditorBusy(false);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('openMappingButton').addEventListener('click', function () {
        showStage('stageTwoView');
    });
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
    document.getElementById('programActionsBack').addEventListener('click', leaveProgramActions);
    document.getElementById('studentOutcomesBack').addEventListener('click', returnToProgramActions);
    document.getElementById('mappingEditorBack').addEventListener('click', returnToProgramActions);
    document.getElementById('manageStudentOutcomesButton').addEventListener('click', openStudentOutcomes);
    document.getElementById('openCloMappingButton').addEventListener('click', openCloMapping);
    document.getElementById('addStudentOutcomeButton').addEventListener('click', addStudentOutcome);
    document.getElementById('saveStudentOutcomesButton').addEventListener('click', saveStudentOutcomes);
    document.getElementById('saveMappingButton').addEventListener('click', saveProgramMapping);
    document.getElementById('submitMappingVersionButton').addEventListener('click', submitMappingVersion);
    document.querySelectorAll('[data-create-next-version]').forEach(function (button) {
        button.addEventListener('click', createNextMappingVersion);
    });
    document.getElementById('mappingPreviousVersion').addEventListener('change', function (event) {
        const nextVersionId = event.target.value ? Number(event.target.value) : null;
        if (mappingState.dirtyMapping) {
            if (!window.confirm('Changing the previous Student Outcome version will discard unsaved mapping selections. Continue?')) {
                event.target.value = mappingState.selectedPreviousVersionId == null
                    ? ''
                    : String(mappingState.selectedPreviousVersionId);
                return;
            }
            mappingState.dirtyMapping = false;
        }
        mappingState.selectedPreviousVersionId = nextVersionId;
        const program = currentProgram(mappingState.currentProgramId);
        if (program) {
            renderMappingTable(
                document.getElementById('courseOutcomeMapping'),
                program.course_outcomes,
                mappingStudentOutcomeChoices(program, nextVersionId),
                false
            );
        }
        setEditorBusy(false);
        setMappingStatus('', false);
    });

    document.getElementById('studentOutcomeEditor').addEventListener('input', function (event) {
        if (event.target.matches('textarea')) {
            mappingState.dirtyOutcomes = true;
            setEditorBusy(false);
        }
    });
    document.getElementById('studentOutcomeEditor').addEventListener('click', function (event) {
        const button = event.target.closest('.so-remove-button');
        if (!button) return;
        button.closest('[data-so-row]').remove();
        const rows = Array.from(document.querySelectorAll('#studentOutcomeEditor [data-so-row]'));
        rows.forEach(function (row, index) {
            row.querySelector('label').childNodes[0].textContent = `SO${index + 1}`;
            row.querySelector('textarea').setAttribute('aria-label', `Student Outcome ${index + 1}`);
            row.querySelector('.so-remove-button').setAttribute('aria-label', `Remove Student Outcome ${index + 1}`);
        });
        if (rows.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'mapping-empty-state';
            empty.textContent = 'No Student Outcomes have been entered for this version. Add them here to create the SO columns for mapping.';
            document.getElementById('studentOutcomeEditor').insertBefore(
                empty,
                document.getElementById('studentOutcomeEditor').querySelector('.so-editor-list')
            );
        }
        mappingState.dirtyOutcomes = true;
        setEditorBusy(false);
    });
    document.getElementById('courseOutcomeMapping').addEventListener('change', function (event) {
        if (event.target.matches('input[type="checkbox"]')) {
            mappingState.dirtyMapping = true;
            setEditorBusy(false);
        }
    });
    window.addEventListener('beforeunload', function (event) {
        if (!mappingState.dirtyOutcomes && !mappingState.dirtyMapping) return;
        event.preventDefault();
        event.returnValue = '';
    });

    loadMappingData().catch(function (error) {
        setMappingStatus(error.message || 'Could not load assigned programs.', true);
        document.getElementById('mappingProgramCards').innerHTML =
            '<p class="mapping-empty-state">Could not load assigned programs.</p>';
        showStage('stageTwoView');
    });
});

document.addEventListener('DOMContentLoaded', async () => {
    const internsTbody = document.getElementById('programInternsTbody');
    const partnersTbody = document.getElementById('programPartnersTbody');
    const officersTbody = document.getElementById('programOfficersTbody');
    if (!internsTbody || !partnersTbody || !officersTbody) return;

    function renderMessage(tbody, columnCount, message) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = columnCount;
        cell.textContent = message;
        row.appendChild(cell);
        tbody.replaceChildren(row);
    }

    function addCell(row, value) {
        const cell = document.createElement('td');
        cell.textContent = value == null || value === '' ? '—' : String(value);
        row.appendChild(cell);
        return cell;
    }

    function addViewButton(row) {
        const cell = document.createElement('td');
        const button = document.createElement('button');
        button.className = 'view-info-btn';
        button.textContent = 'View Info';
        button.style.cssText = 'background:#e3f2fd;border:1px solid #bbdefb;padding:5px 10px;border-radius:4px;color:#1e88e5;cursor:pointer;font-weight:500;';
        cell.appendChild(button);
        row.appendChild(cell);
    }

    function setRowInfo(row, details) {
        Object.entries(details).forEach(([key, value]) => {
            row.dataset[key] = value == null ? '' : String(value);
        });
    }

    function renderInterns(interns, hasPrograms) {
        if (!interns.length) {
            renderMessage(
                internsTbody,
                6,
                hasPrograms
                    ? 'No interns are assigned to your program(s).'
                    : 'No programs are assigned to this account.'
            );
            return;
        }

        internsTbody.replaceChildren();
        interns.forEach(intern => {
            const row = document.createElement('tr');
            const name = `${intern.user_first_name || ''} ${intern.user_last_name || ''}`.trim();
            const statusText = intern.intern_status || 'Unlisted';

            addCell(row, name);
            addCell(row, intern.company_name);
            addCell(row, intern.program_name);
            addCell(row, intern.user_email);
            const statusCell = addCell(row, statusText);
            statusCell.style.fontWeight = 'bold';
            const status = statusText.toLowerCase();
            if (['active', 'deployed'].includes(status)) {
                statusCell.style.color = '#27bda1';
            } else if (status === 'waiting') {
                statusCell.style.color = '#2e96ff';
            } else if (status === 'undeployed') {
                statusCell.style.color = '#ff8a8a';
            }

            setRowInfo(row, {
                name,
                company: intern.company_name,
                department: intern.program_name,
                role: 'Student Intern',
                status: statusText,
                supervisor: intern.supervisor_name
            });
            addViewButton(row);
            internsTbody.appendChild(row);
        });
    }

    function renderIndustryPartners(partners) {
        if (!partners.length) {
            renderMessage(partnersTbody, 5, 'No industry partners are assigned to your interns yet.');
            return;
        }

        partnersTbody.replaceChildren();
        partners.forEach(partner => {
            const name = `${partner.user_first_name || ''} ${partner.user_last_name || ''}`.trim();
            const row = document.createElement('tr');
            row.className = 'partner-row';
            row.title = 'Click to view company details';
            row.style.cursor = 'pointer';

            addCell(row, name);
            addCell(row, partner.company_name);
            addCell(row, partner.department_name);
            addCell(row, partner.user_email);
            setRowInfo(row, {
                name,
                company: partner.company_name,
                department: partner.department_name,
                role: partner.supervisor_jobrole || 'Industry Partner',
                status: partner.partnership_status || 'Not specified',
                supervisor: ''
            });
            addViewButton(row);

            const detailsRow = document.createElement('tr');
            detailsRow.className = 'partner-details';
            detailsRow.style.display = 'none';
            const detailsCell = document.createElement('td');
            detailsCell.colSpan = 5;
            detailsCell.style.cssText = 'background-color:#f9fafc;padding:20px;border-bottom:2px solid #eaeaea;';

            const details = document.createElement('div');
            details.style.cssText = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;line-height:1.6;font-size:13px;color:#555;';
            [
                ['Company', partner.company_name],
                ['Company address', partner.company_address],
                ['Company email', partner.company_email],
                ['Website', partner.company_website],
                ['Partnership status', partner.partnership_status],
                ['Supervisor role', partner.supervisor_jobrole]
            ].forEach(([label, value]) => {
                const item = document.createElement('div');
                const strong = document.createElement('strong');
                strong.textContent = `${label}: `;
                item.append(strong, document.createTextNode(value || 'Not provided'));
                details.appendChild(item);
            });

            detailsCell.appendChild(details);
            detailsRow.appendChild(detailsCell);
            partnersTbody.append(row, detailsRow);
        });
    }

    function renderOfficers(officers) {
        if (!officers.length) {
            renderMessage(officersTbody, 4, 'No internship officers are assigned to your program(s).');
            return;
        }

        officersTbody.replaceChildren();
        officers.forEach(officer => {
            const row = document.createElement('tr');
            const name = `${officer.user_first_name || ''} ${officer.user_last_name || ''}`.trim();
            addCell(row, name);
            addCell(row, officer.intern_count);
            addCell(row, officer.user_email);
            setRowInfo(row, {
                name,
                department: officer.school_name,
                role: 'Internship Officer',
                status: 'Active'
            });
            addViewButton(row);
            officersTbody.appendChild(row);
        });
    }

    partnersTbody.addEventListener('click', event => {
        const row = event.target.closest('tr.partner-row');
        if (!row || event.target.closest('.view-info-btn')) return;

        const detailsRow = row.nextElementSibling;
        if (!detailsRow || !detailsRow.classList.contains('partner-details')) return;
        const isOpen = detailsRow.style.display !== 'none';
        detailsRow.style.display = isOpen ? 'none' : 'table-row';
        row.style.backgroundColor = isOpen ? '' : '#f4f6f9';
    });

    let isLoading = false;
    let hasFinishedInitialLoad = false;

    async function loadMasterList() {
        if (isLoading) return;
        isLoading = true;
        try {
            const response = await fetch('master_list_api.php', { cache: 'no-store' });
            if (response.status === 403) {
                window.location.replace('../login/login.php');
                return;
            }

            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Could not load the master list.');
            }
            if (!Array.isArray(result.programs)
                || !Array.isArray(result.interns)
                || !Array.isArray(result.industry_partners)
                || !Array.isArray(result.officers)) {
                throw new Error('The master list response was incomplete.');
            }

            renderInterns(result.interns, result.programs.length > 0);
            renderIndustryPartners(result.industry_partners);
            renderOfficers(result.officers);

            const searchInput = document.querySelector('.search-input');
            if (searchInput) searchInput.dispatchEvent(new Event('input', { bubbles: true }));
        } catch (error) {
            console.error('Could not load program master list:', error);
            const message = error.message || 'Could not load the master list.';
            renderMessage(internsTbody, 6, message);
            renderMessage(partnersTbody, 5, message);
            renderMessage(officersTbody, 4, message);
        } finally {
            isLoading = false;
            hasFinishedInitialLoad = true;
        }
    }

    loadMasterList();
    window.addEventListener('focus', () => {
        if (hasFinishedInitialLoad) loadMasterList();
    });
});

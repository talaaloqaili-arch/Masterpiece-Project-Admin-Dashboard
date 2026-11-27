document.addEventListener('DOMContentLoaded', () => {
    const manager = document.getElementById('reportManager');
    if (!manager) return;

    const api = window.SkillBridgeAdminApi;
    const apiUrl = manager.dataset.apiUrl;
    const statusFilter = document.getElementById('reportStatusFilter');
    const list = document.getElementById('reportsList');
    const count = document.getElementById('reportsCount');
    const pagination = document.getElementById('reportsPagination');
    const message = document.getElementById('reportsMessage');
    let currentPage = 1;

    function element(tag, text, className = '') {
        const node = document.createElement(tag);
        if (text !== null) node.textContent = text;
        if (className) node.className = className;
        return node;
    }

    function display(reports) {
        list.replaceChildren();
        if (!reports.length) {
            list.appendChild(element('p', `No ${statusFilter.value} reports. Nothing needs your attention here.`, 'mu'));
            return;
        }

        reports.forEach((report) => {
            const panel = element('article', null, 'panel mb');
            const header = element('div', null, 'panel-head');
            const title = element('h3', null);
            const icon = element('i', null, 'fa-solid fa-flag');
            title.append(icon, document.createTextNode(` ${report.reason} — ${report.reportable_type} #${report.reportable_id}`));
            const badge = element('span', report.status, api.badgeClass(report.status));
            header.append(title, badge);
            panel.appendChild(header);

            panel.appendChild(element(
                'p',
                `Reported by ${report.reporter?.name || 'Unknown user'} · ${report.created_at ? new Date(report.created_at).toLocaleString() : ''}`,
                'small mu mb',
            ));
            if (report.description) panel.appendChild(element('p', report.description, 'small break mb'));
            panel.appendChild(element(
                'div',
                report.target?.description || 'The reported content has already been deleted.',
                'wants mb break',
            ));

            const form = element('form', null, 'cluster');
            form.dataset.reportId = report.id;
            const statusLabel = element('label', 'Status', 'sr-only');
            statusLabel.htmlFor = `report-status-${report.id}`;
            const status = element('select', null, 'inp');
            status.id = statusLabel.htmlFor;
            status.name = 'status';
            ['pending', 'reviewed', 'resolved', 'dismissed'].forEach((value) => {
                const option = element('option', value.charAt(0).toUpperCase() + value.slice(1));
                option.value = value;
                option.selected = report.status === value;
                status.appendChild(option);
            });
            form.append(statusLabel, status);

            if (report.target) {
                const suspendLabel = element('label', null, 'check small');
                const suspend = document.createElement('input');
                suspend.type = 'checkbox';
                suspend.name = 'suspend';
                suspend.value = '1';
                suspendLabel.append(suspend, document.createTextNode(' Suspend the content owner'));
                form.appendChild(suspendLabel);
            }

            const save = element('button', 'Save', 'b by sm');
            save.type = 'submit';
            form.appendChild(save);
            panel.appendChild(form);
            list.appendChild(panel);
        });
    }

    function renderPagination(meta) {
        pagination.replaceChildren();
        if (meta.last_page <= 1) return;
        const summary = element('span', `Page ${meta.current_page} of ${meta.last_page}`, 'small mu');
        pagination.appendChild(summary);
        [
            ['Previous', meta.current_page - 1, meta.current_page <= 1],
            ['Next', meta.current_page + 1, meta.current_page >= meta.last_page],
        ].forEach(([label, page, disabled]) => {
            const button = element('button', label, 'b sm');
            button.type = 'button';
            button.disabled = disabled;
            button.addEventListener('click', () => load(page));
            pagination.appendChild(button);
        });
    }

    async function load(page = 1) {
        list.innerHTML = '<div class="panel">Loading reports…</div>';
        const params = new URLSearchParams({ status: statusFilter.value, page: String(page), per_page: '15' });
        try {
            const result = await api.request(`${apiUrl}?${params}`);
            if (page > result.meta.last_page && result.meta.last_page > 0) {
                await load(result.meta.last_page);
                return;
            }
            display(result.data);
            renderPagination(result.meta);
            count.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'report' : 'reports'}`;
            currentPage = result.meta.current_page;
            api.showMessage(message, '');
        } catch (error) {
            list.replaceChildren(element('div', 'Reports could not be loaded.', 'panel'));
            renderPagination({ last_page: 1 });
            api.showMessage(message, error.message, true);
        }
    }

    statusFilter.addEventListener('change', () => load(1));
    list.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.reportId) return;
        event.preventDefault();
        const status = form.elements.status.value;
        const suspend = form.elements.suspend?.checked || false;
        try {
            const result = await api.request(`${apiUrl}/${form.dataset.reportId}`, {
                method: 'PATCH',
                body: JSON.stringify({ status, suspend }),
            });
            await load(currentPage);
            api.showMessage(message, result.message);
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });

    load(currentPage);
});

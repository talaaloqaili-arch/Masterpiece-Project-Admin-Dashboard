document.addEventListener('DOMContentLoaded', async () => {
    const dashboard = document.getElementById('adminDashboard');
    if (!dashboard) return;

    const api = window.SkillBridgeAdminApi;
    const message = document.getElementById('dashboardMessage');

    function element(tag, text, className = '') {
        const node = document.createElement(tag);
        if (text !== null) node.textContent = text;
        if (className) node.className = className;
        return node;
    }

    function updateStats(stats) {
        document.querySelectorAll('[data-stat-key]').forEach((stat) => {
            const key = stat.dataset.statKey;
            const value = stat.querySelector('b');
            const label = stat.querySelector('span');
            if (value && Object.prototype.hasOwnProperty.call(stats, key)) {
                value.textContent = stats[key];
            }
            if (label && stat.dataset.statActiveKey) {
                label.textContent = `${stat.dataset.statLabel} (${stats[stat.dataset.statActiveKey]} active)`;
            }
            if (label && stat.dataset.statAverageKey) {
                label.textContent = `${stat.dataset.statLabel} (avg ${stats[stat.dataset.statAverageKey] || '—'})`;
            }
        });
    }

    function updateStatuses(statuses) {
        const container = document.getElementById('dashboardStatuses');
        container.replaceChildren();
        const max = Math.max(1, ...Object.values(statuses));

        Object.entries(statuses).forEach(([status, total]) => {
            const row = element('div', null, 'bar-row');
            const name = element('span', status, 'strong');
            name.style.textTransform = 'capitalize';
            const track = element('div', null, 'bar-track');
            track.setAttribute('role', 'img');
            track.setAttribute('aria-label', `${status}: ${total}`);
            const fill = element('div', null, 'bar-fill');
            fill.style.width = `${Math.round(total / max * 100)}%`;
            track.appendChild(fill);
            const count = element('span', String(total), 'strong');
            count.style.textAlign = 'right';
            row.append(name, track, count);
            container.appendChild(row);
        });
    }

    function updateTopSkills(skills) {
        const container = document.getElementById('dashboardTopSkills');
        container.replaceChildren();
        if (!skills.length) {
            container.appendChild(element('p', 'No skills yet.', 'mu small'));
            return;
        }
        skills.forEach((skill) => {
            const row = element('div', null, 'list-item');
            const name = element('div', null, 'grow');
            name.appendChild(element('b', skill.name));
            row.append(name, element('span', `${skill.listings_count} ${skill.listings_count === 1 ? 'listing' : 'listings'}`, 'badge badge-yellow'));
            container.appendChild(row);
        });
    }

    function updateUsers(users) {
        const container = document.getElementById('dashboardUsers');
        container.replaceChildren();
        if (!users.length) {
            container.appendChild(element('p', 'No members yet.', 'mu small'));
            return;
        }
        users.forEach((user) => {
            const row = element('div', null, 'list-item');
            const details = element('div', null, 'grow');
            details.append(
                element('b', user.name, 'truncate'),
                element('small', `${user.email} · ${new Date(user.created_at).toLocaleDateString()}`, 'truncate'),
            );
            row.append(details, element('span', user.role, api.badgeClass(user.role)));
            container.appendChild(row);
        });
    }

    function updateExchanges(exchanges) {
        const container = document.getElementById('dashboardExchanges');
        container.replaceChildren();
        if (!exchanges.length) {
            container.appendChild(element('p', 'No exchanges yet.', 'mu small'));
            return;
        }
        exchanges.forEach((exchange) => {
            const row = element('div', null, 'list-item');
            const details = element('div', null, 'grow');
            details.append(
                element('b', exchange.listing || 'Listing unavailable', 'truncate'),
                element('small', `${exchange.requester || 'Unknown'} → ${exchange.recipient || 'Unknown'}`),
            );
            row.append(details, element('span', exchange.status, api.badgeClass(exchange.status)));
            container.appendChild(row);
        });
    }

    try {
        const result = await api.request(dashboard.dataset.apiUrl);
        const data = result.data;
        updateStats(data.stats);
        updateStatuses(data.by_status);
        updateTopSkills(data.top_skills);
        updateUsers(data.latest_users);
        updateExchanges(data.latest_exchanges);
        api.showMessage(message, '');
    } catch (error) {
        api.showMessage(message, error.message, true);
    }
});

window.SkillBridgeAdminApi = {//حتى تستطيع الملفات الاخرى الوصول له obj
    badgeClass(status) {
        const colors = {
            pending: 'yellow',
            scheduled: 'yellow',
            learning: 'yellow',
            active: 'green',
            approved: 'green',
            completed: 'green',
            resolved: 'green',
            offer: 'green',
            expert: 'green',
            advanced: 'green',
            rejected: 'red',
            cancelled: 'red',
            suspended: 'red',
            request: 'blue',
            reviewed: 'blue',
            admin: 'blue',
            intermediate: 'blue',
        };
        return `badge badge-${colors[status] || 'gray'}`;
    },

    async request(url, options = {}) {
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        if (csrfToken) headers.set('X-CSRF-TOKEN', csrfToken);
        if (options.body) headers.set('Content-Type', 'application/json');

        const response = await fetch(url, {
            ...options,
            headers,
            credentials: 'same-origin',
        });

        let body = null;
        if (response.status !== 204) {
            const text = await response.text();
            if (text) {
                try {
                    body = JSON.parse(text);
                } catch {
                    throw new Error('The server returned an invalid response.');
                }
            }
        }

        if (!response.ok) {
            const validationErrors = body?.errors ? Object.values(body.errors).flat().join(' ') : '';
            throw new Error(validationErrors || body?.message || `Request failed (${response.status}).`);
        }

        return body;
    },

    showMessage(element, text, isError = false) {
        const visible = Boolean(text);
        element.textContent = text;
        element.hidden = !visible;
        element.classList.toggle('flash-error', visible && isError);
        element.classList.toggle('flash-success', visible && !isError);
    },
};

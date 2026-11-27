document.addEventListener('DOMContentLoaded', async () => {
    const manager = document.getElementById('settingsManager');
    if (!manager) return;

    const api = window.SkillBridgeAdminApi;
    const form = document.getElementById('settingsForm');
    const message = document.getElementById('settingsMessage');
    const apiUrl = manager.dataset.apiUrl;

    function fill(settings) {
        form.elements.site_name.value = settings.site_name;
        form.elements.tagline.value = settings.tagline;
        form.elements.contact_email.value = settings.contact_email;
        form.elements.max_active_listings.value = settings.max_active_listings;
        form.elements.announcement.value = settings.announcement;
        form.querySelector('input[type="checkbox"][name="allow_registration"]').checked = Boolean(settings.allow_registration);
    }

    try {
        const result = await api.request(apiUrl);
        fill(result.data);
    } catch (error) {
        api.showMessage(message, error.message, true);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = {
            site_name: form.elements.site_name.value.trim(),
            tagline: form.elements.tagline.value.trim(),
            contact_email: form.elements.contact_email.value.trim(),
            allow_registration: form.querySelector('input[type="checkbox"][name="allow_registration"]').checked,
            max_active_listings: Number(form.elements.max_active_listings.value),
            announcement: form.elements.announcement.value.trim(),
        };

        try {
            const result = await api.request(apiUrl, {
                method: 'PUT',
                body: JSON.stringify(data),
            });
            fill(result.data);
            api.showMessage(message, result.message);
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });
});

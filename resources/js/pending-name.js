/**
 * Simpan nama lengkap di halaman Pending Approval tanpa reload penuh.
 * Form tetap bisa dipakai tanpa JavaScript (POST + redirect biasa).
 */
const form = document.querySelector('[data-pending-name-form]');

if (form) {
    const status = document.getElementById('pending-name-status');
    const errorBox = document.getElementById('pending-name-error');
    const nameHeading = document.querySelector('.pending-name');
    const button = form.querySelector('button[type="submit"]');
    const label = button?.querySelector('.lab');
    const originalLabel = label?.textContent ?? '';
    const savingLabel = form.dataset.savingLabel || 'Saving...';
    const errorText = form.dataset.errorText || 'Failed to save changes. Please try again.';

    const showError = (message) => {
        if (!errorBox) return;
        errorBox.innerHTML = '';
        if (!message) return;

        const paragraph = document.createElement('p');
        paragraph.className = 'msg';
        paragraph.textContent = message;
        errorBox.appendChild(paragraph);
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        showError('');
        if (status) status.hidden = true;

        if (button) button.disabled = true;
        if (label) label.textContent = savingLabel;
        form.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]')?.value ?? '',
                },
                body: new FormData(form),
                credentials: 'same-origin',
            });

            if (response.redirected) {
                window.location.href = response.url;
                return;
            }

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const message = data?.errors?.name?.[0] ?? data?.message ?? errorText;
                throw new Error(message);
            }

            if (status && data.message) {
                status.textContent = data.message;
                status.hidden = false;
            }

            if (nameHeading && data.name) {
                nameHeading.textContent = data.name;
            }
        } catch (error) {
            showError(error?.message || errorText);
        } finally {
            if (button) button.disabled = false;
            if (label) label.textContent = originalLabel;
            form.removeAttribute('aria-busy');
        }
    });
}

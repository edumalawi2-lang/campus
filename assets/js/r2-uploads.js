document.querySelectorAll('form[data-r2-upload]').forEach((form) => {
    const fileInput = form.querySelector('input[type="file"]');
    const tokenInput = form.querySelector('input[data-upload-token]');
    const csrfInput = form.querySelector('input[name="csrf_token"]');
    const status = form.querySelector('[data-upload-status]');

    if (!fileInput || !tokenInput || !csrfInput || !status) {
        return;
    }

    form.addEventListener('submit', (event) => {
        if (form.dataset.r2Submitting === 'true') {
            return;
        }

        const file = fileInput.files && fileInput.files[0];
        if (!file) {
            return;
        }

        event.preventDefault();
        tokenInput.value = '';
        status.textContent = 'Uploading image securely…';

        (async () => {
            const requestBody = new URLSearchParams({
                csrf_token: csrfInput.value,
                purpose: form.dataset.uploadPurpose || '',
                mime_type: file.type,
                size: String(file.size),
            });
            const response = await fetch(form.dataset.uploadEndpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body: requestBody,
                credentials: 'same-origin',
            });
            const upload = await response.json();
            if (!response.ok) {
                throw new Error(upload.error || 'Could not start the image upload.');
            }

            const putResponse = await fetch(upload.url, {
                method: 'PUT',
                headers: upload.headers,
                body: file,
            });
            if (!putResponse.ok) {
                throw new Error('The image could not be uploaded. Check the storage CORS settings and try again.');
            }

            tokenInput.value = upload.token;
            fileInput.disabled = true;
            status.textContent = 'Image uploaded. Saving…';
            form.dataset.r2Submitting = 'true';
            form.requestSubmit();
        })().catch((error) => {
            status.textContent = error instanceof Error ? error.message : 'The image upload failed. Please try again.';
        });
    });
});

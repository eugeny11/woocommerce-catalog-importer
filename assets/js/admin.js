
(() => {
    'use strict';

    const form = document.getElementById('nwp-ci-form');

    if (!form) return;

    const fileInput = document.getElementById('nwp-ci-file');
    const mode = document.getElementById('nwp-ci-mode');
    const fileStatus = document.getElementById('nwp-ci-file-status');
    const modeHint = document.getElementById('nwp-ci-mode-hint');
    const submitStatus = document.getElementById('nwp-ci-submit-status');
    const submit = form.querySelector('[type="submit"]');

    const maxFileSize = 2 * 1024 * 1024;

    let submitting = false;

    function validateFile() {
        const file = fileInput.files[0];

        let error = '';

        if (file && !/\.csv$/i.test(file.name)) {
            error = 'Please select a CSV file.';
        } else if (
            file &&
            (file.size === 0 || file.size > maxFileSize)
        ) {
            error = 'The file must be non-empty and no larger than 2 MiB.';
        }

        fileInput.setCustomValidity(error);

        fileStatus.textContent = error || (file
            ? `${file.name} — ${(file.size / 1024).toFixed(1)} KiB`
            : 'Maximum file size: 2 MiB.');

        fileStatus.classList.toggle(
            'nwp-ci-file-error',
            Boolean(error)
        );

        return !error;
    }

    function updateMode() {
        const isImport = mode.value === 'import';

        modeHint.textContent = isImport
            ? 'Import mode writes changes to the database. New products are created as drafts.'
            : 'Preview validates the catalog without saving products.';

        modeHint.classList.toggle(
            'nwp-ci-warning',
            isImport
        );
    }

    fileInput.addEventListener('change', validateFile);
    mode.addEventListener('change', updateMode);

    form.addEventListener('submit', (event) => {
        if (submitting || !validateFile()) {
            event.preventDefault();

            if (!submitting) fileInput.reportValidity();

            return;
        }

        if (
            mode.value === 'import' &&
            !window.confirm('Apply catalog changes to the database?')
        ) {
            event.preventDefault();
            return;
        }

        submitting = true;
        submit.disabled = true;

        form.setAttribute('aria-busy', 'true');

        submitStatus.textContent =
            'Processing CSV. Please do not close this page.';
    });

    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;

        form.removeAttribute('aria-busy');

        submitStatus.textContent = '';

        validateFile();
        updateMode();
    });

    validateFile();
    updateMode();
})();

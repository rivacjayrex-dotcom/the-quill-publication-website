@if (session('status'))
    <dialog
        class="action-success-dialog"
        id="action-success-dialog"
        aria-labelledby="action-success-title"
        aria-describedby="action-success-message"
    >
        <div class="action-success-card">
            <button class="action-success-close" type="button" aria-label="Close notification" data-action-success-close>&times;</button>
            <span class="action-success-icon" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none">
                    <circle cx="24" cy="24" r="22" />
                    <path d="m14 24 7 7 14-15" />
                </svg>
            </span>
            <span class="action-success-eyebrow">THE QUILL · NEWSROOM</span>
            <h2 id="action-success-title">Action completed</h2>
            <p id="action-success-message">{{ session('status') }}</p>
            <button class="action-success-button" type="button" data-action-success-close>Continue</button>
            <span class="action-success-progress" aria-hidden="true"><span></span></span>
        </div>
    </dialog>
@endif

<dialog
    class="action-confirm-dialog"
    id="action-confirm-dialog"
    aria-labelledby="action-confirm-title"
    aria-describedby="action-confirm-message"
>
    <div class="action-confirm-card">
        <button class="action-success-close" type="button" aria-label="Close confirmation" data-action-confirm-cancel>&times;</button>
        <span class="action-confirm-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none">
                <path d="M24 5 45 42H3L24 5Z" />
                <path d="M24 18v11M24 35h.01" />
            </svg>
        </span>
        <span class="action-success-eyebrow">PLEASE CONFIRM</span>
        <h2 id="action-confirm-title">Are you sure?</h2>
        <p id="action-confirm-message"></p>
        <div class="action-confirm-actions">
            <button class="action-confirm-cancel" type="button" data-action-confirm-cancel>No, go back</button>
            <button class="action-confirm-submit" type="button" data-action-confirm-submit>Yes, continue</button>
        </div>
    </div>
</dialog>

@push('scripts')
    <script>
        (() => {
            const successDialog = document.getElementById('action-success-dialog');
            const confirmDialog = document.getElementById('action-confirm-dialog');
            const dismissDialog = (dialog) => {
                if (typeof dialog.close === 'function') {
                    dialog.close();
                } else {
                    dialog.removeAttribute('open');
                }
            };

            if (successDialog) {
                const autoCloseDelay = 6000;
                let remainingDelay = autoCloseDelay;
                let timer;
                let timerStartedAt;
                let pointerInside = false;
                let focusInside = false;

                if (typeof successDialog.showModal === 'function') {
                    successDialog.showModal();
                } else {
                    successDialog.setAttribute('open', '');
                }

                const startAutoClose = () => {
                    if (timer || remainingDelay <= 0) {
                        return;
                    }

                    timerStartedAt = Date.now();
                    timer = window.setTimeout(() => dismissDialog(successDialog), remainingDelay);
                    successDialog.classList.remove('is-paused');
                };
                const pauseAutoClose = () => {
                    if (!timer) {
                        return;
                    }

                    window.clearTimeout(timer);
                    timer = undefined;
                    remainingDelay = Math.max(0, remainingDelay - (Date.now() - timerStartedAt));
                    successDialog.classList.add('is-paused');

                    if (remainingDelay === 0) {
                        dismissDialog(successDialog);
                    }
                };

                successDialog.querySelectorAll('[data-action-success-close]').forEach((button) => {
                    button.addEventListener('click', () => dismissDialog(successDialog));
                });
                successDialog.addEventListener('pointerenter', () => {
                    pointerInside = true;
                    pauseAutoClose();
                });
                successDialog.addEventListener('pointerleave', () => {
                    pointerInside = false;
                    if (!focusInside) {
                        startAutoClose();
                    }
                });
                successDialog.addEventListener('focusin', () => {
                    focusInside = true;
                    pauseAutoClose();
                });
                successDialog.addEventListener('focusout', (event) => {
                    if (!successDialog.contains(event.relatedTarget)) {
                        focusInside = false;
                        if (!pointerInside) {
                            startAutoClose();
                        }
                    }
                });
                successDialog.addEventListener('click', (event) => {
                    if (event.target === successDialog) {
                        dismissDialog(successDialog);
                    }
                });
                successDialog.addEventListener('close', () => window.clearTimeout(timer));
                startAutoClose();
            }

            if (confirmDialog) {
                const confirmTitle = document.getElementById('action-confirm-title');
                const confirmMessage = document.getElementById('action-confirm-message');
                const confirmSubmit = confirmDialog.querySelector('[data-action-confirm-submit]');
                let pendingForm = null;

                const closeConfirmation = () => dismissDialog(confirmDialog);
                confirmDialog.querySelectorAll('[data-action-confirm-cancel]').forEach((button) => {
                    button.addEventListener('click', closeConfirmation);
                });
                confirmDialog.addEventListener('close', () => {
                    pendingForm = null;
                });
                confirmDialog.addEventListener('click', (event) => {
                    if (event.target === confirmDialog) {
                        closeConfirmation();
                    }
                });

                document.addEventListener('submit', (event) => {
                    const form = event.target;
                    if (!(form instanceof HTMLFormElement) || !form.matches('form[data-confirm-message]')) {
                        return;
                    }

                    if (form.dataset.confirmed === 'true') {
                        delete form.dataset.confirmed;
                        return;
                    }

                    event.preventDefault();
                    pendingForm = form;
                    confirmTitle.textContent = form.dataset.confirmTitle || 'Are you sure?';
                    confirmMessage.textContent = form.dataset.confirmMessage || 'This action cannot be undone.';
                    confirmSubmit.textContent = form.dataset.confirmAction || 'Yes, continue';

                    if (typeof confirmDialog.showModal === 'function') {
                        confirmDialog.showModal();
                    } else {
                        confirmDialog.setAttribute('open', '');
                    }
                });

                confirmSubmit.addEventListener('click', () => {
                    const form = pendingForm;
                    if (!form) {
                        return;
                    }

                    pendingForm = null;
                    form.dataset.confirmed = 'true';
                    closeConfirmation();

                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                });
            }
        })();
    </script>
@endpush

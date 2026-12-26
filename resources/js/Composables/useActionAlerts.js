const CONFIRM_EVENT = 'vibely:confirm-action';
const NOTICE_EVENT = 'vibely:action-notice';

export const confirmAction = (options) => new Promise((resolve) => {
    window.dispatchEvent(new CustomEvent(CONFIRM_EVENT, {
        detail: {
            title: options.title || 'Confirm action',
            message: options.message,
            confirmLabel: options.confirmLabel || 'Continue',
            cancelLabel: options.cancelLabel || 'Cancel',
            tone: options.tone || 'danger',
            resolve,
        },
    }));
});

export const notifyAction = (message, type = 'success') => {
    window.dispatchEvent(new CustomEvent(NOTICE_EVENT, {
        detail: { message, type },
    }));
};

export { CONFIRM_EVENT, NOTICE_EVENT };

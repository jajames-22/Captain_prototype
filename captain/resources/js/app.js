// Captain Workspace Interactive Helpers
window.CaptainUI = {
    copyText(text, triggerEl) {
        if (!navigator.clipboard) {
            return;
        }
        navigator.clipboard.writeText(text).then(() => {
            if (triggerEl) {
                const original = triggerEl.innerText;
                triggerEl.innerText = 'Copied!';
                setTimeout(() => {
                    triggerEl.innerText = original;
                }, 1500);
            }
        });
    },
};

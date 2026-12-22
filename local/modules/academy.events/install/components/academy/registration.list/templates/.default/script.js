const STATUS_CLASS = {
    CANCELLED: 'events-status--cancelled',
    CONFIRMED: 'events-status--confirmed',
    NEW: 'events-status--new',
}

BX.ready(() => {
    document.querySelectorAll('.js-registration-cancel-button').forEach((btn) => {
        BX.Event.bind(btn, 'click', async () => {
            const parent = btn.closest('.academy-registration');
            const statusEl = parent?.querySelector('.events-status');
            const id = parent?.dataset?.id;

            if (!id) {
                return
            }

            try {
                btn.disabled = true;

                const { data } = await BX.ajax.runAction('academy:events.Registration.cancel', {
                    data: {
                        id,
                    },
                });
                console.log({ statusEl });

                Object.values(STATUS_CLASS).forEach((token) => {
                    statusEl.classList.remove(token);
                });
                statusEl.classList.add(STATUS_CLASS[data.status]);
                statusEl.textContent = data.status;
                btn.remove();
            } catch ({ errors }) {
                alert(errors.map(({ message }) => message).join(', '));
            }
            finally {
                btn.disabled = false;
            }
        });
    });
});
const MESSAGE_ERROR_CLASS = 'event-registration__message--error'

BX.ready(() => {
    document.querySelectorAll('.js-registration-form').forEach((form) => {
        BX.Event.bind(form, 'submit', async (event) => {
            event.preventDefault();
            const submitButton = form.querySelector('.js-registration-submit');
            const message = form.querySelector('.js-registration-message');

            const formData = new FormData(form);
            const eventId = form.dataset.eventId;
            const participants = formData.get('participants').split('\n').map(name => name.trim()).filter(Boolean);

            try {
                message.textContent = '';
                message.classList.remove(MESSAGE_ERROR_CLASS);
                submitButton.disabled = true;

                const { data } = await BX.ajax.runAction('academy:events.Registration.register', {
                    data: {
                        eventId,
                        participants,
                    },
                });

                message.textContent = `Заявка № ${data.registrationId} принята`;
            } catch ({ errors }) {
                message.textContent = errors.map(({ message }) => message).join(', ');
                message.classList.add(MESSAGE_ERROR_CLASS);
            }
            finally {
                submitButton.disabled = false;
            }
        });
    });
});
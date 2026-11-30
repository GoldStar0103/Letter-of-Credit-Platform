document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-copy-target]');

    if (!button) {
        return;
    }

    const target = document.querySelector(button.dataset.copyTarget);

    if (!target) {
        return;
    }

    navigator.clipboard.writeText(target.innerText).then(() => {
        const original = button.textContent;

        button.textContent = 'Copiado!';

        setTimeout(() => {
            button.textContent = original;
        }, 2000);
    });
});

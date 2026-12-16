document.addEventListener('click', (event) => {
    const btn = event.target.closest('#bp-stepper [data-target-step]');
    if (!btn) {
        return;
    }

    const form = document.getElementById('wizard-form');
    if (!form) {
        return;
    }

    let targetInput = form.querySelector('input[name="target_step"]');
    if (!targetInput) {
        targetInput = document.createElement('input');
        targetInput.type = 'hidden';
        targetInput.name = 'target_step';
        form.appendChild(targetInput);
    }

    let actionInput = form.querySelector('input[name="action"][type="hidden"]');
    if (!actionInput) {
        actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        form.appendChild(actionInput);
    }

    targetInput.value = btn.dataset.targetStep;
    actionInput.value = 'goto';
    form.requestSubmit();
});

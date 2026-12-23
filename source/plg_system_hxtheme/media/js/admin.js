/**
 * Icon upload in the plugin options. The path is stored when the form is saved.
 */
document.querySelectorAll('.hx-icon-field').forEach((field) => {
  const image = field.querySelector('img');
  const standard = field.querySelector('.fa-solid');
  const path = field.querySelector('input[type="hidden"]');
  const file = field.querySelector('input[type="file"]');
  const reset = field.querySelector('button');
  const status = field.querySelector('[role="status"]');

  const show = (value) => {
    path.value = value;
    image.hidden = !value;
    standard.hidden = !!value;
    reset.hidden = !value;

    if (value) {
      image.src = field.dataset.root + value;
    }
  };

  file.addEventListener('change', async () => {
    if (!file.files.length) {
      return;
    }

    const body = new FormData();
    body.append('icon', file.files[0]);
    status.textContent = '';

    try {
      const response = await fetch(field.dataset.url, {
        method: 'POST',
        headers: { 'X-CSRF-Token': field.dataset.token },
        body,
      });
      const result = await response.json();

      if (!result.success || !result.data) {
        throw new Error(result.message || field.dataset.error);
      }

      show([].concat(result.data)[0]);
    } catch (error) {
      status.textContent = error instanceof SyntaxError ? field.dataset.error : error.message;
    }

    file.value = '';
  });

  reset.addEventListener('click', () => show(''));
});

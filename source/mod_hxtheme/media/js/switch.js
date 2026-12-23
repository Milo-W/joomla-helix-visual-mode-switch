/**
 * Connects the buttons to window.HxTheme, which the plugin adds to the head.
 */
(() => {
  const update = () => {
    const theme = window.HxTheme && window.HxTheme.get();

    document.querySelectorAll('[data-hx-set]').forEach((button) => {
      button.setAttribute('aria-pressed', String(button.dataset.hxSet === theme));
    });
  };

  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-hx-set]');

    if (button && window.HxTheme) {
      window.HxTheme.set(button.dataset.hxSet);
    }
  });

  document.addEventListener('hxtheme:change', update);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', update);
  } else {
    update();
  }
})();

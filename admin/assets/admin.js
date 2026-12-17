(() => {
  const sidebar = document.getElementById('adminSidebar');
  const overlay = document.querySelector('[data-sidebar-close]');
  const toggle = document.querySelector('[data-sidebar-toggle]');
  const closeSidebar = () => {
    sidebar?.classList.remove('is-open');
    overlay?.classList.remove('is-visible');
  };
  toggle?.addEventListener('click', () => {
    sidebar?.classList.toggle('is-open');
    overlay?.classList.toggle('is-visible');
  });
  overlay?.addEventListener('click', closeSidebar);

  document.querySelectorAll('[data-alert-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('.admin-alert')?.remove());
  });

  document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.getAttribute('data-confirm') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-image-input]').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files?.[0];
      if (!file) return;
      const preview = document.querySelector(input.getAttribute('data-image-input'));
      if (preview) preview.src = URL.createObjectURL(file);
    });
  });

  document.querySelectorAll('[data-modal-edit]').forEach((button) => {
    button.addEventListener('click', () => {
      const selector = button.getAttribute('data-modal-edit');
      const form = selector ? document.querySelector(selector) : null;
      if (!form) return;
      Object.entries(button.dataset).forEach(([key, value]) => {
        if (key === 'modalEdit') return;
        const field = form.querySelector(`[name="${key.replace(/[A-Z]/g, (letter) => `_${letter.toLowerCase()}`)}"]`);
        if (field) field.value = value;
      });
    });
  });
})();

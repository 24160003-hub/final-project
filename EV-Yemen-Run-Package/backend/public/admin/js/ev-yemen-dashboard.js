(() => {
  'use strict';

  const todayDate = document.getElementById('todayDate');
  if (todayDate) {
    try {
      todayDate.textContent = new Intl.DateTimeFormat('ar-YE', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
      }).format(new Date());
    } catch {
      todayDate.textContent = 'لوحة الإدارة';
    }
  }

  const toast = document.getElementById('evToast');
  let toastTimer;
  const showToast = (message) => {
    if (!toast) return;
    const text = toast.querySelector('span');
    if (text) text.textContent = message;
    toast.classList.add('show');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toast.classList.remove('show'), 2600);
  };

  document.querySelectorAll('[data-coming-soon]').forEach((link) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      showToast('هذه الصفحة ضمن خطة التنفيذ، وسيتم تجهيزها وربطها بالـ API لاحقاً.');
    });
  });
})();

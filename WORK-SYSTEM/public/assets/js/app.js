document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
      if (!window.confirm(element.dataset.confirm)) event.preventDefault();
    });
  });
  document.querySelectorAll('.flash-message').forEach((element) => {
    window.setTimeout(() => element.classList.add('fade-out'), 4200);
  });

  document.addEventListener('click', (event) => {
    const button = event.target.closest('.password-toggle');
    if (!button) return;

    // The toggle sits inside a label; prevent the label's default click behavior.
    event.preventDefault();

    const field = button.closest('.password-field');
    const input = field ? field.querySelector('input') : null;
    if (!input) return;

    const showPassword = input.type === 'password';
    input.type = showPassword ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(showPassword));
    button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
    button.title = showPassword ? 'Hide password' : 'Show password';
  });

  const notificationBell = document.querySelector('.notification-bell[data-poll-url]');
  if (notificationBell) {
    const refreshNotifications = async () => {
      try {
        const response = await fetch(notificationBell.dataset.pollUrl, {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
          cache: 'no-store',
        });
        if (!response.ok) return;
        const data = await response.json();
        const unread = Number(data.unread) || 0;
        let badge = notificationBell.querySelector('.notification-count');
        if (unread > 0) {
          if (!badge) {
            badge = document.createElement('span');
            badge.className = 'notification-count';
            notificationBell.append(badge);
          }
          badge.textContent = unread > 99 ? '99+' : String(unread);
        } else if (badge) {
          badge.remove();
        }
        notificationBell.setAttribute('aria-label', `Notifications${unread ? `, ${unread} unread` : ''}`);
      } catch (error) {
        // Keep the current badge if the browser is temporarily offline.
      }
    };

    window.setInterval(refreshNotifications, 60000);
  }
});

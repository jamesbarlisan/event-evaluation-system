(function () {
  const base = window.APP_BASE || '';
  const form = document.getElementById('login-form');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(form);
    const payload = {
      student_number: String(fd.get('student_number') || '').trim(),
      password: String(fd.get('password') || ''),
    };
    try {
      const res = await fetch(base + '/api/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!data.ok) {
        window.AlertToast.show(data.error || 'Login failed.', 'error');
        return;
      }
      window.AlertToast.show('Welcome back.', 'success');
      setTimeout(() => {
        window.location.href = base + '/index.php';
      }, 400);
    } catch (err) {
      window.AlertToast.show('Network error. Try again.', 'error');
    }
  });
})();

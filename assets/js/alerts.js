(function () {
  window.AlertToast = {
    mountId: 'alert-mount',
    show(message, type) {
      const id = window.AlertToast.mountId;
      const el = document.getElementById(id);
      if (!el) return;
      const bar = document.createElement('div');
      bar.className = 'alert ' + (type === 'error' ? 'alert-error' : 'alert-success');
      bar.setAttribute('role', 'alert');
      bar.textContent = message;
      el.innerHTML = '';
      el.appendChild(bar);
      clearTimeout(bar._t);
      bar._t = setTimeout(() => {
        bar.remove();
      }, 6000);
    },
  };
})();

(() => {
  const widget = document.getElementById('lg-analytics');
  if (!widget) return;
  const send = async action => {
    try {
      const response = await fetch(widget.dataset.endpoint, {
        method: 'POST', body: new URLSearchParams({token: widget.dataset.token, action})
      });
      return response.ok && !response.redirected;
    } catch { return false; }
  };
  let timer;
  function start() {
    widget.querySelector('span').hidden = true;
    widget.querySelector('[data-action=decline]').textContent = 'Stop visitor analytics';
    timer = setInterval(async () => {
      if (!document.hidden && !(await send('pulse'))) clearInterval(timer);
    }, 30000);
  }
  widget.addEventListener('click', async event => {
    const action = event.target.dataset.action;
    if (!action) return;
    event.target.disabled = true;
    const ok = await send(action);
    event.target.disabled = false;
    const status = widget.querySelector('[role=status]');
    if (!ok) {
      if (status) {
        const link = document.createElement('a');
        link.href = '/privacy-choices.php';
        link.textContent = 'Open privacy choices';
        status.replaceChildren('Could not confirm your choice. ', link);
      }
      return;
    }
    if (status) status.textContent = '';
    if (action === 'allow') start();
    else { clearInterval(timer); widget.remove(); }
  });
  if (widget.dataset.active === '1') start();
})();

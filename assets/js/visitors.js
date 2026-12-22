(() => {
  const widget = document.getElementById('lg-analytics');
  if (!widget) return;
  const send = async (action, fields = {}) => {
    try {
      const response = await fetch(widget.dataset.endpoint, {
        method: 'POST', body: new URLSearchParams({token: widget.dataset.token, action, ...fields})
      });
      return response.ok && !response.redirected;
    } catch { return false; }
  };
  const locationChoice = widget.querySelector('[data-location]');
  const share = widget.querySelector('[data-share]');
  const notice = widget.querySelector('[role=status]');
  let stopped = false;
  share?.addEventListener('click', () => {
    if (!navigator.geolocation || !window.isSecureContext) {
      notice.textContent = 'Device location is unavailable. You can continue browsing.';
      return;
    }
    share.disabled = true;
    notice.textContent = 'Waiting for your device…';
    navigator.geolocation.getCurrentPosition(async ({coords}) => {
      if (stopped || !widget.isConnected) return;
      const saved = await send('location', {
        lat: coords.latitude.toFixed(2), lon: coords.longitude.toFixed(2),
        accuracy: Math.ceil(coords.accuracy)
      });
      notice.textContent = saved ? 'Approximate location shared for this page.'
        : 'Could not confirm sharing. You can continue browsing.';
      share.disabled = saved;
    }, () => {
      share.disabled = false;
      notice.textContent = 'Location was not shared. You can continue browsing.';
    }, {timeout: 15000, maximumAge: 0, enableHighAccuracy: true});
  });
  let timer;
  function start() {
    if (locationChoice) locationChoice.hidden = false;
    widget.querySelector('span').hidden = true;
    widget.querySelector('[data-action=decline]').textContent = 'Stop visitor analytics';
    timer = setInterval(async () => {
      if (!document.hidden && !(await send('pulse'))) clearInterval(timer);
    }, 30000);
  }
  widget.addEventListener('click', async event => {
    const action = event.target.dataset.action;
    if (!action) return;
    if (action === 'decline') stopped = true;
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

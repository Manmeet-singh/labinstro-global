(function () {
  var toggle = document.querySelector("[data-nav-toggle]");
  var nav = document.querySelector("[data-main-nav]");
  if (toggle && nav) {
    toggle.addEventListener("click", function () {
      var open = nav.classList.toggle("open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }
  document.querySelectorAll(".has-mega > a").forEach(function (link) {
    link.addEventListener("click", function (e) {
      if (window.innerWidth < 761) {
        e.preventDefault();
        link.parentElement.classList.toggle("open");
      }
    });
  });
  var tabs = document.querySelectorAll("[data-tabs] button");
  tabs.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var id = btn.getAttribute("data-tab");
      tabs.forEach(function (b) { b.classList.remove("active"); });
      btn.classList.add("active");
      document.querySelectorAll(".tab-panel").forEach(function (p) {
        p.classList.toggle("active", p.id === id);
      });
    });
  });
  var main = document.getElementById("gallery-main");
  document.querySelectorAll("[data-thumb]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      if (main) {
        main.src = btn.getAttribute("data-src");
        main.alt = btn.getAttribute("data-alt") || main.alt;
      }
    });
  });
})();

// Product detail magnifier. The existing image and watermark stay in place.
(function () {
  const image = document.getElementById('gallery-main');
  const frame = image && image.closest('.gallery-main');
  if (!frame || !window.PointerEvent) return;

  const control = document.createElement('button');
  control.type = 'button';
  control.setAttribute('aria-controls', image.id);
  control.style.cssText = 'position:absolute;bottom:10px;right:10px;z-index:11;border:1px solid #d4e0ed;border-radius:22px;background:#fff;color:#082f52;padding:0 15px;height:44px;font:600 14px system-ui;cursor:pointer;box-shadow:0 2px 8px #082f521a';
  control.hidden = true;
  frame.append(control);
  let mode = 'off', drag = null, moved = false, x = 50, y = 50;
  const clamp = value => Math.min(100, Math.max(0, value));

  function focusAt(left, top) {
    x = clamp(left);
    y = clamp(top);
    image.style.transformOrigin = x + '% ' + y + '%';
  }
  function point(e) {
    const box = frame.getBoundingClientRect();
    focusAt(100 * (e.clientX - box.left) / box.width, 100 * (e.clientY - box.top) / box.height);
  }
  function setMode(next) {
    mode = next;
    drag = null;
    const zoomed = next !== 'off';
    image.style.transform = zoomed ? 'scale(2.4)' : '';
    if (!zoomed) image.style.transformOrigin = '';
    frame.style.cursor = zoomed ? 'zoom-out' : 'zoom-in';
    frame.style.touchAction = next === 'manual' ? 'pinch-zoom' : 'auto';
    control.textContent = zoomed ? '− Zoom out' : '+ Zoom';
  }
  function ready() {
    setMode('off');
    control.hidden = !image.naturalWidth || image.src.includes('placeholder-product.svg');
    if (control.hidden) frame.style.cursor = '';
  }
  image.addEventListener('load', ready);
  image.addEventListener('error', ready);
  new MutationObserver(ready).observe(image, {attributes:true, attributeFilter:['src']});
  ready();

  frame.addEventListener('pointerenter', e => {
    if (control.hidden || e.pointerType !== 'mouse' || mode !== 'off' || !matchMedia('(any-hover: hover)').matches) return;
    const box = control.getBoundingClientRect();
    if (e.clientX >= box.left && e.clientY >= box.top) return;
    point(e);
    setMode('hover');
  });
  frame.addEventListener('pointerleave', () => {
    if (mode === 'hover') setMode('off');
  });
  frame.addEventListener('pointerdown', e => {
    moved = false;
    touchEnded = 0;
    if (control.hidden || e.target === control || !e.isPrimary || mode !== 'manual' || e.pointerType === 'mouse') return;
    drag = {id:e.pointerId, left:e.clientX, top:e.clientY, x, y};
    frame.setPointerCapture(e.pointerId);
  });
  frame.addEventListener('pointermove', e => {
    if (mode === 'off' || e.target === control) return;
    if (e.pointerType === 'mouse') return point(e);
    if (!drag || drag.id !== e.pointerId) return;
    const dx = e.clientX - drag.left, dy = e.clientY - drag.top;
    if (Math.hypot(dx, dy) < 5 && !moved) return;
    moved = true;
    focusAt(drag.x - dx * 100 / (1.4 * frame.clientWidth), drag.y - dy * 100 / (1.4 * frame.clientHeight));
  });
  let touchEnded = 0;
  frame.addEventListener('pointerup', e => {
    if (!drag || drag.id !== e.pointerId) return;
    touchEnded = performance.now();
    if (!moved) setMode('off');
  });
  frame.addEventListener('lostpointercapture', () => { drag = null; });
  frame.addEventListener('click', e => {
    if (control.hidden || (e.target !== control && (moved || (touchEnded && performance.now() - touchEnded < 350)))) return;
    if (mode !== 'off') return setMode('off');
    if (e.target === control) focusAt(50, 50);
    else point(e);
    setMode('manual');
  });
  document.addEventListener('keydown', e => {
    if (mode === 'off') return;
    if (e.key === 'Escape') return setMode('off');
    if (e.target !== control) return;
    const delta = {ArrowLeft:[-10,0],ArrowRight:[10,0],ArrowUp:[0,-10],ArrowDown:[0,10]}[e.key];
    if (delta) {
      e.preventDefault();
      focusAt(x + delta[0], y + delta[1]);
    }
  });
})();

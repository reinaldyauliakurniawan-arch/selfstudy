/* Certificate rendering: scale the 1123×794 canvas to its container and shrink long text to fit (PRD 7.4). */
(function () {
  'use strict';
  const W = 1123;

  /** Shrink single-line fields wider than max width, and the 2-line certificate text, down to 60% of the set size. */
  function fit(cert) {
    cert.querySelectorAll('.f[data-size]').forEach((el) => {
      if (el.dataset.field === 'logo') return;
      const base = +el.dataset.size;
      const maxPx = parseFloat(el.style.maxWidth) / 100 * W;
      let size = base;
      el.style.fontSize = size + 'px';
      el.style.whiteSpace = '';
      if (!el.classList.contains('wrap')) el.style.width = '';
      const wrap = el.classList.contains('wrap');
      const tooBig = () => wrap
        ? el.scrollHeight > Math.ceil(parseFloat(getComputedStyle(el).lineHeight) * 2) + 1
        : el.scrollWidth > maxPx + 0.5;
      while (tooBig() && size > base * 0.6) {
        size -= 0.5;
        el.style.fontSize = size + 'px';
      }
      // Still too long at 60%: wrap onto a second line rather than run off the page.
      if (!wrap && tooBig()) { el.style.whiteSpace = 'normal'; el.style.width = maxPx + 'px'; el.style.lineHeight = '1.1'; }
    });
  }

  function scaleAll() {
    document.querySelectorAll('.cert-scale').forEach((box) => {
      const cert = box.querySelector('.cert');
      if (!cert) return;
      const s = Math.min(1, box.clientWidth / W);
      cert.style.transform = 'scale(' + s + ')';
      box.style.height = (794 * s) + 'px';
    });
  }

  function init() {
    document.querySelectorAll('.cert').forEach(fit);
    scaleAll();
  }
  window.CertFit = fit;
  window.CertScale = scaleAll;
  window.addEventListener('resize', scaleAll);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(init); else window.addEventListener('load', init);
  init();
})();

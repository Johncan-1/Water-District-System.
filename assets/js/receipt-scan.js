/* Receipt scanner: reads a GCash / Maya / bank receipt image in the browser (Tesseract.js OCR)
   and fills the payment form. Nothing is sent to a third party; the OCR engine and its English
   language data are downloaded from a CDN the first time. Staff must always check the result. */
(function () {
  const MON = 'jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec';
  const MONTHS = { jan: 1, feb: 2, mar: 3, apr: 4, may: 5, jun: 6, jul: 7, aug: 8, sep: 9, oct: 10, nov: 11, dec: 12 };
  const pad = n => String(n).padStart(2, '0');

  function toIso(y, m, d) {
    y = +y; m = +m; d = +d; if (y < 100) y += 2000;
    const dt = new Date(y, m - 1, d), now = new Date(), end = new Date(); end.setHours(23, 59, 59, 999);
    if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
    if (dt > end || y < now.getFullYear() - 2) return null;
    return `${y}-${pad(m)}-${pad(d)}`;
  }
  function findDate(t) {
    let m;
    if ((m = new RegExp('\\b(' + MON + ')[a-z]*\\.?\\s+(\\d{1,2})(?:st|nd|rd|th)?,?\\s+(20\\d{2})\\b', 'i').exec(t))) return toIso(m[3], MONTHS[m[1].toLowerCase()], m[2]);
    if ((m = new RegExp('\\b(\\d{1,2})\\s+(' + MON + ')[a-z]*\\.?,?\\s+(20\\d{2})\\b', 'i').exec(t))) return toIso(m[3], MONTHS[m[2].toLowerCase()], m[1]);
    if ((m = /\b(20\d{2})[-\/.](\d{1,2})[-\/.](\d{1,2})\b/.exec(t))) return toIso(m[1], m[2], m[3]);
    if ((m = /\b(\d{1,2})[\/.-](\d{1,2})[\/.-](20\d{2}|\d{2})\b/.exec(t))) { const a = +m[1], b = +m[2]; return a > 12 ? toIso(m[3], b, a) : toIso(m[3], a, b); }
    return null;
  }
  function findAmount(lines) {
    const c = [];
    lines.forEach((line, idx) => {
      const keyword = /amount|total|\bsent\b|\bpaid\b|payment/i.test(line), skip = /fee|charge|balance|available|wallet|points/i.test(line) && !/amount|total/i.test(line);
      if (skip) return;
      for (const m of line.matchAll(/(\d{1,3}(?:,\d{3})+|\d+)\.(\d{2})\b/g)) {
        const v = parseFloat(m[1].replace(/,/g, '') + '.' + m[2]); if (!(v > 0)) continue;
        const before = line.slice(Math.max(0, m.index - 3), m.index);
        c.push({ v, idx, score: (keyword ? 2 : 0) + (/[₱P$£]\s*$|php\s*$/i.test(before) ? 1 : 0) });
      }
    });
    c.sort((a, b) => b.score - a.score || a.idx - b.idx);
    return c.length ? c[0].v : null;
  }
  function cleanRef(tokens) {
    const out = [];
    for (const t of tokens) { if (!/^[A-Z0-9\-]+$/i.test(t) || !/\d/.test(t)) break; out.push(t); if (out.join('').length >= 24) break; }
    let s = out.join('').replace(/-+$/, '');
    const digits = (s.match(/\d/g) || []).length;
    if (s.length < 6 || digits < 4) return null;
    if (digits / s.length >= 0.7) s = s.replace(/[Oo]/g, '0').replace(/[Il]/g, '1');
    return s.toUpperCase();
  }
  function findRef(lines) {
    const label = /\b(?:ref(?:erence)?\.?\s*(?:no\.?|number|id|#|code)?|transaction\s*(?:no\.?|number|id)|trace\s*(?:no\.?|number)|confirmation\s*(?:no\.?|number|code))\s*[:#.]?\s*(.*)$/i;
    for (let i = 0; i < lines.length; i++) {
      const m = label.exec(lines[i]); if (!m) continue;
      let r = cleanRef(m[1].trim().split(/\s+/));
      if (!r && !m[1].trim() && lines[i + 1]) r = cleanRef(lines[i + 1].trim().split(/\s+/));
      if (r) return r;
    }
    return null;
  }
  function parseReceipt(text) {
    const lines = String(text).split(/\r?\n/).map(s => s.trim()).filter(Boolean), low = text.toLowerCase();
    let method = null;
    if (/g\s?cash/.test(low)) method = 'GCash';
    else if (/pay\s?maya|\bmaya\b/.test(low)) method = 'Maya';
    else if (/\b(bdo|bpi|metrobank|unionbank|landbank|security bank|pnb|rcbc|chinabank|instapay|pesonet|bank)\b/.test(low)) method = 'Bank Transfer';
    return { method, ref: findRef(lines), amount: findAmount(lines), date: findDate(text) };
  }
  if (typeof module !== 'undefined') module.exports = { parseReceipt };
  if (typeof document === 'undefined') return;

  /* ------------------------- browser UI ------------------------- */
  const status = (html, cls = 'muted') => { const el = document.getElementById('scanStatus'); el.className = 'small mt-2 text-' + cls; el.innerHTML = html; };
  function loadOcr() {
    if (window.Tesseract) return Promise.resolve();
    return new Promise((ok, no) => {
      const s = document.createElement('script'); s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
      s.onload = ok; s.onerror = () => no(new Error('The scanner could not be loaded. Check the internet connection and try again.')); document.head.appendChild(s);
    });
  }
  function canvasOf(img, sc, gray) {
    const c = document.createElement('canvas'); c.width = Math.round(img.width * sc); c.height = Math.round(img.height * sc);
    const x = c.getContext('2d'); if (gray) x.filter = 'grayscale(1) contrast(1.35)'; x.drawImage(img, 0, 0, c.width, c.height); return c;
  }
  const mark = (id) => { const el = document.getElementById(id); el.classList.add('scan-filled'); el.addEventListener('input', () => el.classList.remove('scan-filled'), { once: true }); };

  window.resetScan = function () {
    const i = document.getElementById('pScan'); if (i) i.value = '';
    const s = document.getElementById('scanStatus'); if (s) { s.className = 'd-none'; s.innerHTML = ''; }
    document.querySelectorAll('.scan-filled').forEach(e => e.classList.remove('scan-filled'));
  };

  async function scan(file) {
    if (!file) return;
    if (!/^image\//.test(file.type)) return status('Please choose an image (JPG or PNG). For a PDF, fill in the fields by hand.', 'danger');
    try {
      status('<i class="fa-solid fa-spinner fa-spin"></i> Opening scanner…');
      await loadOcr();
      const url = URL.createObjectURL(file);
      const img = await new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = () => no(new Error('That image could not be opened.')); i.src = url; });
      URL.revokeObjectURL(url);
      const ocrSc = img.width > 1800 ? 1800 / img.width : (img.width < 900 ? 900 / img.width : 1);
      const res = await Tesseract.recognize(canvasOf(img, ocrSc, true), 'eng', { logger: m => { if (m.status === 'recognizing text') status('<i class="fa-solid fa-spinner fa-spin"></i> Reading receipt… ' + Math.round(m.progress * 100) + '%'); else if (/loading/.test(m.status)) status('<i class="fa-solid fa-spinner fa-spin"></i> Preparing scanner (first time only)…'); } });
      const text = res.data.text || '', p = parseReceipt(text), got = [], miss = [];
      if (p.method) { document.getElementById('pMethod').value = p.method; document.getElementById('pMethod').dispatchEvent(new Event('change')); mark('pMethod'); got.push('method'); } else miss.push('method');
      if (p.ref) { document.getElementById('pExt').value = p.ref; mark('pExt'); got.push('reference no.'); } else miss.push('reference no.');
      if (p.amount) { document.getElementById('pAmt').value = p.amount.toFixed(2); mark('pAmt'); got.push('amount'); } else miss.push('amount');
      if (p.date) { document.getElementById('pDate').value = p.date; mark('pDate'); got.push('date'); } else miss.push('date');
      // attach the (resized, colour) image as the proof of payment
      let attached = false;
      try {
        const blob = await new Promise(ok => canvasOf(img, Math.min(1, 1600 / img.width), false).toBlob(ok, 'image/jpeg', 0.85));
        const dt = new DataTransfer(); dt.items.add(new File([blob], 'receipt-' + Date.now() + '.jpg', { type: 'image/jpeg' }));
        document.getElementById('pProof').files = dt.files; attached = true; mark('pProof');
      } catch (e) { /* older browser: attach manually */ }
      const avail = parseFloat(document.getElementById('pAmt').max);
      let h = got.length ? `<b class="text-success"><i class="fa-solid fa-circle-check"></i> Filled in: ${got.join(', ')}.</b> Please check every highlighted field before saving.` : '<b class="text-danger">Nothing could be read from this image.</b> Use a sharp, full-screen screenshot, or type the details by hand.';
      if (miss.length && got.length) h += ` <span class="text-warning-emphasis">Not found: ${miss.join(', ')}.</span>`;
      if (!attached) h += ' Attach the image in "Proof of payment" yourself.'; else h += ' The image was attached as proof.';
      if (p.amount && avail && p.amount > avail + 0.001) h += `<br><span class="text-danger">Scanned amount ${money(p.amount)} is higher than the payable ${money(avail)}. Check the receipt.</span>`;
      if (!document.getElementById('pBill').value) h += '<br><span class="text-warning-emphasis">Pick the bill above. Choosing a bill resets the amount to its payable balance.</span>';
      h += `<details class="mt-1"><summary class="text-muted">Show scanned text</summary><pre class="scan-text">${esc(text)}</pre></details>`;
      status(h, got.length ? 'body' : 'danger');
    } catch (e) { status(esc(e.message || 'Scan failed.'), 'danger'); }
  }
  document.addEventListener('DOMContentLoaded', () => { const i = document.getElementById('pScan'); if (i) i.addEventListener('change', () => scan(i.files[0])); });
})();

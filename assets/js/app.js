const CSRF = document.querySelector('meta[name=csrf]')?.content || '';
const BASE = document.querySelector('meta[name=base]')?.content || '/';

async function api(file, params = {}) {
  const fd = params instanceof FormData ? params : new FormData();
  if (!(params instanceof FormData)) Object.entries(params).forEach(([k, v]) => { if (v !== null && v !== undefined) fd.append(k, v); });
  let r;
  try { r = await fetch(BASE + 'api/' + file + '.php', { method: 'POST', headers: { 'X-CSRF-Token': CSRF }, body: fd, credentials: 'same-origin' }); }
  catch (e) { return { ok: false, message: 'Network error. Is Apache running?' }; }
  if (r.status === 401) { location.href = BASE + 'login.php'; return { ok: false }; }
  try { return await r.json(); } catch (e) { return { ok: false, message: 'Unexpected server response. Check PHP errors.' }; }
}
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const money = n => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const num = (n, d = 2) => Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: d, maximumFractionDigits: d });
const badge = s => `<span class="badge-s b-${esc(s)}">${esc(s)}</span>`;
const debounce = (fn, ms = 350) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

function toast(msg, type = 'success') {
  const el = document.createElement('div');
  el.className = `toast align-items-center text-bg-${type === 'error' ? 'danger' : type} border-0`;
  el.innerHTML = `<div class="d-flex"><div class="toast-body">${esc(msg)}</div><button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
  $('#toasts').appendChild(el);
  const t = new bootstrap.Toast(el, { delay: 4000 }); t.show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}
function pager(el, page, pages, cb) {
  if (pages <= 1) { el.innerHTML = ''; return; }
  let h = ''; const s = Math.max(1, page - 2), e = Math.min(pages, page + 2);
  if (page > 1) h += `<button data-p="${page - 1}">&laquo;</button>`;
  for (let i = s; i <= e; i++) h += `<button data-p="${i}" class="${i === page ? 'on' : ''}">${i}</button>`;
  if (page < pages) h += `<button data-p="${page + 1}">&raquo;</button>`;
  el.innerHTML = h;
  $$('button', el).forEach(b => b.onclick = () => cb(+b.dataset.p));
}
function skeleton(tbody, cols) { tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm"></span> Loading…</td></tr>`; }
function empty(tbody, cols, msg = 'No records found.') { tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center text-muted py-4">${msg}</td></tr>`; }
function formBusy(btn, busy) { btn.disabled = busy; btn.dataset.t = btn.dataset.t || btn.innerHTML; btn.innerHTML = busy ? '<span class="spinner-border spinner-border-sm"></span> Saving…' : btn.dataset.t; }
function setupSort(table, state, reload) {
  $$('th.sortable', table).forEach(th => th.onclick = () => {
    const k = th.dataset.k; state.dir = (state.sort === k && state.dir === 'asc') ? 'desc' : 'asc'; state.sort = k; state.page = 1; reload();
  });
}

// Notification bell (pending payments + new complaints), refreshed every minute
async function loadBell() {
  const menu = $('#bellMenu'); if (!menu) return;
  const r = await api('notifications', { action: 'summary' }); if (!r.ok) return;
  const cnt = $('#bellCount'); cnt.textContent = r.total; cnt.hidden = !r.total;
  const pp = r.pending_payments, cm = r.complaints, rows = [];
  if (pp.count) rows.push(`<a class="bell-head" href="${BASE}payments.php?status=pending"><i class="fa-solid fa-hourglass-half text-primary"></i> ${pp.count} pending payment${pp.count > 1 ? 's' : ''} · ${money(pp.amount)}</a>` +
    pp.items.map(i => `<a class="bell-item" href="${BASE}payments.php?status=pending"><div><b>${esc(i.full_name)}</b><div class="small text-muted">${esc(i.reference_no)} · ${esc(i.method)}</div></div><div class="ms-auto fw-bold">${money(i.amount)}</div></a>`).join(''));
  if (cm.count) rows.push(`<a class="bell-head" href="${BASE}complaints.php?status=new"><i class="fa-solid fa-triangle-exclamation text-danger"></i> ${cm.count} new complaint${cm.count > 1 ? 's' : ''}</a>` +
    cm.items.map(i => `<a class="bell-item" href="${BASE}complaints.php?status=new"><div><b>${esc(i.full_name)}</b><div class="small text-muted">${esc(i.ticket_no)} · ${esc(i.category)}</div></div><div class="ms-auto small text-muted">${esc(i.created_at.slice(0, 10))}</div></a>`).join(''));
  menu.innerHTML = rows.length ? rows.join('') : '<div class="p-3 small text-muted text-center"><i class="fa-solid fa-circle-check text-success"></i> You are all caught up.</div>';
}
loadBell(); setInterval(loadBell, 60000);

if (window.Chart) { Chart.defaults.font.family = "'Public Sans', system-ui, sans-serif"; Chart.defaults.color = '#7a766b'; Chart.defaults.borderColor = '#efe8d9'; }

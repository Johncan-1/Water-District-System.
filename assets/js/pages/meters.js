const isAdmin = document.body.dataset.role === 'admin';
const today = new Date().toISOString().slice(0, 10), thisMonth = today.slice(0, 7);
const rs = { page: 1 }, ms = { page: 1 };
let chTr;

/* ---------- readings ---------- */
async function loadReadings() {
  const tb = $('#tblR tbody'); skeleton(tb, 9);
  const r = await api('meters', { action: 'readings_list', period: $('#rPeriod').value, search: $('#rQ').value, high: $('#rHigh').checked ? 1 : 0, page: rs.page });
  if (!r.ok) return empty(tb, 9, esc(r.message));
  if (!r.rows.length) empty(tb, 9); else tb.innerHTML = r.rows.map(x => `<tr class="${x.is_high == 1 ? 'table-warning' : ''}">
    <td>${esc(x.billing_period)}</td><td><b>${esc(x.full_name)}</b><div class="small text-muted mono">${esc(x.account_no)}</div></td><td class="mono small">${esc(x.meter_no)}</td>
    <td class="text-end num">${num(x.previous_reading)}</td><td class="text-end num">${num(x.current_reading)}</td><td class="text-end num fw-bold">${num(x.consumption)}</td>
    <td class="small">${esc(x.reading_date)}<div class="text-muted">${esc(x.reader || '')}</div></td>
    <td>${x.is_high == 1 ? badge('high') : ''} ${x.bill_status ? `<span class="small text-muted">billed</span>` : ''}</td>
    <td class="text-end">${isAdmin && x.can_correct ? `<button class="btn btn-sm btn-outline-secondary" onclick='openCorr(${JSON.stringify({ id: x.id, name: x.full_name, p: x.billing_period, cur: x.current_reading, prev: x.previous_reading })})'><i class="fa-solid fa-pen-to-square"></i></button>` : ''}</td></tr>`).join('');
  $('#rCount').textContent = `${r.total} reading(s)`; rs.page = r.page;
  pager($('#rPager'), r.page, r.pages, p => { rs.page = p; loadReadings(); });
}
$('#rPeriod').onchange = $('#rHigh').onchange = () => { rs.page = 1; loadReadings(); };
$('#rQ').oninput = debounce(() => { rs.page = 1; loadReadings(); });

const mRead = new bootstrap.Modal('#mRead'), mCorr = new bootstrap.Modal('#mCorr');
async function updatePrev() {
  const mid = $('#rMeter').value, p = $('#rpPeriod').value, box = $('#rpInfo');
  if (!mid || !p) { box.classList.add('d-none'); return; }
  const r = await api('meters', { action: 'reading_prev', meter_id: mid, period: p });
  if (!r.ok) return;
  $('#rpPrev').value = num(r.previous); $('#rpPrev').dataset.v = r.previous;
  box.classList.remove('d-none'); box.className = 'alert py-2 mb-3 ' + (r.duplicate ? 'alert-danger' : 'alert-info');
  box.textContent = r.duplicate ? 'A reading for this meter and period already exists.' : (r.previous_period ? `Previous reading is from ${r.previous_period}.` : 'No earlier readings — the meter’s initial reading is used.');
  calcLive();
}
function calcLive() {
  const prev = parseFloat($('#rpPrev').dataset.v || 0), cur = parseFloat($('#rpCur').value), box = $('#rpInfo');
  if (isNaN(cur) || box.classList.contains('d-none') || box.classList.contains('alert-danger')) return;
  if (cur < prev) { box.className = 'alert alert-danger py-2 mb-3'; box.textContent = 'Current reading cannot be lower than the previous reading.'; }
  else { box.className = 'alert alert-success py-2 mb-3'; box.textContent = `Consumption: ${num(cur - prev)} m³`; }
}
$('#btnRead').onclick = async () => {
  $('#fRead').reset(); $('#rpPeriod').value = thisMonth; $('#rpDate').value = today; $('#rpInfo').classList.add('d-none'); $('#rpPrev').value = '';
  const r = await api('meters', { action: 'reading_options' });
  $('#rMeter').innerHTML = '<option value="">Select meter…</option>' + r.rows.map(m => `<option value="${m.id}">${esc(m.meter_no)} — ${esc(m.full_name)} (${esc(m.account_no)})</option>`).join('');
  mRead.show();
};
$('#rMeter').onchange = $('#rpPeriod').onchange = updatePrev; $('#rpCur').oninput = calcLive;
$('#fRead').onsubmit = async e => {
  e.preventDefault(); const b = $('#fRead .btn-primary'); formBusy(b, true);
  const r = await api('meters', new FormData(e.target)); formBusy(b, false);
  if (r.ok) { toast(r.message, r.high ? 'warning' : 'success'); mRead.hide(); loadReadings(); } else toast(r.message, 'error');
};
window.openCorr = d => { $('#fCorr').reset(); $('#cId').value = d.id; $('#cNew').value = d.cur; $('#cInfo').textContent = `${d.name} · ${d.p} · previous ${num(d.prev)} · current ${num(d.cur)}`; mCorr.show(); };
$('#fCorr').onsubmit = async e => {
  e.preventDefault(); const r = await api('meters', new FormData(e.target));
  if (r.ok) { toast(r.message); mCorr.hide(); loadReadings(); } else toast(r.message, 'error');
};

/* ---------- meters ---------- */
async function loadMeters() {
  const tb = $('#tblM tbody'); skeleton(tb, 7);
  const r = await api('meters', { action: 'meters_list', search: $('#mQ').value, status: $('#mStatus').value, page: ms.page });
  if (!r.ok) return empty(tb, 7, esc(r.message));
  if (!r.rows.length) empty(tb, 7); else tb.innerHTML = r.rows.map(m => `<tr><td class="mono"><b>${esc(m.meter_no)}</b></td><td>${m.full_name ? `${esc(m.full_name)}<div class="small text-muted mono">${esc(m.account_no)}</div>` : '<span class="text-muted">Unassigned</span>'}</td>
    <td class="text-end num">${num(m.initial_reading)}</td><td class="text-end num">${m.last_reading !== null ? num(m.last_reading) : '—'}</td><td>${esc(m.last_period || '—')}</td><td>${badge(m.status)}</td>
    <td class="text-end">${isAdmin ? `<button class="btn btn-sm btn-outline-secondary" onclick='editMeter(${JSON.stringify(m)})'><i class="fa-solid fa-pen"></i></button>` : ''}</td></tr>`).join('');
  ms.page = r.page; pager($('#mPager'), r.page, r.pages, p => { ms.page = p; loadMeters(); });
}
$('#mQ').oninput = debounce(() => { ms.page = 1; loadMeters(); }); $('#mStatus').onchange = () => { ms.page = 1; loadMeters(); };
if (isAdmin) {
  const mm = new bootstrap.Modal('#mMeter');
  const fillCons = async sel => { const r = await api('meters', { action: 'consumer_options' }); $('#mmCons').innerHTML = '<option value="">— Unassigned —</option>' + r.rows.map(c => `<option value="${c.id}">${esc(c.full_name)} (${esc(c.account_no)})</option>`).join(''); $('#mmCons').value = sel || ''; };
  $('#btnMeter').onclick = async () => { $('#fMeter').reset(); $('#mmId').value = ''; $('#mmTitle').textContent = 'Register Meter'; await fillCons(); mm.show(); };
  window.editMeter = async m => {
    $('#fMeter').reset(); await fillCons(m.consumer_id);
    // consumer list only has active consumers; keep current assignment visible
    if (m.consumer_id && $('#mmCons').value != m.consumer_id) $('#mmCons').insertAdjacentHTML('beforeend', `<option value="${m.consumer_id}" selected>${esc(m.full_name)}</option>`);
    $('#mmId').value = m.id; $('#mmNo').value = m.meter_no; $('#mmDate').value = m.install_date || ''; $('#mmInit').value = m.initial_reading; $('#mmStatus').value = m.status; $('#mmTitle').textContent = 'Edit Meter'; mm.show();
  };
  $('#fMeter').onsubmit = async e => { e.preventDefault(); const r = await api('meters', new FormData(e.target)); if (r.ok) { toast(r.message); mm.hide(); loadMeters(); } else toast(r.message, 'error'); };
}

/* ---------- trends ---------- */
async function loadTrends() {
  const r = await api('meters', { action: 'trends', meter_id: $('#trMeter').value }); if (!r.ok) return;
  chTr?.destroy();
  chTr = new Chart($('#chTr'), { type: 'line', data: { labels: r.labels, datasets: [{ data: r.data, borderColor: '#1b7f8c', backgroundColor: 'rgba(27,127,140,.14)', fill: true, tension: .35 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
  $('#topList').innerHTML = r.top.length ? r.top.map(t => `<div class="list-row"><div><b>${esc(t.full_name)}</b><div class="small text-muted">${esc(t.meter_no)} · ${esc(t.billing_period)}</div></div><div class="num">${num(t.consumption)} m³</div></div>`).join('') : '<div class="text-muted">No data.</div>';
}
document.querySelector('[data-bs-target="#tTrends"]').addEventListener('shown.bs.tab', async () => {
  if ($('#trMeter').options.length < 2) { const r = await api('meters', { action: 'reading_options' }); $('#trMeter').insertAdjacentHTML('beforeend', r.rows.map(m => `<option value="${m.id}">${esc(m.meter_no)} — ${esc(m.full_name)}</option>`).join('')); }
  loadTrends();
});
$('#trMeter').onchange = loadTrends;
document.querySelector('[data-bs-target="#tMeters"]').addEventListener('shown.bs.tab', loadMeters);
$('#rPeriod').value = ''; loadReadings();

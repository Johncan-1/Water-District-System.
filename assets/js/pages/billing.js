const isAdmin = document.body.dataset.role === 'admin';
const st = { page: 1, sort: '', dir: 'desc' }, tb = $('#tbl tbody');
async function load() {
  skeleton(tb, 12);
  const r = await api('billing', { action: 'list', search: $('#q').value, status: $('#fStatus').value, period: $('#fPeriod').value, ...st });
  if (!r.ok) return empty(tb, 12, esc(r.message));
  if (!r.rows.length) empty(tb, 12); else tb.innerHTML = r.rows.map(b => `<tr>
    <td class="mono small">${esc(b.bill_no)}</td><td><b>${esc(b.full_name)}</b><div class="small text-muted mono">${esc(b.account_no)}</div></td><td>${esc(b.billing_period)}</td>
    <td class="text-end num">${num(b.consumption)}</td><td class="text-end num">${num(b.water_charge)}</td><td class="text-end num">${num(b.previous_balance)}</td><td class="text-end num">${num(b.penalty)}</td>
    <td class="text-end num fw-bold">${num(b.total_amount)}</td><td class="text-end num ${b.balance > 0 ? 'text-danger' : ''}">${num(b.balance)}</td><td>${esc(b.due_date)}</td>
    <td>${badge(b.status)} ${b.is_overdue == 1 ? badge('overdue') : ''}</td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="bill_print.php?id=${b.id}" target="_blank" title="Print statement"><i class="fa-solid fa-print"></i></a>
    ${(b.status === 'unpaid' || b.status === 'partial') ? `<a class="btn btn-sm btn-outline-success" href="payments.php?pay=${encodeURIComponent(b.account_no)}" title="Record payment"><i class="fa-solid fa-peso-sign"></i></a>` : ''}
    ${isAdmin && b.status !== 'carried' ? `<button class="btn btn-sm btn-outline-secondary" onclick='adj(${JSON.stringify({ id: b.id, no: b.bill_no, adj: b.adjustment, r: b.adjustment_reason || '' })})' title="Adjust"><i class="fa-solid fa-sliders"></i></button>` : ''}</td></tr>`).join('');
  $('#count').textContent = `${r.total} bill(s)`;
  $('#sum').innerHTML = `Showing totals for this filter — billed: <b class="num">${money(r.sum.billed)}</b> · outstanding: <b class="num text-danger">${money(r.sum.bal)}</b>`;
  st.page = r.page; pager($('#pager'), r.page, r.pages, p => { st.page = p; load(); });
}
setupSort($('#tbl'), st, load);
$('#q').oninput = debounce(() => { st.page = 1; load(); });
$('#fStatus').onchange = $('#fPeriod').onchange = () => { st.page = 1; load(); };
if (isAdmin) {
  const mGen = new bootstrap.Modal('#mGen'), mAdj = new bootstrap.Modal('#mAdj'), today = new Date().toISOString().slice(0, 10);
  const prevMonth = (() => { const d = new Date(); d.setMonth(d.getMonth() - 1); return d.toISOString().slice(0, 7); })();
  $('#btnGen').onclick = () => { $('#fGen').reset(); $('#gPeriod').value = prevMonth; $('#gIssue').value = today; mGen.show(); };
  $('#fGen').onsubmit = async e => {
    e.preventDefault(); const b = $('#fGen .btn-primary'); formBusy(b, true);
    const r = await api('billing', new FormData(e.target)); formBusy(b, false);
    if (r.ok) { toast(r.message); mGen.hide(); load(); } else toast(r.message, 'error');
  };
  $('#btnPen').onclick = async () => {
    if (!confirm('Apply the configured penalty to all overdue bills that have not been penalized yet?')) return;
    const r = await api('billing', { action: 'apply_penalties' }); toast(r.message, r.ok ? 'success' : 'warning'); load();
  };
  window.adj = d => { $('#fAdj').reset(); $('#aId').value = d.id; $('#aAmt').value = d.adj; $('#aReason').value = d.r; $('#aInfo').textContent = 'Bill ' + d.no; mAdj.show(); };
  $('#fAdj').onsubmit = async e => { e.preventDefault(); const r = await api('billing', new FormData(e.target)); if (r.ok) { toast(r.message); mAdj.hide(); load(); } else toast(r.message, 'error'); };
}
load();

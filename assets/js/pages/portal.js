const page = document.body.dataset.page;
const today = new Date().toISOString().slice(0, 10);
const sb = s => `<span class="badge-s b-${esc(s)}">${esc(String(s).replace('_', ' '))}</span>`;
const dt = s => s ? esc(String(s).slice(0, 10)) : '—';

/* ---------------- Overview ---------------- */
async function overview() {
  const r = await api('portal', { action: 'summary' }); if (!r.ok) return toast(r.message, 'error');
  const m = r.me;
  $('#hInfo').innerHTML = `<span class="mono">${esc(m.account_no)}</span> · ${esc(m.type)} · Meter <span class="mono">${esc(m.meter_no || '—')}</span><br>${esc(m.address)}`;
  $('#hBal').textContent = money(r.balance);
  $('#hDue').innerHTML = r.balance > 0 ? (r.next_due ? `Earliest due date: <b>${dt(r.next_due)}</b>` : '') : '<span class="text-success"><i class="fa-solid fa-circle-check"></i> You are all paid up</span>';
  if (r.balance > 0 && r.next_bill_id) $('#hPay').href = 'portal_payments.php?pay=' + r.next_bill_id; else $('#hPay').classList.add('d-none');
  const set = (id, v, s = '') => { $('#' + id).innerHTML = v; $('#' + id + '_s').textContent = s; };
  set('s_over', r.overdue, r.overdue ? 'Please pay to avoid penalties' : 'None, well done');
  set('s_pend', r.pending.n, r.pending.n ? money(r.pending.amt) + ' being checked' : 'Nothing pending');
  set('s_last', r.last_payment ? money(r.last_payment.amount) : '—', r.last_payment ? dt(r.last_payment.payment_date) : 'No payments yet');
  set('s_cmp', r.open_complaints, r.open_complaints ? 'Track them under Complaints' : 'No open complaints');
  if (r.overdue) $('#pAlert').innerHTML = `<div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> You have <b>${r.overdue}</b> overdue bill${r.overdue > 1 ? 's' : ''}. <a href="portal_bills.php" class="alert-link">View bills</a></div>`;
  new Chart($('#chUse'), { type: 'bar', data: { labels: r.usage.map(u => u.billing_period), datasets: [{ data: r.usage.map(u => +u.consumption), backgroundColor: r.usage.map(u => u.is_high == 1 ? '#e0b25c' : '#1b7f8c'), borderRadius: 5 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
  $('#ann').innerHTML = r.announcements.length ? r.announcements.map(a => `<div class="ann"><b>${esc(a.title)}</b><div class="small">${esc(a.body)}</div><div class="small text-muted">${dt(a.created_at)}</div></div>`).join('') : '<div class="text-muted small">No announcements.</div>';
  $('#recentPay').innerHTML = r.payments.length ? r.payments.map(p => `<div class="list-row"><div><b class="mono small">${esc(p.reference_no)}</b><div class="small text-muted">${dt(p.payment_date)} · ${esc(p.method)}</div></div><div class="text-end"><div class="num">${money(p.amount)}</div>${sb(p.status)}</div></div>`).join('') : '<div class="text-muted small">No payments yet.</div>';
}

/* ---------------- Bills ---------------- */
async function bills() {
  const tb = $('#tbl tbody'); skeleton(tb, 10);
  const r = await api('portal', { action: 'bills' }); if (!r.ok) return empty(tb, 10, esc(r.message));
  const f = $('#fStatus').value;
  const rows = r.rows.filter(b => f === 'open' ? (b.status === 'unpaid' || b.status === 'partial') : f === 'paid' ? b.status === 'paid' : true);
  if (!rows.length) return empty(tb, 10, 'No bills to show.');
  tb.innerHTML = rows.map(b => { const open = b.status === 'unpaid' || b.status === 'partial';
    return `<tr><td><b>${esc(b.billing_period)}</b><div class="small text-muted mono">${esc(b.bill_no)}</div></td><td class="text-end num">${num(b.consumption)}</td><td class="text-end num">${num(b.water_charge)}</td><td class="text-end num">${num(b.previous_balance)}</td><td class="text-end num">${num(b.penalty)}</td>
    <td class="text-end num fw-bold">${num(b.total_amount)}</td><td class="text-end num ${b.balance > 0 ? 'text-danger' : ''}">${num(b.balance)}</td><td>${dt(b.due_date)}</td>
    <td>${sb(b.status)} ${b.is_overdue == 1 ? sb('overdue') : ''}${b.pending > 0 ? `<div class="small text-muted">${money(b.pending)} pending</div>` : ''}</td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" target="_blank" href="bill_print.php?id=${b.id}" title="Statement"><i class="fa-solid fa-print"></i></a>
    ${open ? ` <a class="btn btn-sm btn-primary" href="portal_payments.php?pay=${b.id}">Pay</a>` : ''}</td></tr>`; }).join('');
}

/* ---------------- Pay & payments ---------------- */
let openBills = [];
function fillPay() {
  const b = openBills.find(x => x.id == $('#pBill').value); if (!b) return;
  const avail = Math.max(0, b.balance - b.pending);
  $('#pAmt').value = avail.toFixed(2); $('#pAmt').max = avail.toFixed(2);
  $('#pHint').textContent = `Balance ${money(b.balance)}${b.pending > 0 ? ' · ' + money(b.pending) + ' already pending' : ''}. You may pay a partial amount.`;
}
async function payments() {
  const rb = await api('portal', { action: 'bills' });
  openBills = (rb.rows || []).filter(b => (b.status === 'unpaid' || b.status === 'partial') && b.balance - b.pending > 0);
  if (!openBills.length) { $('#noBills').classList.remove('d-none'); $('#payBody').classList.add('d-none'); }
  else {
    $('#noBills').classList.add('d-none'); $('#payBody').classList.remove('d-none');
    $('#pBill').innerHTML = openBills.map(b => `<option value="${b.id}">${esc(b.billing_period)} · ${esc(b.bill_no)} · balance ${money(b.balance)}</option>`).join('');
    const pre = new URLSearchParams(location.search).get('pay'); if (pre && openBills.some(b => b.id == pre)) $('#pBill').value = pre;
    $('#pDate').value = today; $('#pDate').max = today; fillPay();
  }
  loadHistory();
}
async function loadHistory() {
  const tb = $('#tbl tbody'); skeleton(tb, 7);
  const r = await api('portal', { action: 'payments' }); if (!r.ok) return empty(tb, 7, esc(r.message));
  const f = $('#fStatus').value, rows = r.rows.filter(p => !f || p.status === f);
  if (!rows.length) return empty(tb, 7, 'No payments yet.');
  tb.innerHTML = rows.map(p => {
    const rej = p.status === 'rejected' && p.remarks ? `<div class="small text-danger">${esc((p.remarks.match(/\[Rejected: (.*?)\]/) || [])[1] || '')}</div>` : '';
    return `<tr><td class="mono small">${esc(p.reference_no)}${p.external_ref ? `<div class="text-muted">${esc(p.external_ref)}</div>` : ''}</td><td>${dt(p.payment_date)}</td><td class="small"><span class="mono">${esc(p.bill_no)}</span><div class="text-muted">${esc(p.billing_period)}</div></td><td>${esc(p.method)}</td>
    <td class="text-end num fw-bold">${money(p.amount)}</td><td>${sb(p.status)}${p.status === 'pending' ? '<div class="small text-muted">Awaiting cashier</div>' : ''}${rej}</td>
    <td class="text-end text-nowrap">${p.has_proof == 1 ? `<a href="proof.php?id=${p.id}" target="_blank" class="btn btn-sm btn-outline-secondary" title="My proof"><i class="fa-solid fa-paperclip"></i></a>` : ''}
    ${p.status === 'verified' ? ` <a href="receipt.php?id=${p.id}" target="_blank" class="btn btn-sm btn-outline-primary" title="Receipt"><i class="fa-solid fa-print"></i></a>` : ''}</td></tr>`; }).join('');
}

/* ---------------- Complaints ---------------- */
async function complaints() {
  const box = $('#list'); box.innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm"></span> Loading…</div>';
  const r = await api('portal', { action: 'complaints_list', status: $('#fStatus').value }); if (!r.ok) { box.textContent = r.message; return; }
  if (!$('#cPhone').value) { $('#cPhone').value = r.defaults.contact_no || ''; $('#cMail').value = r.defaults.email || ''; $('#cLoc').value = r.defaults.address || ''; }
  box.innerHTML = r.rows.length ? r.rows.map(c => `<div class="cmp-item"><div class="d-flex flex-wrap gap-2 align-items-center mb-1"><b class="mono">${esc(c.ticket_no)}</b>${sb(c.status)}<span class="badge text-bg-light border">${esc(c.category)}</span><span class="small text-muted ms-auto">Sent ${dt(c.created_at)}</span></div>
    <div class="small text-muted mb-1"><i class="fa-solid fa-location-dot"></i> ${esc(c.location)} · started ${dt(c.issue_date)}</div><div style="white-space:pre-wrap">${esc(c.description)}</div>
    ${c.has_photo == 1 ? `<a href="complaint_photo.php?id=${c.id}" target="_blank" class="small d-inline-block mt-1"><i class="fa-solid fa-image"></i> View my photo</a>` : ''}
    <div class="cmp-reply ${c.admin_notes ? '' : 'muted'}"><i class="fa-solid fa-reply me-1"></i>${c.admin_notes ? `<b>Staff response:</b> ${esc(c.admin_notes)}` : (c.status === 'new' ? 'Received. Our staff will review it soon.' : 'Being handled by our staff.')}${c.resolved_at ? `<div class="small text-muted mt-1">Resolved ${dt(c.resolved_at)}</div>` : ''}</div></div>`).join('') : '<div class="text-muted text-center py-4">No complaints yet.</div>';
}

/* ---------------- Account ---------------- */
async function account() {
  const r = await api('portal', { action: 'summary' }); if (!r.ok) return toast(r.message, 'error'); const m = r.me;
  $('#acct').innerHTML = [['Name', m.full_name], ['Account no.', `<span class="mono">${esc(m.account_no)}</span>`], ['Meter no.', `<span class="mono">${esc(m.meter_no || '—')}</span>`], ['Connection type', m.type], ['Address', m.address], ['Status', sb(m.status)]]
    .map(([k, v]) => `<div class="list-row"><span class="text-muted">${k}</span><span class="text-end">${k === 'Name' || k === 'Address' || k === 'Connection type' ? esc(v) : v}</span></div>`).join('');
  $('#aPhone').value = m.contact_no || ''; $('#aMail').value = m.email || '';
}

/* ---------------- wiring ---------------- */
const submit = (form, file, after) => form.onsubmit = async e => {
  e.preventDefault(); const b = form.querySelector('.btn-primary'); formBusy(b, true);
  const r = await api(file, new FormData(form)); formBusy(b, false);
  toast(r.message || 'Done', r.ok ? 'success' : 'error'); if (r.ok) after(r);
};
if (page === 'overview') overview();
if (page === 'bills') { bills(); $('#fStatus').onchange = bills; }
if (page === 'payments') {
  payments(); $('#fStatus').onchange = loadHistory; $('#pBill').onchange = fillPay;
  submit($('#fPay'), 'portal', () => { $('#fPay').reset(); payments(); });
}
if (page === 'complaints') {
  $('#cDate').value = today; $('#cDate').max = today; complaints(); $('#fStatus').onchange = complaints;
  submit($('#fCmp'), 'portal', () => { const k = ['cPhone', 'cMail', 'cLoc'].map(i => $('#' + i).value); $('#fCmp').reset(); $('#cPhone').value = k[0]; $('#cMail').value = k[1]; $('#cLoc').value = k[2]; $('#cDate').value = today; complaints(); });
}
if (page === 'account') {
  account(); submit($('#fContact'), 'portal', account); submit($('#fPw'), 'portal', () => $('#fPw').reset());
}

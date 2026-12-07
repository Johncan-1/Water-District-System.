const st = { page: 1 }, tb = $('#tbl tbody');
const mPay = new bootstrap.Modal('#mPay'), mVer = new bootstrap.Modal('#mVer');
let verId = null, picked = null;
async function load() {
  skeleton(tb, 9);
  const r = await api('payments', { action: 'list', search: $('#q').value, status: $('#fStatus').value, method: $('#fMethod').value, from: $('#fFrom').value, to: $('#fTo').value, page: st.page });
  if (!r.ok) return empty(tb, 9, esc(r.message));
  if (!r.rows.length) empty(tb, 9); else tb.innerHTML = r.rows.map(p => `<tr>
    <td class="mono small">${esc(p.reference_no)}</td><td>${esc(p.payment_date)}</td><td><b>${esc(p.full_name)}</b><div class="small text-muted mono">${esc(p.account_no)}</div></td>
    <td class="mono small">${esc(p.bill_no)}<div class="text-muted">${esc(p.billing_period)}</div></td><td>${esc(p.method)}${p.external_ref ? `<div class="small text-muted mono">${esc(p.external_ref)}</div>` : ''}</td>
    <td class="text-end num fw-bold">${money(p.amount)}</td><td>${badge(p.status)}${p.verified_name ? `<div class="small text-muted">${esc(p.verified_name)}</div>` : ''}</td>
    <td>${p.proof_file ? `<a href="proof.php?id=${p.id}" target="_blank"><i class="fa-solid fa-paperclip"></i> View</a>` : '—'}</td>
    <td class="text-end text-nowrap">${p.status === 'pending' ? `<button class="btn btn-sm btn-warning" onclick='openVer(${JSON.stringify(p)})'><i class="fa-solid fa-user-check"></i> Review</button>` : ''}
    ${p.status === 'verified' ? `<a class="btn btn-sm btn-outline-primary" href="receipt.php?id=${p.id}" target="_blank" title="Print receipt"><i class="fa-solid fa-print"></i></a>` : ''}</td></tr>`).join('');
  $('#count').textContent = `${r.total} transaction(s)`;
  $('#sum').innerHTML = `Verified: <b class="num text-success">${money(r.sum.verified)}</b> · Pending verification: <b class="num text-warning">${money(r.sum.pending)}</b> <span class="text-muted">(for this filter)</span>`;
  st.page = r.page; pager($('#pager'), r.page, r.pages, p => { st.page = p; load(); });
}
$('#q').oninput = debounce(() => { st.page = 1; load(); });
['#fStatus', '#fMethod', '#fFrom', '#fTo'].forEach(s => $(s).onchange = () => { st.page = 1; load(); });

/* ---- record payment ---- */
const toggleOnline = () => { const on = $('#pMethod').value !== 'Cash'; $$('.online').forEach(e => e.classList.toggle('d-none', !on)); };
$('#pMethod').onchange = toggleOnline;
function openPay(search = '') {
  $('#fPay').reset(); picked = null; $('#pBill').value = ''; $('#pPicked').classList.add('d-none'); $('#pDate').value = new Date().toISOString().slice(0, 10);
  toggleOnline(); $('#pSearch').value = search; $('#pResults').innerHTML = '<div class="it text-muted">Type to search unpaid bills…</div>'; mPay.show();
  if (search) searchBills();
}
async function searchBills() {
  const s = $('#pSearch').value.trim(), box = $('#pResults');
  if (s.length < 2) { box.innerHTML = '<div class="it text-muted">Type at least 2 characters…</div>'; return; }
  const r = await api('payments', { action: 'payable', search: s });
  box.innerHTML = r.rows.length ? r.rows.map(b => `<div class="it" data-b='${esc(JSON.stringify(b))}'><div class="d-flex justify-content-between"><b>${esc(b.full_name)} <span class="mono small text-muted">${esc(b.account_no)}</span></b><span class="num text-danger">${money(b.balance)}</span></div><div class="small text-muted">${esc(b.bill_no)} · ${esc(b.billing_period)} · due ${esc(b.due_date)}${b.pending > 0 ? ' · ' + money(b.pending) + ' pending' : ''}</div></div>`).join('') : '<div class="it text-muted">No unpaid bills found.</div>';
  $$('.it[data-b]', box).forEach(el => el.onclick = () => {
    picked = JSON.parse(el.dataset.b); $('#pBill').value = picked.id;
    const avail = Math.max(0, picked.balance - picked.pending);
    $('#pAmt').value = avail.toFixed(2); $('#pAmt').max = avail.toFixed(2);
    $('#pPicked').classList.remove('d-none'); $('#pPicked').innerHTML = `<b>${esc(picked.full_name)}</b> · ${esc(picked.bill_no)} · payable now: <b class="num">${money(avail)}</b>`;
    $$('.it', box).forEach(x => x.classList.remove('sel')); el.classList.add('sel');
  });
}
$('#pSearch').oninput = debounce(searchBills, 300);
$('#btnPay').onclick = () => openPay();
$('#fPay').onsubmit = async e => {
  e.preventDefault(); if (!$('#pBill').value) return toast('Select the bill being paid.', 'error');
  const b = $('#fPay .btn-primary'); formBusy(b, true);
  const r = await api('payments', new FormData(e.target)); formBusy(b, false);
  if (r.ok) {
    toast(r.message, r.status === 'pending' ? 'warning' : 'success'); mPay.hide(); load();
    if (r.status === 'verified' && confirm('Print the official receipt now?')) window.open('receipt.php?id=' + r.id, '_blank');
  } else toast(r.message, 'error');
};

/* ---- verification ---- */
window.openVer = p => {
  verId = p.id; $('#vRemarks').value = '';
  $('#vInfo').innerHTML = `<div class="list-row"><span>Reference</span><b class="mono">${esc(p.reference_no)}</b></div><div class="list-row"><span>Consumer</span><b>${esc(p.full_name)}</b></div>
   <div class="list-row"><span>Bill</span><b class="mono">${esc(p.bill_no)}</b></div><div class="list-row"><span>Method / Txn ref</span><b>${esc(p.method)} · ${esc(p.external_ref || '—')}</b></div>
   <div class="list-row"><span>Amount</span><b class="num">${money(p.amount)}</b></div>${p.proof_file ? `<a href="proof.php?id=${p.id}" target="_blank" class="btn btn-sm btn-outline-primary mt-2"><i class="fa-solid fa-image"></i> Open proof of payment</a>` : ''}`;
  mVer.show();
};
const decide = async d => {
  const r = await api('payments', { action: 'verify', id: verId, decision: d, remarks: $('#vRemarks').value });
  if (r.ok) { toast(r.message); mVer.hide(); load(); } else toast(r.message, 'error');
};
$('#vOk').onclick = () => confirm('Confirm that the funds were received and the proof matches?') && decide('verify');
$('#vReject').onclick = () => decide('reject');

const pre = new URLSearchParams(location.search).get('pay');
const ps = new URLSearchParams(location.search).get('status'); if (ps && $('#fStatus')) $('#fStatus').value = ps;
load(); if (pre) openPay(pre);

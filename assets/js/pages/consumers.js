const isAdmin = document.body.dataset.role === 'admin';
const st = { page: 1, sort: 'created_at', dir: 'desc' };
const tb = $('#tbl tbody');
async function load() {
  skeleton(tb, 8);
  const r = await api('consumers', { action: 'list', search: $('#q').value, status: $('#fStatus').value, type: $('#fType').value, ...st });
  if (!r.ok) return empty(tb, 8, esc(r.message));
  st.page = r.page;
  if (!r.rows.length) empty(tb, 8); else tb.innerHTML = r.rows.map(c => `<tr>
    <td class="mono small">${esc(c.account_no)}</td><td><b>${esc(c.full_name)}</b><div class="small text-muted">${esc(c.address)}</div></td>
    <td class="mono small">${esc(c.meter_no || '—')}</td><td>${esc(c.connection_type)}</td><td class="small">${esc(c.contact_no)}</td>
    <td class="text-end num ${c.balance > 0 ? 'text-danger' : ''}">${money(c.balance)}</td><td>${badge(c.status)}</td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="consumer_view.php?id=${c.id}" title="View profile"><i class="fa-solid fa-eye"></i></a>
    ${isAdmin ? `<button class="btn btn-sm btn-outline-secondary" onclick="edit(${c.id})" title="Edit"><i class="fa-solid fa-pen"></i></button>
    <button class="btn btn-sm btn-outline-${c.status === 'active' ? 'danger' : 'success'}" onclick="toggle(${c.id},'${c.status}')" title="${c.status === 'active' ? 'Deactivate' : 'Activate'}"><i class="fa-solid fa-power-off"></i></button>` : ''}</td></tr>`).join('');
  $('#count').textContent = `${r.total} consumer(s)`;
  pager($('#pager'), r.page, r.pages, p => { st.page = p; load(); });
}
setupSort($('#tbl'), st, load);
$('#q').oninput = debounce(() => { st.page = 1; load(); });
$('#fStatus').onchange = $('#fType').onchange = () => { st.page = 1; load(); };
if (isAdmin) {
  const mdl = new bootstrap.Modal('#mdl');
  $('#btnNew').onclick = () => { $('#frm').reset(); $('#f_id').value = ''; $('#f_acct').value = 'Auto-generated'; $('#mTitle').textContent = 'Register Consumer'; mdl.show(); };
  window.edit = async id => {
    const r = await api('consumers', { action: 'get', id }); if (!r.ok) return toast(r.message, 'error');
    const c = r.row; $('#frm').reset(); $('#f_id').value = c.id; $('#f_acct').value = c.account_no;
    ['full_name', 'address', 'contact_no', 'email', 'connection_type', 'status', 'meter_no'].forEach(k => $('#f_' + k).value = c[k] ?? '');
    $('#f_initial_reading').value = c.initial_reading ?? 0; $('#mTitle').textContent = 'Edit Consumer'; mdl.show();
  };
  window.toggle = async (id, s) => {
    if (!confirm(`${s === 'active' ? 'Deactivate' : 'Activate'} this water connection?`)) return;
    const r = await api('consumers', { action: 'toggle', id }); toast(r.message, r.ok ? 'success' : 'error'); load();
  };
  $('#frm').onsubmit = async e => {
    e.preventDefault(); const b = $('#frm .btn-primary'); formBusy(b, true);
    const r = await api('consumers', new FormData(e.target)); formBusy(b, false);
    if (r.ok) { toast(`${r.message} (${r.account_no})`); mdl.hide(); load(); } else toast(r.message, 'error');
  };
}
load();

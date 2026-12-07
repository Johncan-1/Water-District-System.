const mRate = new bootstrap.Modal('#mRate'), mUser = new bootstrap.Modal('#mUser');
async function loadAll() {
  const r = await api('settings', { action: 'get_all' }); if (!r.ok) return toast(r.message, 'error');
  $('#tblRates tbody').innerHTML = r.rates.map(x => `<tr><td>${esc(x.connection_type)}</td><td class="text-end num">${num(x.tier_from)}</td><td class="text-end num">${x.tier_to === null ? '∞' : num(x.tier_to)}</td><td class="text-end num">${money(x.rate_per_m3)}</td>
    <td class="text-end"><button class="btn btn-sm btn-outline-secondary" onclick='editRate(${JSON.stringify(x)})'><i class="fa-solid fa-pen"></i></button> <button class="btn btn-sm btn-outline-danger" onclick="delRate(${x.id})"><i class="fa-solid fa-trash"></i></button></td></tr>`).join('');
  $('#mins').innerHTML = r.mins.map(m => `<div class="d-flex gap-2 mb-2 align-items-center"><label class="flex-fill">${esc(m.connection_type)}</label><input type="number" step="0.01" min="0" class="form-control form-control-sm" style="width:110px" value="${m.min_charge}" data-t="${esc(m.connection_type)}"><button class="btn btn-sm btn-primary" onclick="saveMin(this)">Save</button></div>`).join('');
  for (const [k, v] of Object.entries(r.settings)) { const el = $(`#fSet [name=${k}], #fProfile [name=${k}]`); if (el) el.value = v; }
  $('#logoBox').innerHTML = r.logo_url ? `<img src="${esc(r.logo_url)}" alt="Logo">` : '<i class="fa-solid fa-image text-muted"></i>';
  $('#rmLogo').checked = false; $('#logoFile').value = '';
  $('#tblUsers tbody').innerHTML = r.users.map(u => `<tr><td class="mono">${esc(u.username)}</td><td>${esc(u.full_name)}</td><td>${esc(u.role.replace('_', ' '))}</td><td>${badge(u.status)}</td><td class="small">${esc(u.last_login || '—')}</td><td class="text-end"><button class="btn btn-sm btn-outline-secondary" onclick='editUser(${JSON.stringify(u)})'><i class="fa-solid fa-pen"></i></button></td></tr>`).join('');
  $('#annList').innerHTML = r.announcements.map(a => `<div class="ann ${a.is_active == 1 ? '' : 'opacity-50'}"><div class="d-flex justify-content-between"><b>${esc(a.title)}</b><span><button class="btn btn-sm btn-link" onclick="annTog(${a.id})">${a.is_active == 1 ? 'Hide' : 'Show'}</button><button class="btn btn-sm btn-link text-danger" onclick="annDel(${a.id})">Delete</button></span></div><div class="small">${esc(a.body)}</div></div>`).join('') || '<div class="text-muted">None.</div>';
}
const done = r => { toast(r.message, r.ok ? 'success' : 'error'); if (r.ok) loadAll(); return r.ok; };
$('#btnRate').onclick = () => { $('#fRate').reset(); $('#rId').value = ''; mRate.show(); };
window.editRate = x => { $('#rId').value = x.id; $('#rType').value = x.connection_type; $('#rFrom').value = x.tier_from; $('#rTo').value = x.tier_to ?? ''; $('#rRate').value = x.rate_per_m3; mRate.show(); };
window.delRate = async id => { if (confirm('Delete this tier?')) done(await api('settings', { action: 'delete_rate', id })); };
window.saveMin = async b => done(await api('settings', { action: 'save_min', connection_type: b.previousElementSibling.dataset.t, min_charge: b.previousElementSibling.value }));
$('#fRate').onsubmit = async e => { e.preventDefault(); if (done(await api('settings', new FormData(e.target)))) mRate.hide(); };
$('#fSet').onsubmit = async e => { e.preventDefault(); done(await api('settings', new FormData(e.target))); };
$('#btnUser').onclick = () => { $('#fUser').reset(); $('#uId').value = ''; $('#uHint').textContent = 'min. 8 characters'; mUser.show(); };
window.editUser = u => { $('#fUser').reset(); $('#uId').value = u.id; $('#uName').value = u.username; $('#uFull').value = u.full_name; $('#uRole').value = u.role; $('#uStatus').value = u.status; $('#uHint').textContent = 'leave blank to keep current'; mUser.show(); };
$('#fUser').onsubmit = async e => { e.preventDefault(); if (done(await api('settings', new FormData(e.target)))) mUser.hide(); };
$('#fAnn').onsubmit = async e => { e.preventDefault(); if (done(await api('settings', new FormData(e.target)))) e.target.reset(); };
window.annTog = async id => done(await api('settings', { action: 'announcement_toggle', id }));
window.annDel = async id => { if (confirm('Delete announcement?')) done(await api('settings', { action: 'announcement_delete', id })); };
async function loadLogs() {
  const r = await api('settings', { action: 'logs', module: $('#lMod').value });
  $('#tblLogs tbody').innerHTML = (r.rows || []).map(l => `<tr><td class="small text-nowrap">${esc(l.created_at)}</td><td>${esc(l.username || '')}</td><td>${esc(l.module)}</td><td>${esc(l.action)}</td><td class="small">${esc(l.details || '')}</td></tr>`).join('');
}
$('#lMod').onchange = loadLogs;
document.querySelector('[data-bs-target="#tLogs"]').addEventListener('shown.bs.tab', loadLogs);
loadAll();
$('#logoFile').onchange = e => { const f = e.target.files[0]; if (f) { $('#logoBox').innerHTML = `<img src="${URL.createObjectURL(f)}" alt="Logo preview">`; $('#rmLogo').checked = false; } };

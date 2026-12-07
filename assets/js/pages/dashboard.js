let chC, chR;
async function load() {
  const r = await api('dashboard', { action: 'stats' });
  if (!r.ok) return toast(r.message || 'Failed to load dashboard', 'error');
  const c = r.cards, set = (id, v, s = '') => { $('#' + id).innerHTML = v; $('#' + id + '_s').textContent = s; };
  set('c_consumers', c.consumers); set('c_active', c.active); set('c_inactive', c.inactive);
  set('c_cons', num(c.consumption) + ' m³', c.last_period ? `${c.last_period}: ${num(c.last_period_m3)} m³` : 'No readings yet');
  set('c_paid', c.paid_n, money(c.paid_amt) + ' settled'); set('c_unpaid', c.unpaid_n, money(c.unpaid_amt) + ' outstanding');
  set('c_pending', c.pending_n, money(c.pending_amt) + ' awaiting verification'); set('c_rev', money(c.revenue), 'verified payments');
  const cm = r.complaints, al = [];
  if (cm) { set('c_cmp_total', cm.total, 'all time'); set('c_cmp_new', cm.new_n, 'need action'); set('c_cmp_prog', cm.prog, 'being handled'); set('c_cmp_res', cm.res, 'closed'); }
  if (cm && cm.new_n > 0) al.push(`<a href="${BASE}complaints.php?status=new" class="alert alert-warning d-flex align-items-center gap-2 text-decoration-none mb-2"><i class="fa-solid fa-triangle-exclamation"></i><b>${cm.new_n} new consumer complaint${cm.new_n > 1 ? 's' : ''}</b> waiting for action<span class="ms-auto small">View <i class="fa-solid fa-arrow-right"></i></span></a>`);
  if (document.body.dataset.role !== 'meter_reader' && c.pending_n > 0) al.push(`<a href="${BASE}payments.php?status=pending" class="alert alert-info d-flex align-items-center gap-2 text-decoration-none mb-2"><i class="fa-solid fa-hourglass-half"></i><b>${c.pending_n} pending payment${c.pending_n > 1 ? 's' : ''}</b> (${money(c.pending_amt)}) awaiting verification<span class="ms-auto small">Review <i class="fa-solid fa-arrow-right"></i></span></a>`);
  $('#alerts').innerHTML = al.join('');
  const opt = (color, fill) => ({ responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#eef2f4' } }, x: { grid: { display: false } } } });
  chC?.destroy(); chR?.destroy();
  chC = new Chart($('#chCons'), { type: 'line', data: { labels: r.chart.labels, datasets: [{ data: r.chart.consumption, borderColor: '#1b7f8c', backgroundColor: 'rgba(27,127,140,.14)', fill: true, tension: .35, pointRadius: 3 }] }, options: opt() });
  chR = new Chart($('#chRev'), { type: 'bar', data: { labels: r.chart.labels, datasets: [{ data: r.chart.revenue, backgroundColor: '#3f7d58', borderRadius: 6 }] }, options: opt() });
  $('#tPay').innerHTML = r.payments.length ? r.payments.map(p => `<tr><td class="mono small">${esc(p.reference_no)}</td><td>${esc(p.full_name)}</td><td>${esc(p.method)}</td><td class="text-end num">${money(p.amount)}</td><td>${badge(p.status)}</td></tr>`).join('') : '<tr><td colspan="5" class="text-center text-muted py-3">No payments yet.</td></tr>';
  $('#odCount').textContent = r.overdue_count;
  $('#overdue').innerHTML = r.overdue.length ? r.overdue.map(o => `<div class="list-row"><div><b>${esc(o.full_name)}</b><div class="small text-muted">${esc(o.bill_no)} · due ${esc(o.due_date)}</div></div><div class="text-end"><div class="num text-danger">${money(o.balance)}</div><div class="small text-muted">${o.days} day(s) late</div></div></div>`).join('') : '<div class="text-muted">No overdue bills 🎉</div>';
  $('#recentC').innerHTML = r.consumers.length ? r.consumers.map(x => `<div class="list-row"><div><b>${esc(x.full_name)}</b><div class="small text-muted">${esc(x.account_no)} · ${esc(x.connection_type)}</div></div><div class="small text-muted">${esc(x.created_at.slice(0, 10))}</div></div>`).join('') : '<div class="text-muted">None yet.</div>';
  $('#recentR').innerHTML = r.readings.length ? r.readings.map(x => `<div class="list-row"><div><b>${esc(x.full_name)}</b><div class="small text-muted">${esc(x.meter_no)} · ${esc(x.billing_period)}</div></div><div class="num">${num(x.consumption)} m³ ${x.is_high == 1 ? badge('high') : ''}</div></div>`).join('') : '<div class="text-muted">No readings yet.</div>';
  $('#ann').innerHTML = r.announcements.length ? r.announcements.map(a => `<div class="ann"><b>${esc(a.title)}</b><div class="small">${esc(a.body)}</div><div class="small text-muted">${esc(a.created_at.slice(0, 10))}</div></div>`).join('') : '<div class="text-muted">No announcements.</div>';
}
load(); setInterval(load, 60000);

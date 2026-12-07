let ch, last = null;
const d = new Date(); $('#to').value = d.toISOString().slice(0, 10); $('#from').value = d.getFullYear() + '-01-01';
const fmt = (v, t) => t === 'money' ? money(v) : t === 'num' ? num(v) : t === 'int' ? Number(v || 0).toLocaleString() : esc(v ?? '');
async function run() {
  const b = $('#run'); formBusy(b, true);
  const r = await api('reports', { action: 'run', type: $('#type').value, from: $('#from').value, to: $('#to').value }); formBusy(b, false);
  if (!r.ok) return toast(r.message, 'error');
  last = r; $('#rTitle').textContent = r.title; $('#rSub').textContent = `${r.from} to ${r.to} · generated ${new Date().toLocaleString()}`;
  $('#tbl thead').innerHTML = '<tr>' + r.cols.map(c => `<th class="${c.t !== 'text' ? 'text-end' : ''}">${esc(c.l)}</th>`).join('') + '</tr>';
  $('#tbl tbody').innerHTML = r.rows.length ? r.rows.map(row => '<tr>' + r.cols.map(c => `<td class="${c.t !== 'text' ? 'text-end num' : ''}">${fmt(row[c.k], c.t)}</td>`).join('') + '</tr>').join('') : `<tr><td colspan="${r.cols.length}" class="text-center text-muted py-4">No data for the selected range.</td></tr>`;
  $('#tbl tfoot').innerHTML = r.rows.length && r.cols.some(c => c.sum) ? '<tr class="fw-bold">' + r.cols.map((c, i) => `<td class="${c.t !== 'text' ? 'text-end num' : ''}">${i === 0 ? 'Total' : c.sum ? fmt(r.rows.reduce((s, x) => s + Number(x[c.k] || 0), 0), c.t) : ''}</td>`).join('') + '</tr>' : '';
  ch?.destroy(); $('#chartWrap').classList.toggle('d-none', !r.chart || !r.rows.length);
  if (r.chart && r.rows.length) ch = new Chart($('#ch'), { type: 'bar', data: { labels: r.chart.labels, datasets: [{ label: r.chart.label, data: r.chart.data, backgroundColor: '#1b7f8c', borderRadius: 6 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } } });
}
$('#run').onclick = run; $('#type').onchange = run;
$('#csv').onclick = () => {
  if (!last || !last.rows.length) return toast('Generate a report with data first.', 'warning');
  const q = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const out = [last.cols.map(c => q(c.l)).join(',')].concat(last.rows.map(r => last.cols.map(c => q(r[c.k])).join(','))).join('\r\n');
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + out], { type: 'text/csv' })); a.download = last.title.replace(/\W+/g, '_') + '.csv'; a.click();
};
run();

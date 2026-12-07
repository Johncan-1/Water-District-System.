let qr;
function drawQR() {
  const url = $('#qrUrl').value.trim() || $('#qrBox').dataset.url;
  $('#qrText').textContent = url;
  $('#qrBox').innerHTML = '';
  if (!window.QRCode) return;
  qr = new QRCode($('#qrBox'), { text: url, width: 300, height: 300, correctLevel: QRCode.CorrectLevel.M });
  setTimeout(() => { const c = $('#qrBox canvas'); if (c) $('#btnDl').href = c.toDataURL('image/png'); }, 50);
}
const lib = document.createElement('script');
lib.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
lib.onload = drawQR;
lib.onerror = () => { $('#qrBox').innerHTML = '<div class="text-danger small p-3">The QR library could not load. Check your internet connection and refresh.</div>'; };
document.head.appendChild(lib);
$('#qrUrl').addEventListener('input', debounce(drawQR, 300));
$('#btnPrint').onclick = () => window.print();
const lan = $('#useLan'); if (lan) lan.onclick = ev => { ev.preventDefault(); $('#qrUrl').value = lan.dataset.url; drawQR(); };

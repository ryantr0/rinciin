import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import QRCode from 'qrcode';

Alpine.plugin(collapse);

window.Alpine = Alpine;
window.QRCode = QRCode;

window.formatRupiah = function (value) {
    const num = parseInt(String(value ?? '').replace(/[^0-9]/g, ''), 10);
    if (Number.isNaN(num)) {
        return '';
    }
    return num.toLocaleString('id-ID');
};

window.parseRupiah = function (value) {
    const num = parseInt(String(value ?? '').replace(/[^0-9]/g, ''), 10);
    return Number.isNaN(num) ? 0 : num;
};

window.renderRinciinQr = async function (canvasId, payload) {
    const el = document.getElementById(canvasId);
    if (!el || !payload) {
        return;
    }
    await QRCode.toCanvas(el, payload, {
        width: 240,
        margin: 2,
        color: {
            dark: '#18181B',
            light: '#FFFFFF',
        },
    });
};

window.downloadRinciinQrPng = function (canvasId, filename = 'rinciin-qris-12000.png') {
    const canvas = document.getElementById(canvasId);
    if (!canvas) {
        return;
    }
    const link = document.createElement('a');
    link.download = filename;
    link.href = canvas.toDataURL('image/png');
    link.click();
};

Alpine.start();

import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import QRCode from 'qrcode';
import Swal from 'sweetalert2';
import Chart from 'chart.js/auto';
import { initLandingMotion } from './landing-motion';

Alpine.plugin(collapse);

window.Alpine = Alpine;
window.QRCode = QRCode;
window.Swal = Swal;

function getRinciinThemeState() {
    const root = document.documentElement;
    const mode = root.dataset.rinciinMode === 'dark' ? 'dark' : 'light';
    const theme = root.dataset.rinciinTheme || 'shopeefood';
    const iconColors = {
        shopeefood: '#EA580C',
        gofood: '#EE2737',
        grabfood: '#00B14F',
        maximfood: mode === 'dark' ? '#FACC15' : '#CA8A04',
    };

    return {
        mode,
        theme,
        editIconColor: iconColors[theme] || '#EA580C',
        deleteIconColor: mode === 'dark' ? '#F87171' : '#DC2626',
        backdrop: mode === 'dark' ? 'rgba(0, 0, 0, 0.72)' : 'rgba(24, 24, 27, 0.42)',
    };
}

function buildRinciinSwal(mode) {
    const isDelete = mode === 'delete';
    const state = getRinciinThemeState();

    return Swal.mixin({
        buttonsStyling: false,
        reverseButtons: true,
        focusCancel: isDelete,
        backdrop: state.backdrop,
        showCancelButton: true,
        cancelButtonText: 'Batal',
        customClass: {
            container: 'rinciin-swal-container',
            popup: `rinciin-swal-popup ${isDelete ? 'rinciin-swal-delete' : 'rinciin-swal-edit'}`,
            title: 'rinciin-swal-title',
            htmlContainer: 'rinciin-swal-text',
            actions: 'rinciin-swal-actions',
            confirmButton: isDelete ? 'rinciin-swal-confirm-delete' : 'rinciin-swal-confirm-edit',
            cancelButton: 'rinciin-swal-cancel',
            icon: 'rinciin-swal-icon',
        },
    });
}

window.setRinciinAppearance = async function ({ mode, theme } = {}) {
    const root = document.documentElement;
    const nextMode = mode === 'dark' ? 'dark' : (mode === 'light' ? 'light' : (root.dataset.rinciinMode === 'dark' ? 'dark' : 'light'));
    const validThemes = ['shopeefood', 'gofood', 'grabfood', 'maximfood'];
    const nextTheme = validThemes.includes(theme) ? theme : (root.dataset.rinciinTheme || 'shopeefood');

    root.dataset.rinciinMode = nextMode;
    root.dataset.rinciinTheme = nextTheme;
    root.style.colorScheme = nextMode;

    window.dispatchEvent(new CustomEvent('rinciin-appearance-changed', {
        detail: { mode: nextMode, theme: nextTheme },
    }));

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const endpoint = document.querySelector('meta[name="rinciin-appearance-url"]')?.getAttribute('content') || '/app/profil/tampilan';
    try {
        const res = await fetch(endpoint, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({
                appearance_mode: nextMode,
                theme_color: nextTheme,
            }),
        });
        return res.ok ? await res.json() : null;
    } catch (e) {
        return null;
    }
};

window.rinciinConfirm = async function ({
    mode = 'edit',
    title = '',
    text = '',
    confirmText = '',
} = {}) {
    const isDelete = mode === 'delete';
    const state = getRinciinThemeState();

    return buildRinciinSwal(mode).fire({
        icon: isDelete ? 'warning' : 'question',
        iconColor: isDelete ? state.deleteIconColor : state.editIconColor,
        title: title || (isDelete ? 'Hapus Data Ini?' : 'Simpan Perubahan?'),
        text: text || (isDelete
            ? 'Data yang dihapus tidak bisa dikembalikan.'
            : 'Pastikan data yang Anda ubah sudah sesuai.'),
        confirmButtonText: confirmText || (isDelete ? 'Ya, Hapus' : 'Ya, Simpan'),
    });
};

function resolveFormConfirmMode(form) {
    const explicit = form.dataset.swalConfirm;
    if (explicit === 'off' || explicit === 'none') {
        return null;
    }
    if (explicit === 'delete' || explicit === 'edit') {
        return explicit;
    }
    const methodField = form.querySelector('input[name="_method"]');
    const spoofed = (methodField?.value || '').toUpperCase();
    if (spoofed === 'DELETE') {
        return 'delete';
    }
    if (spoofed === 'PUT' || spoofed === 'PATCH') {
        return 'edit';
    }
    return null;
}

function submitDeleteRequest(actionUrl) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = actionUrl;
    form.style.display = 'none';
    form.dataset.swalConfirmed = '1';

    const tokenInput = document.createElement('input');
    tokenInput.type = 'hidden';
    tokenInput.name = '_token';
    tokenInput.value = token;
    form.appendChild(tokenInput);

    const methodInput = document.createElement('input');
    methodInput.type = 'hidden';
    methodInput.name = '_method';
    methodInput.value = 'DELETE';
    form.appendChild(methodInput);

    document.body.appendChild(form);
    form.submit();
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.__rinciinCompressingPromise) {
        event.preventDefault();
        event.stopPropagation();
        await form.__rinciinCompressingPromise;
        form.__rinciinCompressingPromise = null;
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
        return;
    }

    if (form.dataset.swalConfirmed === '1') {
        return;
    }

    const mode = resolveFormConfirmMode(form);
    if (!mode) {
        return;
    }

    if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
        form.reportValidity();
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    const result = await window.rinciinConfirm({
        mode,
        title: form.dataset.swalTitle || '',
        text: form.dataset.swalText || '',
        confirmText: form.dataset.swalConfirmText || '',
    });

    if (result.isConfirmed) {
        form.dataset.swalConfirmed = '1';
        form.submit();
    }
}, true);

document.addEventListener('click', async (event) => {
    const trigger = event.target instanceof Element
        ? event.target.closest('[data-swal-destroy-url]')
        : null;

    if (!trigger) {
        return;
    }

    const destroyUrl = trigger.getAttribute('data-swal-destroy-url');
    if (!destroyUrl) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    const result = await window.rinciinConfirm({
        mode: 'delete',
        title: trigger.getAttribute('data-swal-title') || 'Hapus Data Ini?',
        text: trigger.getAttribute('data-swal-text') || 'Data yang dihapus tidak bisa dikembalikan.',
        confirmText: trigger.getAttribute('data-swal-confirm-text') || 'Ya, Hapus',
    });

    if (result.isConfirmed) {
        submitDeleteRequest(destroyUrl);
    }
}, true);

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

function formatFileSizeId(bytes) {
    if (!Number.isFinite(bytes) || bytes < 1024) {
        return `${Math.max(1, Math.round(bytes || 0))} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
}

function canvasToBlob(canvas, mime, quality) {
    return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), mime, quality);
    });
}

async function decodeImageSource(file) {
    if (typeof createImageBitmap === 'function') {
        try {
            return await createImageBitmap(file);
        } catch (e) {
            // Fallback to HTMLImageElement below
        }
    }

    return await new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            resolve(img);
        };
        img.onerror = (err) => {
            URL.revokeObjectURL(url);
            reject(err);
        };
        img.src = url;
    });
}

async function compressImageFile(file, maxDimension = 1200) {
    if (!file || !file.type || !file.type.startsWith('image/') || file.type === 'image/svg+xml') {
        return { file, originalSize: file?.size || 0, finalSize: file?.size || 0, compressed: false };
    }

    let source;
    try {
        source = await decodeImageSource(file);
    } catch (e) {
        return { file, originalSize: file.size, finalSize: file.size, compressed: false };
    }

    const origW = source.width || source.naturalWidth || 0;
    const origH = source.height || source.naturalHeight || 0;
    if (!origW || !origH) {
        if (typeof source.close === 'function') source.close();
        return { file, originalSize: file.size, finalSize: file.size, compressed: false };
    }

    const ratio = origW > maxDimension || origH > maxDimension
        ? Math.min(maxDimension / origW, maxDimension / origH)
        : 1;
    const targetW = Math.max(1, Math.round(origW * ratio));
    const targetH = Math.max(1, Math.round(origH * ratio));

    if (ratio === 1 && file.size <= 180 * 1024) {
        if (typeof source.close === 'function') source.close();
        return { file, originalSize: file.size, finalSize: file.size, compressed: false };
    }

    const canvas = document.createElement('canvas');
    canvas.width = targetW;
    canvas.height = targetH;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        if (typeof source.close === 'function') source.close();
        return { file, originalSize: file.size, finalSize: file.size, compressed: false };
    }

    ctx.drawImage(source, 0, 0, targetW, targetH);
    if (typeof source.close === 'function') {
        source.close();
    }

    const maxBytes = 380 * 1024;
    const qualities = [0.82, 0.72, 0.6];
    let bestBlob = null;

    for (const q of qualities) {
        let blob = await canvasToBlob(canvas, 'image/webp', q);
        if (!blob || blob.type !== 'image/webp') {
            blob = await canvasToBlob(canvas, 'image/jpeg', q);
        }
        if (blob) {
            bestBlob = blob;
            if (blob.size <= maxBytes) {
                break;
            }
        }
    }

    if (!bestBlob || (ratio === 1 && bestBlob.size >= file.size)) {
        return { file, originalSize: file.size, finalSize: file.size, compressed: false };
    }

    const ext = bestBlob.type === 'image/webp' ? 'webp' : 'jpg';
    const baseName = (file.name || 'foto').replace(/\.[^.]+$/, '') || 'foto';
    const compressedFile = new File([bestBlob], `${baseName}.${ext}`, {
        type: bestBlob.type,
        lastModified: Date.now(),
    });

    return {
        file: compressedFile,
        originalSize: file.size,
        finalSize: compressedFile.size,
        compressed: true,
    };
}

function initRinciinAutoImageCompression() {
    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.hasAttribute('data-rinciin-compress-image')) {
            return;
        }

        const rawFile = input.files?.[0];
        const statusEl = input.closest('div')?.parentElement?.querySelector('[data-rinciin-compress-status]')
            || input.parentElement?.querySelector('[data-rinciin-compress-status]');
        if (!rawFile) {
            if (statusEl) {
                statusEl.textContent = 'Foto ukuran besar otomatis diperkecil agar hemat penyimpanan.';
            }
            return;
        }

        const mode = input.getAttribute('data-rinciin-compress-image');
        const maxDim = mode === 'avatar' ? 800 : 1200;
        const form = input.form;

        if (statusEl) {
            statusEl.textContent = `Mengompres foto (${formatFileSizeId(rawFile.size)})...`;
        }

        const task = compressImageFile(rawFile, maxDim).then((res) => {
            if (res.compressed && typeof DataTransfer === 'function') {
                const dt = new DataTransfer();
                dt.items.add(res.file);
                input.files = dt.files;
                if (statusEl) {
                    statusEl.textContent = `Foto dikompres otomatis: ${formatFileSizeId(res.originalSize)} -> ${formatFileSizeId(res.finalSize)}`;
                }
            } else if (statusEl) {
                statusEl.textContent = `Foto siap disimpan (${formatFileSizeId(res.finalSize)}).`;
            }
        }).catch(() => {
            if (statusEl) {
                statusEl.textContent = `Foto siap diproses otomatis di server (${formatFileSizeId(rawFile.size)}).`;
            }
        }).finally(() => {
            if (form && form.__rinciinCompressingPromise === task) {
                form.__rinciinCompressingPromise = null;
            }
        });

        if (form) {
            form.__rinciinCompressingPromise = task;
        }
    });
}

const rinciinCharts = [];

window.copyRinciinLink = async function (text, buttonEl) {
    try {
        await navigator.clipboard.writeText(text);
    } catch (e) {
        const tmp = document.createElement('textarea');
        tmp.value = text;
        tmp.style.position = 'fixed';
        tmp.style.opacity = '0';
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        document.body.removeChild(tmp);
    }
    if (buttonEl) {
        const prev = buttonEl.textContent;
        buttonEl.textContent = 'Tersalin!';
        setTimeout(() => { buttonEl.textContent = prev; }, 1600);
    }
};

function getAdsChartPalette() {
    const root = document.documentElement;
    const isDark = root.dataset.rinciinMode === 'dark';
    const theme = root.dataset.rinciinTheme || 'shopeefood';
    const brandColors = {
        shopeefood: '#EA580C',
        gofood: '#EE2737',
        grabfood: '#00B14F',
        maximfood: isDark ? '#FACC15' : '#CA8A04',
    };
    const brand = brandColors[theme] || '#EA580C';

    return {
        isDark,
        brand,
        brandBg: `${brand}24`,
        text: isDark ? '#A1A1AA' : '#52525B',
        grid: isDark ? 'rgba(255,255,255,0.08)' : 'rgba(24,24,27,0.08)',
        unique: isDark ? '#A1A1AA' : '#71717A',
        signup: isDark ? '#4ADE80' : '#15803D',
        paid: isDark ? '#38BDF8' : '#0284C7',
    };
}

function initRinciinAdsCharts() {
    while (rinciinCharts.length > 0) {
        const old = rinciinCharts.pop();
        old?.destroy();
    }

    const nodes = document.querySelectorAll('canvas[data-rinciin-ads-chart]');
    if (nodes.length === 0) {
        return;
    }

    const palette = getAdsChartPalette();

    nodes.forEach((canvas) => {
        const raw = canvas.getAttribute('data-chart-payload') || '{}';
        let payload = {};
        try {
            payload = JSON.parse(raw);
        } catch (e) {
            return;
        }

        const chart = new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: payload.labels || [],
                datasets: [
                    {
                        label: 'Jumlah Klik',
                        data: payload.clicks || [],
                        borderColor: palette.brand,
                        backgroundColor: palette.brandBg,
                        fill: true,
                        tension: 0.32,
                        borderWidth: 2,
                        pointRadius: 2.5,
                        pointHoverRadius: 5,
                    },
                    {
                        label: 'Klik Unik',
                        data: payload.uniqueClicks || [],
                        borderColor: palette.unique,
                        borderDash: [5, 4],
                        fill: false,
                        tension: 0.32,
                        borderWidth: 1.5,
                        pointRadius: 1.5,
                        pointHoverRadius: 4,
                    },
                    {
                        label: 'Jumlah Daftar',
                        data: payload.signups || [],
                        borderColor: palette.signup,
                        backgroundColor: palette.signup,
                        fill: false,
                        tension: 0.32,
                        borderWidth: 2.2,
                        pointRadius: 3,
                        pointHoverRadius: 5.5,
                    },
                    {
                        label: 'Bayar Pro',
                        data: payload.paid || [],
                        borderColor: palette.paid,
                        backgroundColor: palette.paid,
                        fill: false,
                        tension: 0.32,
                        borderWidth: 1.8,
                        pointRadius: 2,
                        pointHoverRadius: 4.5,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: palette.isDark ? '#18181B' : '#FFFFFF',
                        titleColor: palette.isDark ? '#F4F4F5' : '#18181B',
                        bodyColor: palette.isDark ? '#D4D4D8' : '#52525B',
                        borderColor: palette.isDark ? '#27272A' : '#E4E4E7',
                        borderWidth: 1,
                        padding: 10,
                    },
                },
                scales: {
                    x: {
                        ticks: { color: palette.text, maxRotation: 0, autoSkip: true, maxTicksLimit: 10 },
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: palette.text, precision: 0 },
                        grid: { color: palette.grid },
                    },
                },
            },
        });

        rinciinCharts.push(chart);
    });
}

window.addEventListener('rinciin-appearance-changed', () => {
    initRinciinAdsCharts();
});

Alpine.start();
initLandingMotion();
initRinciinAutoImageCompression();
initRinciinAdsCharts();

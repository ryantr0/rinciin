import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import QRCode from 'qrcode';
import Swal from 'sweetalert2';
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
    try {
        const res = await fetch('/app/profil/tampilan', {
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

Alpine.start();
initLandingMotion();

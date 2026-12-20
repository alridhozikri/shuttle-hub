export const rupiah = (n) => 'Rp ' + Number(n ?? 0).toLocaleString('id-ID');
export const hh = (h) => String(h).padStart(2, '0') + ':00';
export const range = (s, e) => `${hh(s)} - ${hh(e)}`;

// Indonesian formatters (preserved for Admin views and Indonesian info notices)
export const tgl = (d) =>
    new Date(d + 'T00:00:00').toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

export const tglRingkas = (d) =>
    new Date(d + 'T00:00:00').toLocaleDateString('id-ID', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    });

// English UI formatters for Client views
export const dateFullEn = (d) =>
    new Date(d + 'T00:00:00').toLocaleDateString('en-US', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    });

export const dateShortEn = (d) =>
    new Date(d + 'T00:00:00').toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });

export const monthYearEn = (d) =>
    new Date(d + 'T00:00:00').toLocaleDateString('en-US', {
        month: 'long',
        year: 'numeric',
    });

export const weekdayShortEn = (d) =>
    new Date(d + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'short' });

export const tanggalAngka = (d) => new Date(d + 'T00:00:00').getDate();

export const statusLabel = {
    pending: 'Menunggu pembayaran',
    waiting_verification: 'Menunggu verifikasi',
    confirmed: 'Terkonfirmasi',
    completed: 'Selesai',
    cancelled: 'Dibatalkan',
    expired: 'Kedaluwarsa',
};

export const statusLabelEn = {
    pending: 'Pending payment',
    waiting_verification: 'Awaiting verification',
    confirmed: 'Confirmed',
    completed: 'Completed',
    cancelled: 'Cancelled',
    expired: 'Expired',
};

export const statusColor = {
    pending: 'bg-amber-100 text-amber-900',
    waiting_verification: 'bg-sky-100 text-sky-900',
    confirmed: 'bg-lime text-deep',
    completed: 'bg-sage-soft text-sage',
    cancelled: 'bg-red-100 text-red-800',
    expired: 'bg-sage-soft text-sage',
};

export const statusVariant = {
    pending: 'warning',
    waiting_verification: 'info',
    confirmed: 'lime',
    completed: 'muted',
    cancelled: 'danger',
    expired: 'muted',
};

export const localDate = (d = new Date()) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

export const addDays = (baseYmd, offset) => {
    const d = new Date(baseYmd + 'T00:00:00');
    d.setDate(d.getDate() + offset);
    return localDate(d);
};

export const courtCode = (name, idx = 0) => {
    const m = String(name || '').match(/\d+/);
    const num = m ? Number(m[0]) : idx + 1;
    return `Court ${String(num).padStart(2, '0')}`;
};

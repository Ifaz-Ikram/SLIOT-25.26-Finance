export const formatMoney = (amount) => {
    if (amount === null || amount === undefined || amount === '') return 'Rs. 0';
    return 'Rs. ' + new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
};

const DATE_ONLY_RE = /^(\d{4})-(\d{2})-(\d{2})$/;

const parseDateValue = (value) => {
    if (value === null || value === undefined || value === '') return null;
    if (value instanceof Date) return Number.isNaN(value.getTime()) ? null : value;
    if (typeof value === 'string') {
        const match = value.match(DATE_ONLY_RE);
        if (match) {
            const year = Number(match[1]);
            const month = Number(match[2]);
            const day = Number(match[3]);
            const date = new Date(year, month - 1, day);
            return Number.isNaN(date.getTime()) ? null : date;
        }
    }
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? null : date;
};

const pad2 = (num) => String(num).padStart(2, '0');

export const formatDate = (value) => {
    const date = parseDateValue(value);
    if (!date) return '—';
    return `${pad2(date.getDate())}/${pad2(date.getMonth() + 1)}/${date.getFullYear()}`;
};

export const formatDateTime = (value) => {
    const date = parseDateValue(value);
    if (!date) return '—';
    return `${formatDate(date)} ${pad2(date.getHours())}:${pad2(date.getMinutes())}`;
};

export const formatTime = (value) => {
    const date = parseDateValue(value);
    if (!date) return '—';
    return `${pad2(date.getHours())}:${pad2(date.getMinutes())}`;
};

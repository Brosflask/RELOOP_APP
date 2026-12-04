// Shared display helpers. Values arrive from Laravel as strings; these only format them for display.
const TIME_ZONE = 'Africa/Accra';

export function formatMoney(amount, currency = 'GHS') {
    if (amount === null || amount === undefined || amount === '') return '—';
    const value = Number(amount).toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return `${currency} ${value}`;
}

export function formatQuantity(value, unit = 'kg') {
    if (value === null || value === undefined || value === '') return '—';
    const number = Number(value).toLocaleString('en-GH', { maximumFractionDigits: 3 });
    return unit ? `${number} ${unit}` : number;
}

export function formatDate(value, withTime = false) {
    if (!value) return '—';
    const options = { day: 'numeric', month: 'short', year: 'numeric', timeZone: TIME_ZONE };
    if (withTime) Object.assign(options, { hour: 'numeric', minute: '2-digit' });
    return new Date(value).toLocaleString('en-GB', options);
}

export function labelFromValue(value) {
    if (!value) return '';
    return value.replaceAll('_', ' ').replace(/^./, (firstLetter) => firstLetter.toUpperCase());
}

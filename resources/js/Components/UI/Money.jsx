import { formatMoney } from '@/lib/format';

export default function Money({ amount, currency = 'GHS', className = '' }) {
    return <span className={`tabular-nums ${className}`}>{formatMoney(amount, currency)}</span>;
}

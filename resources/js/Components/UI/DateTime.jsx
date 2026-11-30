import { formatDate } from '@/lib/format';

export default function DateTime({ value, withTime = false, className = '' }) {
    if (!value) return <span className={className}>—</span>;
    return <time dateTime={value} className={className}>{formatDate(value, withTime)}</time>;
}

import { formatQuantity } from '@/lib/format';

export default function Quantity({ value, unit = 'kg', className = '' }) {
    return <span className={`tabular-nums ${className}`}>{formatQuantity(value, unit)}</span>;
}

import Money from './Money';
import OrderStatusBadge from './OrderStatusBadge';
import { Link } from '@inertiajs/react';

export default function OrderList({ orders, empty, otherLabel = 'Seller' }) {
    if (!orders.length) return <p className="text-sm text-gray-500">{empty}</p>;
    return (
        <ul className="divide-y divide-gray-100">
            {orders.map((order) => (
                <li key={order.id}>
                    <Link href={route('orders.show', order.id)} className="flex flex-wrap items-center justify-between gap-2 py-3 hover:bg-gray-50">
                        <div className="min-w-0">
                            <p className="truncate text-sm font-medium text-gray-900">{order.code} · {order.title}</p>
                            <p className="text-xs text-gray-500">{otherLabel}: {order.other_party.name}</p>
                        </div>
                        <div className="flex items-center gap-2">
                            <Money amount={order.total_amount} currency={order.currency} className="text-sm" />
                            <OrderStatusBadge status={order.status} label={order.status_label} />
                        </div>
                    </Link>
                </li>
            ))}
        </ul>
    );
}

// Developer 3 page, Developer 1 home design: one next step, two numbers, a short to-do list.
// Developer 3. Uses Developer 1's AuthenticatedLayout and Developer 4's SellerOrdersWidget.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Greeting, HomePage, InboxStep, NextStep, Stats, Todo, inboxStep } from '@/Components/Home/HomeParts';
import Quantity from '@/Components/UI/Quantity';
import { formatQuantity } from '@/lib/format';
import { Head } from '@inertiajs/react';

export default function RecyclerDashboard({ stats, batches_waiting, lots, orders, inbox }) {
    const toShip = orders.counts.paid ?? 0;
    const firstOrder = orders.to_fulfil.find((order) => order.status === 'paid');
    const message = inboxStep(inbox);
    const batch = batches_waiting[0];

    let step;
    if (firstOrder) {
        step = <NextStep label={toShip > 1 ? `${toShip} orders to send` : 'Order to send'} title={`${firstOrder.other_party.name} paid for ${firstOrder.title ?? firstOrder.code}`} detail="Send it and mark it as shipped." action={{ label: 'Open order', href: route('orders.show', firstOrder.id) }} />;
    } else if (message) {
        step = <InboxStep step={message} />;
    } else if (batch) {
        step = <NextStep label="Ready to process" title={`Batch #${batch.id} is waiting`} detail={`${formatQuantity(batch.remaining_weight_kg, 'kg')} left to process`} action={{ label: 'Process it', href: route('recycler.processing.create', { batch: batch.id }) }} />;
    } else {
        step = <NextStep label="Next step" title="Processed some plastic?" detail="Record it to turn it into lots you can sell." action={{ label: 'Record processing', href: route('recycler.processing.create') }} />;
    }

    return (
        <AuthenticatedLayout>
            <Head title="Recycler home" />
            <HomePage>
                <Greeting subtitle="Your plant at a glance." />
                {step}
                <Stats items={[
                    { value: <Quantity value={stats.processed_this_month_kg} unit="kg" />, label: 'processed this month' },
                    { value: <Quantity value={stats.available_kg} unit="kg" />, label: `in stock in ${stats.lots_in_stock} ${stats.lots_in_stock === 1 ? 'lot' : 'lots'}`, href: route('lots.index') },
                ]} />
                <Todo items={[
                    { label: 'Orders to send', detail: 'Paid and waiting for you', count: toShip, href: route('orders.index', { tab: 'selling' }) },
                    { label: 'Messages', detail: 'Unread', count: inbox?.count ?? 0, href: route('messages.index') },
                    { label: 'Batches to process', detail: 'Delivered by collectors', count: batches_waiting.length, href: route('recycler.batches.index') },
                    { label: 'Sell your material', detail: 'List lots on the marketplace', href: route('listings.index') },
                ]} />
            </HomePage>
        </AuthenticatedLayout>
    );
}

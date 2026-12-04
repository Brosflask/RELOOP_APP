// Developer 4 page, Developer 1 home design: one next step, two numbers, a short to-do list, one community post.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { CommunityProduct, Greeting, HomePage, InboxStep, NextStep, Stats, Todo, inboxStep } from '@/Components/Home/HomeParts';
import Money from '@/Components/UI/Money';
import { Head } from '@inertiajs/react';

export default function BuyerDashboard({ counts, awaiting_payment, in_progress, open_complaints, inbox, community_product }) {
    const active = (counts.paid ?? 0) + (counts.shipped ?? 0) + (counts.delivered ?? 0);
    const toPay = awaiting_payment[0];
    const current = in_progress[0];
    const message = inboxStep(inbox);
    const marketplace = route().has('marketplace.index') ? route('marketplace.index') : '/';

    let step;
    if (toPay) {
        step = <NextStep label={awaiting_payment.length > 1 ? `${awaiting_payment.length} orders to pay` : 'Waiting for your payment'} title={toPay.title ?? toPay.code} detail={<>Pay <Money amount={toPay.total_amount} currency={toPay.currency} /> to {toPay.other_party.name} with MoMo.</>} action={{ label: 'Pay now', href: route('orders.show', toPay.id) }} />;
    } else if (current) {
        step = <NextStep label="Your order" title={current.title ?? current.code} detail={`${current.status_label} · from ${current.other_party.name}`} action={{ label: 'Track order', href: route('orders.show', current.id) }} />;
    } else if (message) {
        step = <InboxStep step={message} />;
    } else {
        step = <NextStep label="Discover" title="Things made from recycled plastic" detail="Every item shows the journey of its plastic." action={{ label: 'Browse the marketplace', href: marketplace }} />;
    }

    return (
        <AuthenticatedLayout>
            <Head title="Buyer home" />
            <HomePage>
                <Greeting />
                {step}
                <Stats items={[
                    { value: active, label: 'orders on the way', href: route('orders.index') },
                    { value: counts.completed ?? 0, label: 'orders completed', href: route('orders.index', { status: 'completed' }) },
                ]} />
                <Todo items={[
                    { label: 'Waiting for payment', detail: 'Pay with MoMo', count: counts.awaiting_payment ?? 0, warn: true, href: route('orders.index', { status: 'awaiting_payment' }) },
                    { label: 'Messages', detail: 'Unread', count: inbox?.count ?? 0, href: route('messages.index') },
                    { label: 'Open complaints', detail: 'Being looked at by Reloop', count: open_complaints, href: route('complaints.index') },
                ]} />
                <CommunityProduct product={community_product} />
            </HomePage>
        </AuthenticatedLayout>
    );
}

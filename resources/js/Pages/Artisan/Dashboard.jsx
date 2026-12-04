// Developer 3 page, Developer 1 home design: one next step, two numbers, a short to-do list, your products.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Greeting, HomePage, HomeSection, InboxStep, NextStep, Stats, Todo, inboxStep } from '@/Components/Home/HomeParts';
import ListingCard from '@/Components/Marketplace/ListingCard';
import { Head, Link } from '@inertiajs/react';

export default function ArtisanDashboard({ stats, products, orders, inbox }) {
    const toShip = orders.counts.paid ?? 0;
    const firstOrder = orders.to_fulfil.find((order) => order.status === 'paid');
    const message = inboxStep(inbox);
    const newProduct = route('listings.create', { type: 'finished_product' });

    let step;
    if (firstOrder) {
        step = <NextStep label={toShip > 1 ? `${toShip} orders to send` : 'Order to send'} title={`${firstOrder.other_party.name} paid for ${firstOrder.title ?? firstOrder.code}`} detail="Send it and mark it as shipped." action={{ label: 'Open order', href: route('orders.show', firstOrder.id) }} />;
    } else if (message) {
        step = <InboxStep step={message} />;
    } else if (stats.active_products === 0) {
        step = <NextStep label="Next step" title="Show people what you make" detail="List a product and link it to the recycled material you used." action={{ label: 'List a product', href: newProduct }} />;
    } else {
        step = <NextStep label="Next step" title="Made something new?" detail="Every product shows buyers the journey of its plastic." action={{ label: 'List a product', href: newProduct }} />;
    }

    return (
        <AuthenticatedLayout>
            <Head title="Artisan home" />
            <HomePage>
                <Greeting />
                {step}
                <Stats items={[
                    { value: stats.active_products, label: stats.active_products === 1 ? 'product for sale' : 'products for sale', href: route('listings.index') },
                    { value: orders.counts.completed ?? 0, label: 'orders completed', href: route('orders.index', { tab: 'selling' }) },
                ]} />
                <Todo items={[
                    { label: 'Orders to send', detail: 'Paid and waiting for you', count: toShip, href: route('orders.index', { tab: 'selling' }) },
                    { label: 'Messages', detail: 'Unread', count: inbox?.count ?? 0, href: route('messages.index') },
                    { label: 'Drafts to finish', detail: 'Products not yet for sale', count: stats.draft_products, href: route('listings.index') },
                    { label: 'Buy raw material', detail: 'Flakes and pellets from recyclers', href: route('marketplace.index', { type: 'raw_material' }) },
                ]} />
                {products.length > 0 && (
                    <HomeSection title="Your products" action={<Link href={route('listings.index')} className="inline-flex min-h-10 items-center text-sm font-semibold text-green-700">See all</Link>}>
                        <div className="grid grid-cols-2 gap-3">
                            {products.slice(0, 4).map((product) => <ListingCard key={product.id} listing={product} href={route('listings.edit', product.id)} />)}
                        </div>
                    </HomeSection>
                )}
            </HomePage>
        </AuthenticatedLayout>
    );
}

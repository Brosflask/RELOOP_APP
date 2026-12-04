// Developer 1: admin home. No social feed: only what needs the admin today.
import { Greeting, HomePage, NextStep, Stats, Todo } from '@/Components/Home/HomeParts';
import Quantity from '@/Components/UI/Quantity';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function AdminHome({ todo, stats }) {
    const waiting = todo.verifications + todo.complaints + todo.disputes + todo.payments;

    const items = [
        { label: 'Check IDs', detail: 'Collectors, recyclers and makers waiting', count: todo.verifications, href: route('admin.verifications.index') },
        { label: 'Payments to check', detail: 'Flagged by the payment checks', count: todo.payments, warn: true, href: route('admin.transactions.index', { attention: 1 }) },
        { label: 'Disputes', detail: 'Orders where buyer and seller disagree', count: todo.disputes, warn: true, href: route('admin.disputes.index') },
        { label: 'Complaints', detail: 'Open or being reviewed', count: todo.complaints, href: route('admin.complaints.index') },
    ];

    const first = items.find((item) => item.count > 0);

    return (
        <AuthenticatedLayout>
            <Head title="Admin" />
            <HomePage>
                <Greeting title="Admin" subtitle="What needs you today." />
                {waiting === 0 ? (
                    <NextStep label="All clear" title="Nothing is waiting for you" detail="See how the platform is doing in the reports." action={{ label: 'Open reports', href: route('admin.reports.index') }} />
                ) : (
                    <NextStep
                        label="Waiting for you"
                        title={`${waiting} ${waiting === 1 ? 'thing needs' : 'things need'} a decision`}
                        detail={`First: ${first.label}.`}
                        action={{ label: 'Start', href: first.href }}
                    />
                )}
                <Stats items={[
                    { value: stats.users, label: 'people on Reloop', href: route('admin.users.index') },
                    { value: <Quantity value={stats.kg_recycled} unit="kg" />, label: 'plastic collected and confirmed' },
                ]} />
                <Todo items={items} />
            </HomePage>
        </AuthenticatedLayout>
    );
}

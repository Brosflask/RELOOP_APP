// Developer 1 (admin user management). One account: roles, suspension and history.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PageHeader from '@/Components/UI/PageHeader';
import Card from '@/Components/UI/Card';
import StatusBadge from '@/Components/UI/StatusBadge';
import DateTime from '@/Components/UI/DateTime';
import FormField from '@/Components/UI/FormField';
import SelectInput from '@/Components/UI/SelectInput';
import TextArea from '@/Components/UI/TextArea';
import ConfirmButton from '@/Components/UI/ConfirmButton';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import InputError from '@/Components/InputError';
import AuditEntry from '@/Components/Admin/AuditEntry';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';

export default function AdminUserShow({ person, roleOptions, history, profile, verifications = [] }) {
    const { errors } = usePage().props;
    const suspendForm = useForm({ reason: '' });
    const reinstateForm = useForm({ note: '' });
    const roleForm = useForm({ role: '' });

    const held = person.roles.map((role) => role.value);
    const grantable = roleOptions.filter((option) => !held.includes(option.value));
    const suspended = person.status === 'suspended';

    return (
        <AuthenticatedLayout header={
            <PageHeader title={person.name} subtitle={person.email}
                actions={<Link href={route('admin.users.index')} className="text-sm text-green-700 hover:underline">All users</Link>} />
        }>
            <Head title={person.name} />
            <div className="mx-auto grid max-w-6xl gap-6 px-4 py-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card title="Account" actions={<StatusBadge status={person.status} />}>
                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                            <div><dt className="text-gray-500">Phone (MoMo)</dt><dd className="text-gray-900">{person.phone ?? '—'}</dd></div>
                            <div><dt className="text-gray-500">Joined</dt><dd><DateTime value={person.created_at} /></dd></div>
                            <div><dt className="text-gray-500">Email verified</dt><dd>
                                {person.email_verified_at ? <DateTime value={person.email_verified_at} /> : (
                                    <button type="button" onClick={() => router.post(route('admin.users.email.confirm', person.id), {}, { preserveScroll: true })}
                                        className="text-sm font-medium text-green-700 hover:underline">Not yet · confirm it now</button>
                                )}
                            </dd></div>
                            <div><dt className="text-gray-500">Phone verified</dt><dd><DateTime value={person.phone_verified_at} /></dd></div>
                            {suspended && <div><dt className="text-gray-500">Suspended since</dt><dd><DateTime value={person.suspended_at} withTime /></dd></div>}
                        </dl>
                    </Card>

                    <Card title="Roles">
                        <ul className="divide-y divide-gray-100">
                            {person.roles.map((role) => (
                                <li key={role.value} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <div>
                                        <p className="font-medium text-gray-900">{role.label}</p>
                                        <p className="text-xs text-gray-500">
                                            {role.assigned_by ? `Given by ${role.assigned_by}` : 'Chosen by the user'}
                                            {role.assigned_at && <> · <DateTime value={role.assigned_at} /></>}
                                        </p>
                                    </div>
                                    {!(person.is_me && role.value === 'admin') && (
                                        <ConfirmButton title={`Remove the ${role.label} role?`}
                                            message={`${person.name} will lose access to the ${role.label} pages straight away. Their records stay.`}
                                            confirmLabel="Remove role"
                                            onConfirm={() => router.delete(route('admin.users.roles.destroy', [person.id, role.value]), { preserveScroll: true })}>
                                            Remove
                                        </ConfirmButton>
                                    )}
                                </li>
                            ))}
                            {person.roles.length === 0 && <li className="py-3 text-sm text-gray-500">No roles yet.</li>}
                        </ul>
                        <InputError message={errors.role} className="mt-2" />
                        {grantable.length > 0 && (
                            <form onSubmit={(event) => { event.preventDefault(); roleForm.post(route('admin.users.roles.store', person.id), { preserveScroll: true, onSuccess: () => roleForm.reset() }); }}
                                className="mt-4 flex flex-wrap items-end gap-3 border-t border-gray-100 pt-4">
                                <FormField id="role" label="Give another role" className="min-w-[12rem] flex-1">
                                    <SelectInput id="role" value={roleForm.data.role} onChange={(event) => roleForm.setData('role', event.target.value)} options={grantable} placeholder="Choose a role" />
                                </FormField>
                                <PrimaryButton disabled={roleForm.processing || !roleForm.data.role}>Add role</PrimaryButton>
                            </form>
                        )}
                        {roleForm.data.role === 'admin' && <p className="mt-2 text-xs text-amber-700">Admins can see every transaction and manage every account. Only give this to staff.</p>}
                    </Card>

                    <Card title="Location and business">
                        {profile ? (
                            <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                <div><dt className="text-gray-500">Business name</dt><dd className="text-gray-900">{profile.business_name || '—'}</dd></div>
                                <div><dt className="text-gray-500">Registration number</dt><dd className="text-gray-900">{profile.business_registration_number || '—'}</dd></div>
                                <div><dt className="text-gray-500">Region and town</dt><dd className="text-gray-900">{[profile.town, profile.region].filter(Boolean).join(', ') || '—'}</dd></div>
                                <div><dt className="text-gray-500">Address</dt><dd className="text-gray-900">{profile.address || '—'}{profile.gps_address ? ` (${profile.gps_address})` : ''}</dd></div>
                            </dl>
                        ) : <p className="text-sm text-gray-500">No details added yet.</p>}
                    </Card>

                    {verifications.length > 0 && (
                        <Card title="Verifications" padded={false}>
                            <ul className="divide-y divide-gray-100">
                                {verifications.map((verification) => (
                                    <li key={verification.id}>
                                        <Link href={route('admin.verifications.show', verification.id)} className="flex flex-wrap items-center justify-between gap-3 p-4 text-sm hover:bg-gray-50">
                                            <span>{verification.role.label} · {verification.id_type} · sent <DateTime value={verification.submitted_at} /></span>
                                            <StatusBadge status={verification.status} label={verification.status_label} />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    <Card title="History" padded={false}>
                        {history.length === 0
                            ? <p className="p-4 text-sm text-gray-500">Nothing recorded yet.</p>
                            : <ul className="divide-y divide-gray-100">{history.map((historyEntry) => <AuditEntry key={historyEntry.id} entry={historyEntry} />)}</ul>}
                    </Card>
                </div>

                <div className="space-y-6">
                    {person.is_me ? (
                        <Card title="Suspension"><p className="text-sm text-gray-600">You can't suspend your own account.</p></Card>
                    ) : suspended ? (
                        <Card title="Reinstate">
                            <form onSubmit={(event) => { event.preventDefault(); reinstateForm.delete(route('admin.users.reinstate', person.id), { preserveScroll: true }); }} className="space-y-3">
                                <FormField id="note" label="Note (optional)" error={reinstateForm.errors.note}>
                                    <TextArea id="note" rows={3} value={reinstateForm.data.note} onChange={(event) => reinstateForm.setData('note', event.target.value)} />
                                </FormField>
                                <SecondaryButton type="submit" disabled={reinstateForm.processing}>Let them sign in again</SecondaryButton>
                                <InputError message={errors.general} />
                            </form>
                        </Card>
                    ) : (
                        <Card title="Suspend">
                            <div className="space-y-3">
                                <p className="text-sm text-gray-600">They are signed out at once and can't sign in until reinstated. Their orders, listings and history stay.</p>
                                <FormField id="reason" label="Reason" error={suspendForm.errors.reason} hint="Saved in the audit log.">
                                    <TextArea id="reason" rows={3} value={suspendForm.data.reason} onChange={(event) => suspendForm.setData('reason', event.target.value)} />
                                </FormField>
                                <ConfirmButton title={`Suspend ${person.name}?`} confirmLabel="Suspend" disabled={suspendForm.processing || suspendForm.data.reason.trim().length < 5}
                                    message="They will be signed out everywhere straight away."
                                    onConfirm={() => suspendForm.post(route('admin.users.suspend', person.id), { preserveScroll: true, onSuccess: () => suspendForm.reset() })}>
                                    Suspend account
                                </ConfirmButton>
                                <InputError message={errors.general} />
                            </div>
                        </Card>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

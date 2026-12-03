// Developer 1: check one person's document, then approve, reject or remove the approval.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import Card from '@/Components/UI/Card';
import ConfirmButton from '@/Components/UI/ConfirmButton';
import DateTime from '@/Components/UI/DateTime';
import FormField from '@/Components/UI/FormField';
import PageHeader from '@/Components/UI/PageHeader';
import StatusBadge from '@/Components/UI/StatusBadge';
import TextArea from '@/Components/UI/TextArea';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

function Row({ label, children }) {
    return <div><dt className="text-gray-500">{label}</dt><dd className="text-gray-900">{children || '—'}</dd></div>;
}

export default function AdminVerificationShow({ verification, person, profile, previous }) {
    const { errors } = usePage().props;
    const form = useForm({ note: '' });
    const send = (name) => form.post(route(`admin.verifications.${name}`, verification.id), { preserveScroll: true });
    const reasonOk = form.data.note.trim().length >= 5;

    return (
        <AuthenticatedLayout header={
            <PageHeader title={`${person.name}: ${verification.role.label}`} subtitle={`Sent ${new Date(verification.submitted_at).toLocaleDateString('en-GB')}`}
                actions={<Link href={route('admin.verifications.index')} className="text-sm text-green-700 hover:underline">All verifications</Link>} />
        }>
            <Head title={`Verify ${person.name}`} />
            <div className="mx-auto grid max-w-6xl gap-6 px-4 py-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card title="Document" actions={<StatusBadge status={verification.status} label={verification.status_label} />}>
                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                            <Row label="Type">{verification.id_type}</Row>
                            <Row label="Number"><span className="font-mono">{verification.id_number}</span></Row>
                            <Row label="File"><a href={verification.document_url} target="_blank" rel="noreferrer" className="text-green-700 hover:underline">{verification.document_name}</a></Row>
                            {verification.applicant_note && <div className="sm:col-span-2"><Row label="Their note">{verification.applicant_note}</Row></div>}
                        </dl>
                        <div className="mt-4 overflow-hidden rounded-md border border-gray-200 bg-gray-50">
                            {verification.document_is_pdf
                                ? <iframe src={verification.document_url} title="Uploaded document" className="h-[32rem] w-full" />
                                : <img src={verification.document_url} alt="Uploaded document" className="mx-auto max-h-[32rem] object-contain" />}
                        </div>
                    </Card>

                    <Card title="Profile">
                        {profile ? (
                            <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                <Row label="Business name">{profile.business_name}</Row>
                                <Row label="Registration number">{profile.business_registration_number}</Row>
                                <Row label="Region">{profile.region}</Row>
                                <Row label="Town">{profile.town}</Row>
                                <Row label="Address">{profile.address}</Row>
                                <Row label="GPS address">{profile.gps_address}</Row>
                                {profile.bio && <div className="sm:col-span-2"><Row label="About">{profile.bio}</Row></div>}
                            </dl>
                        ) : <p className="text-sm text-gray-500">No profile details.</p>}
                    </Card>

                    {previous.length > 0 && (
                        <Card title="Earlier attempts" padded={false}>
                            <ul className="divide-y divide-gray-100">
                                {previous.map((previousVerification) => (
                                    <li key={previousVerification.id} className="flex flex-wrap items-start justify-between gap-2 p-4 text-sm">
                                        <div>
                                            <p className="text-gray-900">{previousVerification.role.label} · {previousVerification.id_type} {previousVerification.id_number_masked}</p>
                                            <p className="text-xs text-gray-500">Sent <DateTime value={previousVerification.submitted_at} />{previousVerification.reviewer && ` · ${previousVerification.reviewer}`}</p>
                                            {previousVerification.review_note && <p className="mt-1 text-gray-600">{previousVerification.review_note}</p>}
                                        </div>
                                        <Link href={route('admin.verifications.show', previousVerification.id)} className="shrink-0"><StatusBadge status={previousVerification.status} /></Link>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}
                </div>

                <div className="space-y-6">
                    <Card title="Person">
                        <dl className="space-y-3 text-sm">
                            <Row label="Email">{person.email}</Row>
                            <Row label="Phone (MoMo)">{person.phone}</Row>
                            <Row label="Joined"><DateTime value={person.created_at} /></Row>
                            <Row label="Account"><StatusBadge status={person.status} /></Row>
                        </dl>
                        <Link href={route('admin.users.show', person.id)} className="mt-4 inline-block text-sm text-green-700 hover:underline">Open account</Link>
                    </Card>

                    {verification.is_mine ? (
                        <Card title="Review"><p className="text-sm text-gray-600">Another admin has to review your own verification.</p></Card>
                    ) : verification.status === 'pending' ? (
                        <Card title="Review">
                            <div className="space-y-3">
                                {!person.still_has_role && <p className="text-sm text-amber-700">They no longer have the {verification.role.label} role.</p>}
                                <FormField id="note" label="Note" error={form.errors.note} hint="Required to reject; they will see it.">
                                    <TextArea id="note" rows={3} value={form.data.note} onChange={(event) => form.setData('note', event.target.value)} />
                                </FormField>
                                <div className="flex flex-wrap gap-2">
                                    <PrimaryButton type="button" disabled={form.processing} onClick={() => send('approve')}>Approve</PrimaryButton>
                                    <ConfirmButton title="Reject this verification?" confirmLabel="Reject" disabled={form.processing || !reasonOk}
                                        message="They will see your note and can send a new document." onConfirm={() => send('reject')}>
                                        Reject
                                    </ConfirmButton>
                                </div>
                                <InputError message={errors.general} />
                            </div>
                        </Card>
                    ) : verification.status === 'approved' ? (
                        <Card title="Remove verification">
                            <div className="space-y-3">
                                <p className="text-sm text-gray-600">Use this if the document turns out to be false or the business has closed.</p>
                                <FormField id="note" label="Reason" error={form.errors.note}>
                                    <TextArea id="note" rows={3} value={form.data.note} onChange={(event) => form.setData('note', event.target.value)} />
                                </FormField>
                                <ConfirmButton title="Remove this verification?" confirmLabel="Remove" disabled={form.processing || !reasonOk}
                                    message="They will lose their verified status straight away and see your reason." onConfirm={() => send('revoke')}>
                                    Remove verification
                                </ConfirmButton>
                                <InputError message={errors.general} />
                            </div>
                        </Card>
                    ) : (
                        <Card title="Review">
                            <p className="text-sm text-gray-600">
                                {verification.status_label}{verification.reviewer && ` by ${verification.reviewer}`} on <DateTime value={verification.reviewed_at} withTime />.
                            </p>
                            {verification.review_note && <p className="mt-2 text-sm text-gray-800">{verification.review_note}</p>}
                        </Card>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

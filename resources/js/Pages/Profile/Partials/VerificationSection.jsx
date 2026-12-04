// Developer 1: collectors, recyclers and artisans send an ID for an admin to check.
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import DateTime from '@/Components/UI/DateTime';
import FormField from '@/Components/UI/FormField';
import SelectInput from '@/Components/UI/SelectInput';
import StatusBadge from '@/Components/UI/StatusBadge';
import TextArea from '@/Components/UI/TextArea';
import { useForm, usePage } from '@inertiajs/react';

function ApplyForm({ role, idTypeOptions }) {
    const { data, setData, post, errors, processing, progress, reset } = useForm({
        role: role.value, id_type: '', id_number: '', document: null, note: '',
    });

    const submit = (event) => {
        event.preventDefault();
        post(route('profile.verifications.store'), { preserveScroll: true, forceFormData: true, onSuccess: () => reset() });
    };

    const id = (name) => `${role.value}_${name}`;

    return (
        <form onSubmit={submit} className="mt-3 space-y-3">
            <div className="grid gap-3 sm:grid-cols-2">
                <FormField id={id('id_type')} label="Document" error={errors.id_type}>
                    <SelectInput id={id('id_type')} value={data.id_type} onChange={(event) => setData('id_type', event.target.value)} options={idTypeOptions} placeholder="Choose a document" required />
                </FormField>
                <FormField id={id('id_number')} label="Document number" error={errors.id_number}>
                    <TextInput id={id('id_number')} className="block w-full" value={data.id_number} onChange={(event) => setData('id_number', event.target.value)} required />
                </FormField>
            </div>
            <FormField id={id('document')} label="Photo or scan" error={errors.document} hint="JPG, PNG or PDF, up to 5 MB. Only Reloop admins can see it.">
                <input id={id('document')} type="file" accept=".jpg,.jpeg,.png,.pdf" required
                    onChange={(event) => setData('document', event.target.files[0] ?? null)}
                    className="block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-green-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-green-800 hover:file:bg-green-100" />
            </FormField>
            <FormField id={id('note')} label="Anything the admin should know (optional)" error={errors.note}>
                <TextArea id={id('note')} rows={2} value={data.note} onChange={(event) => setData('note', event.target.value)} />
            </FormField>
            {progress && <progress value={progress.percentage} max="100" className="w-full">{progress.percentage}%</progress>}
            <InputError message={errors.role} />
            <PrimaryButton disabled={processing}>{processing ? 'Sending…' : 'Send for checking'}</PrimaryButton>
        </form>
    );
}

export default function VerificationSection({ verifications, idTypeOptions }) {
    const { errors } = usePage().props;

    return (
        <div className="space-y-4">
            <p className="text-sm text-gray-600">
                Collectors, recycling companies and artisans are checked by a Reloop admin so households and buyers know who they deal with.
                Fill in your details above first.
            </p>
            <ul className="divide-y divide-gray-100">
                {verifications.map(({ role, latest, can_apply }) => (
                    <li key={role.value} className="py-4 first:pt-0 last:pb-0">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="font-medium text-gray-900">{role.label}</p>
                            {latest
                                ? <StatusBadge status={latest.status} label={latest.status_label} />
                                : <StatusBadge status="draft" label="Not sent yet" />}
                        </div>
                        {latest && (
                            <p className="mt-1 text-sm text-gray-600">
                                {latest.id_type} {latest.id_number_masked} · sent <DateTime value={latest.submitted_at} />
                                {' · '}<a href={latest.document_url} target="_blank" rel="noreferrer" className="text-green-700 hover:underline">view document</a>
                            </p>
                        )}
                        {latest?.review_note && latest.status !== 'approved' && (
                            <p className="mt-2 rounded-md bg-red-50 p-3 text-sm text-red-800">Admin's reason: {latest.review_note}</p>
                        )}
                        {can_apply && <ApplyForm role={role} idTypeOptions={idTypeOptions} />}
                    </li>
                ))}
            </ul>
            {verifications.length === 0 && <InputError message={errors.role} />}
        </div>
    );
}

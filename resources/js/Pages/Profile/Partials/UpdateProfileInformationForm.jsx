// Developer 1: Breeze's form plus the phone number (stored as 233XXXXXXXXX for MoMo).
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import FormField from '@/Components/UI/FormField';
import { Transition } from '@headlessui/react';
import { Link, useForm } from '@inertiajs/react';

export default function UpdateProfileInformation({ mustVerifyEmail, status, profile, className = '' }) {
    const { data, setData, patch, errors, processing, recentlySuccessful } = useForm({
        name: profile.name,
        email: profile.email,
        phone: profile.phone ?? '',
    });

    const submit = (event) => {
        event.preventDefault();
        patch(route('profile.update'), { preserveScroll: true });
    };

    return (
        <section className={className}>
            <form onSubmit={submit} className="space-y-4">
                <FormField id="name" label="Name" error={errors.name}>
                    <TextInput id="name" className="block w-full" value={data.name} onChange={(event) => setData('name', event.target.value)} required autoComplete="name" />
                </FormField>

                <FormField id="email" label="Email" error={errors.email}>
                    <TextInput id="email" type="email" className="block w-full" value={data.email} onChange={(event) => setData('email', event.target.value)} required autoComplete="username" />
                </FormField>

                <FormField id="phone" label="Phone (MTN MoMo)" error={errors.phone} hint="For example 024 123 4567">
                    <TextInput id="phone" type="tel" inputMode="tel" className="block w-full" value={data.phone} onChange={(event) => setData('phone', event.target.value)} autoComplete="tel" />
                </FormField>

                {mustVerifyEmail && profile.email_verified_at === null && (
                    <p className="text-sm text-gray-800">
                        Your email address is not verified.{' '}
                        <Link href={route('verification.send')} method="post" as="button" className="font-medium text-green-700 underline hover:text-green-800">
                            Send the verification email again.
                        </Link>
                        {status === 'verification-link-sent' && (
                            <span className="mt-2 block font-medium text-green-700">A new verification link has been sent to your email address.</span>
                        )}
                    </p>
                )}

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>{processing ? 'Saving…' : 'Save'}</PrimaryButton>
                    <Transition show={recentlySuccessful} enter="transition ease-in-out" enterFrom="opacity-0" leave="transition ease-in-out" leaveTo="opacity-0">
                        <p className="text-sm text-gray-600">Saved.</p>
                    </Transition>
                </div>
            </form>
        </section>
    );
}

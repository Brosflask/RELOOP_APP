// Developer 1: change or remove your profile picture. The server crops it to a small square.
import Avatar from '@/Components/UI/Avatar';
import InputError from '@/Components/InputError';
import { router, useForm, usePage } from '@inertiajs/react';
import { useRef } from 'react';

export default function AvatarForm() {
    const user = usePage().props.auth.user;
    const input = useRef(null);
    const form = useForm({ avatar: null });

    const upload = (event) => {
        const file = event.target.files?.[0];
        if (!file) return;
        form.transform(() => ({ avatar: file }));
        form.post(route('profile.avatar.store'), {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => { if (input.current) input.current.value = ''; },
        });
    };

    return (
        <div className="flex items-center gap-4">
            <Avatar name={user.name} src={user.avatar_url} className="h-20 w-20 text-2xl" />
            <div className="space-y-2">
                <div className="flex flex-wrap gap-2">
                    <label className="inline-flex min-h-11 cursor-pointer items-center rounded-xl bg-green-700 px-4 text-sm font-bold text-white hover:bg-green-800 focus-within:ring-2 focus-within:ring-green-600 focus-within:ring-offset-2">
                        {form.processing ? 'Uploading…' : user.avatar_url ? 'Change picture' : 'Add a picture'}
                        <input ref={input} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={upload} disabled={form.processing} />
                    </label>
                    {user.avatar_url && (
                        <button type="button" onClick={() => router.delete(route('profile.avatar.destroy'), { preserveScroll: true })}
                            className="inline-flex min-h-11 items-center rounded-xl border border-gray-300 px-4 text-sm font-bold text-gray-700 hover:bg-gray-50">
                            Remove
                        </button>
                    )}
                </div>
                <p className="text-xs text-gray-500">A clear photo of you or your business logo. JPG or PNG.</p>
                <InputError message={form.errors.avatar} />
            </div>
        </div>
    );
}

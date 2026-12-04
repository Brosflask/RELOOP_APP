// Developer 1: whether your pickups, recycling runs and products appear in Community.
import { useForm } from '@inertiajs/react';

export default function SharingForm({ sharing, options }) {
    const form = useForm({ activity_sharing: sharing });
    const choose = (value) => {
        form.setData('activity_sharing', value);
        form.transform(() => ({ activity_sharing: value }));
        form.patch(route('profile.sharing.update'), { preserveScroll: true });
    };

    return (
        <fieldset className="max-w-2xl space-y-2">
            <legend className="mb-3 text-sm text-gray-600">Choose whether your pickups, recycling runs and new products appear in the Community feed. Posts and stories you write yourself always show.</legend>
            {options.map((option) => {
                const chosen = form.data.activity_sharing === option.value;
                return (
                    <label key={option.value} className={`flex cursor-pointer gap-3 rounded-xl border p-3 transition ${chosen ? 'border-green-600 bg-green-50' : 'border-gray-200 hover:bg-gray-50'}`}>
                        <input type="radio" name="activity_sharing" value={option.value} checked={chosen} disabled={form.processing}
                            onChange={() => choose(option.value)} className="mt-0.5 text-green-700 focus:ring-green-600" />
                        <span>
                            <span className="block text-sm font-semibold text-gray-900">{option.label}</span>
                            <span className="block text-sm text-gray-600">{option.description}</span>
                        </span>
                    </label>
                );
            })}
            {form.errors.activity_sharing && <p className="text-sm text-red-600">{form.errors.activity_sharing}</p>}
        </fieldset>
    );
}

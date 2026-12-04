// Developer 1: pick one or more roles as cards (sign-up page).
import { roleBlurbs } from '@/lib/navigation';

const icons = {
    household: 'M3 11l9-7 9 7v9a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z',
    collector: 'M3 7h11v9H3zM14 10h4l3 3v3h-7zM7 19a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4z',
    recycler: 'M4 21V10l5 3V10l5 3V5h6v16z',
    artisan: 'M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2 8 12.7 4 8.8 9.5 8z',
    buyer: 'M5 7h14l-1.5 12h-11zM9 7a3 3 0 016 0',
};

export default function RolePicker({ roles, value = [], onChange, error }) {
    const toggle = (role) =>
        onChange(value.includes(role) ? value.filter((selectedRole) => selectedRole !== role) : [...value, role]);

    return (
        <fieldset>
            <legend className="text-sm font-medium text-gray-700">How will you use Reloop?</legend>
            <p className="mt-1 text-xs text-gray-500">Pick one or more. You can add another role later from your profile.</p>
            <div className="mt-3 grid gap-2 sm:grid-cols-2">
                {roles.map((role) => {
                    const checked = value.includes(role.value);
                    return (
                        <label
                            key={role.value}
                            className={`relative flex min-h-16 cursor-pointer gap-3 rounded-lg border p-3 transition focus-within:ring-2 focus-within:ring-green-600 ${
                                checked ? 'border-green-600 bg-green-50' : 'border-gray-200 bg-white hover:border-gray-300'
                            }`}
                        >
                            <input type="checkbox" className="sr-only" name="roles[]" value={role.value} checked={checked} onChange={() => toggle(role.value)} />
                            <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${checked ? 'bg-green-700 text-white' : 'bg-gray-100 text-gray-500'}`}>
                                <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round" aria-hidden="true">
                                    <path d={icons[role.value]} />
                                </svg>
                            </span>
                            <span className="min-w-0">
                                <span className="block text-sm font-semibold text-gray-900">{role.label}</span>
                                <span className="block text-xs text-gray-500">{roleBlurbs[role.value]}</span>
                            </span>
                            {checked && <span className="absolute right-3 top-3 text-sm font-bold text-green-700" aria-hidden="true">✓</span>}
                        </label>
                    );
                })}
            </div>
            {error && <p className="mt-2 text-sm text-red-600">{error}</p>}
        </fieldset>
    );
}

import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';

// Wraps one input with its label, hint and the Laravel validation error.
export default function FormField({ id, label, error, hint, children, className = '' }) {
    return (
        <div className={className}>
            {label && <InputLabel htmlFor={id} value={label} />}
            <div className="mt-1">{children}</div>
            {hint && !error && <p className="mt-1 text-xs text-gray-500">{hint}</p>}
            <InputError message={error} className="mt-1" />
        </div>
    );
}

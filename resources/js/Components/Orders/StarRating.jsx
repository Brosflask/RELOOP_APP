export default function StarRating({ value = 0, onChange, size = 'text-xl' }) {
    return (
        <div className={`inline-flex gap-0.5 ${size}`} role={onChange ? 'radiogroup' : undefined} aria-label={`${value} out of 5`}>
            {[1, 2, 3, 4, 5].map((star) => (
                onChange ? (
                    <button key={star} type="button" role="radio" aria-checked={value === star} aria-label={`${star} star${star > 1 ? 's' : ''}`}
                        onClick={() => onChange(star)} className={star <= value ? 'text-yellow-500' : 'text-gray-300'}>★</button>
                ) : (
                    <span key={star} aria-hidden className={star <= Math.round(value) ? 'text-yellow-500' : 'text-gray-300'}>★</span>
                )
            ))}
        </div>
    );
}

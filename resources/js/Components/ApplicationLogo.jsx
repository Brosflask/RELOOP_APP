// Developer 1: Reloop mark (a leaf inside a recycling loop) + optional wordmark.
export default function ApplicationLogo({ withText = false, className = '', ...props }) {
    return (
        <span className={`inline-flex items-center gap-2 ${className}`}>
            <svg viewBox="0 0 40 40" aria-hidden="true" className="h-9 w-9 shrink-0" {...props}>
                <circle cx="20" cy="20" r="20" className="fill-green-700" />
                <path d="M20 8a12 12 0 1 0 11.3 8" fill="none" stroke="white" strokeWidth="2.6" strokeLinecap="round" />
                <path d="M31.8 9.6 31.3 16l-6.2-1.4" fill="none" stroke="white" strokeWidth="2.6" strokeLinecap="round" strokeLinejoin="round" />
                <path d="M14 25c0-6 4.5-10 11-10 0 6.5-4 11-10 11" className="fill-green-200" />
                <path d="M14.5 26.5 21 19" stroke="#15803d" strokeWidth="1.6" strokeLinecap="round" />
            </svg>
            {withText && <span className="text-xl font-bold tracking-tight text-gray-900">Re<span className="text-green-700">loop</span></span>}
        </span>
    );
}

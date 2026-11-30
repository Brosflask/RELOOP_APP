export default function Card({ title, actions, children, className = '', padded = true }) {
    return (
        <section className={`min-w-0 rounded-2xl bg-white shadow-sm ${className}`}>
            {(title || actions) && (
                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 sm:px-6">
                    {title && <h3 className="text-base font-semibold text-gray-900">{title}</h3>}
                    {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                </header>
            )}
            <div className={padded ? 'p-4 sm:p-6' : ''}>{children}</div>
        </section>
    );
}

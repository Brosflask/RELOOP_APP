import { Link } from '@inertiajs/react';

// links: the `links` array from a Laravel paginator (->paginate()->withQueryString()).
export default function Pagination({ links = [] }) {
    if (links.length <= 3) return null;
    return (
        <nav aria-label="Pagination" className="flex flex-wrap justify-center gap-1">
            {links.map((link, i) => {
                const label = link.label.replace('&laquo;', '‹').replace('&raquo;', '›');
                const base = 'min-w-[2.5rem] rounded-md px-3 py-2 text-center text-sm';
                if (!link.url) return <span key={i} className={`${base} text-gray-400`}>{label}</span>;
                return (
                    <Link key={i} href={link.url} preserveScroll
                        className={`${base} ${link.active ? 'bg-green-700 font-semibold text-white' : 'bg-white text-gray-700 hover:bg-gray-50'}`}
                        aria-current={link.active ? 'page' : undefined}>
                        {label}
                    </Link>
                );
            })}
        </nav>
    );
}

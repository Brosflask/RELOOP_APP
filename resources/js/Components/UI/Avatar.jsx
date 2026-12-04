// Developer 1: a person's profile picture, or their initials when they have none.
// <Avatar name="Abena Weaves" src={user.avatar_url} className="h-10 w-10 text-sm" />
export default function Avatar({ name = '', src, className = 'h-10 w-10 text-sm', tone = 'bg-green-700 text-white' }) {
    if (src) {
        return <img src={src} alt="" loading="lazy" decoding="async" className={`shrink-0 rounded-full bg-gray-100 object-cover ${className}`} />;
    }
    const initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map((namePart) => namePart[0].toUpperCase()).join('');
    return (
        <span aria-hidden="true" className={`flex shrink-0 items-center justify-center rounded-full font-extrabold ${tone} ${className}`}>
            {initials || '?'}
        </span>
    );
}

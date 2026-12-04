// Developer 1: the colour strip in the text-story composer (like WhatsApp Status).
export default function BackgroundSwatches({ backgrounds, value, onChange }) {
    return (
        <div role="radiogroup" aria-label="Story colour" className="flex gap-2.5 overflow-x-auto px-2 py-2.5 [scrollbar-width:none]">
            {backgrounds.map((background) => {
                const chosen = background.value === value;
                return (
                    <button key={background.value} type="button" role="radio" aria-checked={chosen} aria-label={background.label} title={background.label}
                        onClick={() => onChange(background.value)}
                        className={`h-9 w-9 shrink-0 rounded-full ring-1 ring-inset ring-white/25 transition ${chosen ? 'scale-110 outline outline-2 outline-offset-2 outline-white shadow-[0_0_0_6px_rgba(0,0,0,0.35)]' : 'hover:scale-105'}`}
                        style={{ background: background.background }} />
                );
            })}
        </div>
    );
}

// Developer 1: full-screen photo viewer. Shows the whole photo (never cropped).
// <Lightbox images={[{ url, alt }]} start={0} onClose={() => ...} />
import Icon from '@/Components/UI/Icon';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';

export default function Lightbox({ images, start = 0, onClose }) {
    const [activeIndex, setActiveIndex] = useState(start);
    const many = images.length > 1;
    const moveBy = (step) => setActiveIndex((current) => (current + step + images.length) % images.length);

    useEffect(() => {
        const onKey = (event) => {
            if (event.key === 'Escape') onClose();
            if (many && event.key === 'ArrowRight') moveBy(1);
            if (many && event.key === 'ArrowLeft') moveBy(-1);
        };
        window.addEventListener('keydown', onKey);
        const overflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => { window.removeEventListener('keydown', onKey); document.body.style.overflow = overflow; };
    });

    const image = images[activeIndex];
    if (!image) return null;

    return createPortal(
        <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/90" role="dialog" aria-modal="true" aria-label="Photo" onClick={onClose}>
            <img src={image.url} alt={image.alt ?? ''} className="max-h-[88vh] max-w-[94vw] object-contain" onClick={(event) => event.stopPropagation()} />
            <button type="button" onClick={onClose} aria-label="Close photo" className="absolute right-3 top-3 flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                <Icon name="close" className="h-6 w-6" />
            </button>
            {many && (
                <>
                    <button type="button" onClick={(event) => { event.stopPropagation(); moveBy(-1); }} aria-label="Previous photo" className="absolute left-2 top-1/2 flex h-12 w-12 -translate-y-1/2 rotate-180 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                        <Icon name="chevron" className="h-6 w-6" />
                    </button>
                    <button type="button" onClick={(event) => { event.stopPropagation(); moveBy(1); }} aria-label="Next photo" className="absolute right-2 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                        <Icon name="chevron" className="h-6 w-6" />
                    </button>
                    <p className="absolute bottom-4 left-0 right-0 text-center text-sm text-white/80">{activeIndex + 1} / {images.length}</p>
                </>
            )}
        </div>,
        document.body,
    );
}

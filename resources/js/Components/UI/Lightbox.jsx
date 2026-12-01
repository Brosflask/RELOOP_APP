// Developer 1: full-screen photo viewer. Shows the whole photo (never cropped).
// <Lightbox images={[{ url, alt }]} start={0} onClose={() => ...} />
import Icon from '@/Components/UI/Icon';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';

export default function Lightbox({ images, start = 0, onClose }) {
    const [i, setI] = useState(start);
    const many = images.length > 1;
    const go = (step) => setI((n) => (n + step + images.length) % images.length);

    useEffect(() => {
        const onKey = (e) => {
            if (e.key === 'Escape') onClose();
            if (many && e.key === 'ArrowRight') go(1);
            if (many && e.key === 'ArrowLeft') go(-1);
        };
        window.addEventListener('keydown', onKey);
        const overflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => { window.removeEventListener('keydown', onKey); document.body.style.overflow = overflow; };
    });

    const image = images[i];
    if (!image) return null;

    return createPortal(
        <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/90" role="dialog" aria-modal="true" aria-label="Photo" onClick={onClose}>
            <img src={image.url} alt={image.alt ?? ''} className="max-h-[88vh] max-w-[94vw] object-contain" onClick={(e) => e.stopPropagation()} />
            <button type="button" onClick={onClose} aria-label="Close photo" className="absolute right-3 top-3 flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                <Icon name="close" className="h-6 w-6" />
            </button>
            {many && (
                <>
                    <button type="button" onClick={(e) => { e.stopPropagation(); go(-1); }} aria-label="Previous photo" className="absolute left-2 top-1/2 flex h-12 w-12 -translate-y-1/2 rotate-180 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                        <Icon name="chevron" className="h-6 w-6" />
                    </button>
                    <button type="button" onClick={(e) => { e.stopPropagation(); go(1); }} aria-label="Next photo" className="absolute right-2 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                        <Icon name="chevron" className="h-6 w-6" />
                    </button>
                    <p className="absolute bottom-4 left-0 right-0 text-center text-sm text-white/80">{i + 1} / {images.length}</p>
                </>
            )}
        </div>,
        document.body,
    );
}

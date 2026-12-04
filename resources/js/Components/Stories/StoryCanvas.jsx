// Developer 1: draws one story. Text stories sit on the colour the author chose;
// photo stories fill the card with a dark scrim at the top and bottom so the
// header, caption and reply bar stay readable on any picture.
import ProductSticker from './ProductSticker';
import { FONT_CLASSES, INK_CLASSES, textSizeClass } from './storyStyles';

export default function StoryCanvas({ story, interactive = true, onImageLoad }) {
    if (story.kind === 'photo') {
        return (
            <div className="absolute inset-0 bg-[#111315]">
                <img src={story.image_url} alt={story.caption ?? ''} onLoad={onImageLoad} className="h-full w-full object-cover" draggable="false" />
                <div className="pointer-events-none absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-black/70 via-black/30 to-transparent" />
                <div className="pointer-events-none absolute inset-x-0 bottom-0 h-72 bg-gradient-to-t from-black/85 via-black/45 to-transparent" />
                <div className="absolute inset-x-0 bottom-24 flex flex-col items-center gap-3 px-5">
                    {story.listing && <ProductSticker listing={story.listing} interactive={interactive} />}
                    {story.caption && <p className="max-w-prose text-center text-[15px] font-medium leading-snug text-white [text-shadow:0_1px_2px_rgba(0,0,0,.5)]">{story.caption}</p>}
                </div>
            </div>
        );
    }

    const background = story.background ?? { background: '#181B1E', ink: 'light' };
    return (
        <div className="absolute inset-0 flex flex-col items-center justify-center gap-6 px-7 text-center" style={{ background: background.background }}>
            <p className={`whitespace-pre-line break-words ${FONT_CLASSES[story.font] ?? FONT_CLASSES.clean} ${INK_CLASSES[background.ink]} ${textSizeClass(story.body)}`}>
                {story.body}
            </p>
            {story.listing && <ProductSticker listing={story.listing} interactive={interactive} />}
        </div>
    );
}

// Developer 1: the story composer. Text: type on a colour card, tap the palette
// to cycle colours or pick one from the strip, tap "Aa" to change lettering.
// Photo: choose a picture and add a caption. Sellers can tag a product.
import BackgroundSwatches from '@/Components/Stories/BackgroundSwatches';
import ProductSticker from '@/Components/Stories/ProductSticker';
import StoryCanvas from '@/Components/Stories/StoryCanvas';
import StoryStage from '@/Components/Stories/StoryStage';
import Icon from '@/Components/UI/Icon';
import { FONT_CLASSES, INK_CLASSES, textSizeClass } from '@/Components/Stories/storyStyles';
import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';

export default function StoryCreate({ backgrounds, default_background, fonts, products, limits }) {
    const form = useForm({ kind: 'text', body: '', background: default_background, font: fonts[0].value, photo: null, caption: '', listing_id: null });
    const [photoPreview, setPhotoPreview] = useState(null);
    const [tagging, setTagging] = useState(false);
    const fileInput = useRef(null);
    const isText = form.data.kind === 'text';
    const background = backgrounds.find((option) => option.value === form.data.background) ?? backgrounds[0];
    const font = fonts.find((option) => option.value === form.data.font) ?? fonts[0];
    const taggedProduct = products.find((product) => product.id === form.data.listing_id) ?? null;
    const ready = isText ? form.data.body.trim().length > 0 : Boolean(form.data.photo);
    const firstError = useMemo(() => Object.values(form.errors)[0], [form.errors]);

    useEffect(() => () => photoPreview && URL.revokeObjectURL(photoPreview), [photoPreview]);

    const cycle = (options, current, field) => {
        const position = options.findIndex((option) => option.value === current);
        form.setData(field, options[(position + 1) % options.length].value);
    };
    const choosePhoto = (event) => {
        const file = event.target.files?.[0];
        if (!file) return;
        if (photoPreview) URL.revokeObjectURL(photoPreview);
        setPhotoPreview(URL.createObjectURL(file));
        form.setData((current) => ({ ...current, kind: 'photo', photo: file }));
    };
    const share = () => form.post(route('stories.store'), { forceFormData: true });

    const iconButton = 'flex h-11 min-w-11 items-center justify-center gap-1.5 rounded-full bg-black/35 px-3 text-sm font-semibold text-white ring-1 ring-white/15 backdrop-blur hover:bg-black/50';

    return (
        <StoryStage label="New story">
            <Head title="New story" />

            {/* Canvas */}
            {isText ? (
                <div className="absolute inset-0 flex flex-col items-center justify-center px-7 transition-[background] duration-300" style={{ background: background.background }}>
                    <textarea
                        value={form.data.body}
                        onChange={(event) => form.setData('body', event.target.value.slice(0, limits.body))}
                        placeholder="Type a story"
                        aria-label="Story text"
                        autoFocus
                        rows={4}
                        className={`w-full resize-none border-0 bg-transparent p-0 text-center focus:ring-0 ${FONT_CLASSES[font.value]} ${INK_CLASSES[background.ink]} ${background.ink === 'light' ? 'placeholder:text-white/50' : 'placeholder:text-black/40'} ${textSizeClass(form.data.body || 'Type a story')}`}
                    />
                    {taggedProduct && <div className="mt-6"><ProductSticker listing={taggedProduct} interactive={false} /></div>}
                </div>
            ) : photoPreview ? (
                <StoryCanvas story={{ kind: 'photo', image_url: photoPreview, caption: null, listing: taggedProduct }} interactive={false} />
            ) : (
                <div className="absolute inset-0 flex flex-col items-center justify-center gap-4 bg-[#181B1E] px-8 text-center">
                    <span className="flex h-16 w-16 items-center justify-center rounded-full bg-white/10 text-white" aria-hidden="true">
                        <svg viewBox="0 0 24 24" className="h-8 w-8" fill="none" stroke="currentColor" strokeWidth="1.8"><rect x="3" y="5" width="18" height="14" rx="2" /><circle cx="9" cy="11" r="2" /><path d="m21 17-5-5-9 7" /></svg>
                    </span>
                    <p className="text-lg font-bold text-white">Share a photo</p>
                    <p className="max-w-xs text-sm text-white/60">Your workshop, a finished piece, a clean-up day. It shows for 24 hours.</p>
                    <button type="button" onClick={() => fileInput.current?.click()} className="mt-2 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#181B1E] hover:bg-white/90">Choose a photo</button>
                </div>
            )}
            <input ref={fileInput} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={choosePhoto} />

            {/* Top bar */}
            <div className="absolute inset-x-0 top-0 z-20 flex items-center justify-between gap-2 px-3 pt-[max(env(safe-area-inset-top),0.75rem)]">
                <Link href={route('community.index')} aria-label="Close" className={iconButton}><Icon name="close" className="h-5 w-5" /></Link>
                <div className="flex items-center gap-2">
                    {products.length > 0 && (
                        <button type="button" onClick={() => setTagging(true)} className={iconButton} aria-label="Tag a product">
                            <Icon name="tag" className="h-4 w-4" /><span className="hidden sm:inline">{taggedProduct ? 'Product tagged' : 'Tag product'}</span>
                        </button>
                    )}
                    {isText ? (
                        <>
                            <button type="button" onClick={() => cycle(fonts, form.data.font, 'font')} className={iconButton} aria-label={`Lettering: ${font.label}. Tap to change`}>
                                <span className={`text-base ${FONT_CLASSES[font.value]}`}>Aa</span>
                            </button>
                            <button type="button" onClick={() => cycle(backgrounds, form.data.background, 'background')} className={iconButton} aria-label={`Colour: ${background.label}. Tap to change`}>
                                <span className="h-5 w-5 rounded-full ring-2 ring-white" style={{ background: background.background }} />
                            </button>
                        </>
                    ) : photoPreview && (
                        <button type="button" onClick={() => fileInput.current?.click()} className={iconButton}>Change photo</button>
                    )}
                </div>
            </div>

            {/* Bottom: colours or caption, mode switch, share */}
            <div className="absolute inset-x-0 bottom-0 z-20 space-y-3 px-3 pb-[max(env(safe-area-inset-bottom),0.75rem)]">
                {firstError && <p role="alert" className="mx-auto w-fit max-w-full rounded-full bg-red-600 px-3 py-1.5 text-center text-xs font-semibold text-white">{firstError}</p>}
                {isText ? (
                    <div className="flex items-center justify-between gap-2 px-1">
                        <span className={`text-xs ${background.ink === 'light' ? 'text-white/60' : 'text-black/50'}`}>{background.label}</span>
                        <span className={`text-xs tabular-nums ${background.ink === 'light' ? 'text-white/60' : 'text-black/50'}`}>{form.data.body.length}/{limits.body}</span>
                    </div>
                ) : photoPreview && (
                    <input value={form.data.caption} onChange={(event) => form.setData('caption', event.target.value.slice(0, limits.caption))}
                        placeholder="Add a caption" aria-label="Caption"
                        className="block min-h-12 w-full rounded-full border-0 bg-black/45 px-4 text-sm text-white ring-1 ring-white/15 backdrop-blur placeholder:text-white/60 focus:ring-2 focus:ring-white/60" />
                )}
                {isText && <BackgroundSwatches backgrounds={backgrounds} value={form.data.background} onChange={(value) => form.setData('background', value)} />}
                <div className="flex items-center justify-between gap-3">
                    <div className="flex rounded-full bg-black/45 p-1 ring-1 ring-white/15 backdrop-blur" role="tablist" aria-label="Story type">
                        {[['text', 'Text'], ['photo', 'Photo']].map(([kind, label]) => (
                            <button key={kind} type="button" role="tab" aria-selected={form.data.kind === kind}
                                onClick={() => { form.setData('kind', kind); if (kind === 'photo' && !form.data.photo) fileInput.current?.click(); }}
                                className={`min-h-10 rounded-full px-4 text-sm font-semibold transition ${form.data.kind === kind ? 'bg-white text-[#181B1E]' : 'text-white/80 hover:text-white'}`}>
                                {label}
                            </button>
                        ))}
                    </div>
                    <button type="button" onClick={share} disabled={!ready || form.processing}
                        className="flex min-h-12 items-center gap-2 rounded-full bg-green-700 px-5 text-sm font-bold text-white shadow-lg transition hover:bg-green-800 disabled:cursor-not-allowed disabled:bg-white/20 disabled:text-white/60 disabled:shadow-none">
                        {form.processing ? 'Sharing…' : 'Share'}
                        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                    </button>
                </div>
            </div>

            {tagging && (
                <div className="absolute inset-0 z-30 flex items-end bg-black/50" onClick={() => setTagging(false)}>
                    <div className="max-h-[70%] w-full overflow-y-auto rounded-t-3xl bg-[#1F2327] p-4 pb-[max(env(safe-area-inset-bottom),1rem)] text-white" onClick={(event) => event.stopPropagation()}>
                        <p className="mb-3 px-1 text-sm font-bold">Tag one of your products</p>
                        <ul className="space-y-2">
                            {products.map((product) => (
                                <li key={product.id}>
                                    <button type="button" onClick={() => { form.setData('listing_id', product.id); setTagging(false); }}
                                        className={`w-full rounded-2xl p-1 text-left ${product.id === form.data.listing_id ? 'ring-2 ring-green-500' : ''}`}>
                                        <ProductSticker listing={product} interactive={false} />
                                    </button>
                                </li>
                            ))}
                        </ul>
                        {taggedProduct && (
                            <button type="button" onClick={() => { form.setData('listing_id', null); setTagging(false); }} className="mt-3 flex min-h-12 w-full items-center justify-center rounded-2xl bg-white/10 text-sm font-semibold hover:bg-white/15">Remove tag</button>
                        )}
                    </div>
                </div>
            )}
        </StoryStage>
    );
}

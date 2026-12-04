// Developer 1: "Write a post" at the top of Community (text, optional photo,
// optional product tag). Posts stay up until the author deletes them.
import Avatar from '@/Components/UI/Avatar';
import Icon from '@/Components/UI/Icon';
import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const MAX_LENGTH = 1000;

export default function PostComposer({ me, products = [] }) {
    const form = useForm({ body: '', photo: null, listing_id: '' });
    const [open, setOpen] = useState(false);
    const [preview, setPreview] = useState(null);
    const fileInput = useRef(null);
    const ready = form.data.body.trim().length > 0 || form.data.photo;

    useEffect(() => () => preview && URL.revokeObjectURL(preview), [preview]);

    const choosePhoto = (event) => {
        const file = event.target.files?.[0];
        if (!file) return;
        if (preview) URL.revokeObjectURL(preview);
        setPreview(URL.createObjectURL(file));
        form.setData('photo', file);
        setOpen(true);
    };
    const removePhoto = () => { if (preview) URL.revokeObjectURL(preview); setPreview(null); form.setData('photo', null); };
    const submit = (event) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, listing_id: data.listing_id || null }));
        form.post(route('community.posts.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => { form.reset(); removePhoto(); setOpen(false); },
        });
    };

    return (
        <form onSubmit={submit} className="rounded-2xl bg-white p-4 shadow-sm">
            <div className="flex gap-3">
                <Avatar name={me.name} src={me.avatar_url} className="h-10 w-10 text-sm" tone="bg-gray-200 text-gray-700" />
                <div className="min-w-0 flex-1">
                    <label htmlFor="post-body" className="sr-only">Write a post</label>
                    <textarea id="post-body" value={form.data.body} onFocus={() => setOpen(true)}
                        onChange={(event) => form.setData('body', event.target.value.slice(0, MAX_LENGTH))}
                        rows={open ? 3 : 1} placeholder={open ? "What are you recycling or making?" : 'Write a post…'}
                        className="block w-full resize-none rounded-xl border-gray-200 bg-gray-50 text-[15px] focus:border-green-600 focus:bg-white focus:ring-green-600" />
                    {preview && (
                        <div className="relative mt-3">
                            <img src={preview} alt="" className="max-h-72 w-full rounded-xl object-cover" />
                            <button type="button" onClick={removePhoto} aria-label="Remove photo" className="absolute right-2 top-2 flex h-9 w-9 items-center justify-center rounded-full bg-black/60 text-white"><Icon name="close" className="h-4 w-4" /></button>
                        </div>
                    )}
                    {(form.errors.body || form.errors.photo || form.errors.listing_id) && (
                        <p className="mt-2 text-sm text-red-600">{form.errors.body || form.errors.photo || form.errors.listing_id}</p>
                    )}
                    {open && (
                        <div className="mt-3 flex flex-wrap items-center gap-2">
                            <button type="button" onClick={() => fileInput.current?.click()} className="inline-flex min-h-10 items-center gap-1.5 rounded-full border border-gray-200 px-3 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><circle cx="9" cy="11" r="2" /><path d="m21 17-5-5-9 7" /></svg>
                                Photo
                            </button>
                            {products.length > 0 && (
                                <select value={form.data.listing_id} onChange={(event) => form.setData('listing_id', event.target.value)} aria-label="Tag a product"
                                    className="min-h-10 max-w-[12rem] rounded-full border-gray-200 py-0 text-sm text-gray-700 focus:border-green-600 focus:ring-green-600">
                                    <option value="">Tag a product</option>
                                    {products.map((product) => <option key={product.id} value={product.id}>{product.title}</option>)}
                                </select>
                            )}
                            <span className="ml-auto text-xs tabular-nums text-gray-400">{form.data.body.length}/{MAX_LENGTH}</span>
                            <button type="submit" disabled={!ready || form.processing} className="min-h-10 rounded-full bg-green-700 px-5 text-sm font-bold text-white hover:bg-green-800 disabled:bg-gray-200 disabled:text-gray-500">
                                {form.processing ? 'Posting…' : 'Post'}
                            </button>
                        </div>
                    )}
                    <input ref={fileInput} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={choosePhoto} />
                </div>
            </div>
        </form>
    );
}

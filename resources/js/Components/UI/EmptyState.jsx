export default function EmptyState({ title, description, action }) {
    return (
        <div className="rounded-lg border border-dashed border-gray-300 bg-white px-6 py-10 text-center">
            <p className="font-medium text-gray-900">{title}</p>
            {description && <p className="mx-auto mt-1 max-w-md text-sm text-gray-500">{description}</p>}
            {action && <div className="mt-4 flex justify-center">{action}</div>}
        </div>
    );
}

export default function TextArea({ className = '', rows = 4, ...props }) {
    return (
        <textarea
            rows={rows}
            {...props}
            className={`block w-full rounded-md border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600 ${className}`}
        />
    );
}

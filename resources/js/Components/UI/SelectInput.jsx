// options: [{ value, label }] as sent by Laravel.
export default function SelectInput({ options = [], placeholder, className = '', ...props }) {
    return (
        <select
            {...props}
            className={`block w-full rounded-md border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600 ${className}`}
        >
            {placeholder !== undefined && <option value="">{placeholder}</option>}
            {options.map((o) => (
                <option key={o.value} value={o.value}>{o.label}</option>
            ))}
        </select>
    );
}

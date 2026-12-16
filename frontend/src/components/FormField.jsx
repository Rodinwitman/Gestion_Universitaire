export default function FormField({
  label,
  name,
  type = 'text',
  as = 'input',
  value,
  onChange,
  error,
  autoComplete,
  min,
  rows,
}) {
  const className = `mt-1 w-full rounded-lg border px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-indigo-500 ${
    error ? 'border-red-500' : 'border-slate-300'
  }`

  return (
    <div>
      <label htmlFor={name} className="block text-sm font-medium text-slate-700">
        {label}
      </label>

      {as === 'textarea' ? (
        <textarea
          id={name}
          name={name}
          value={value}
          onChange={onChange}
          rows={rows ?? 4}
          required
          className={className}
        />
      ) : (
        <input
          id={name}
          name={name}
          type={type}
          value={value}
          onChange={onChange}
          autoComplete={autoComplete}
          min={min}
          required
          className={className}
        />
      )}

      {error && <p className="mt-1 text-sm text-red-600">{error}</p>}
    </div>
  )
}

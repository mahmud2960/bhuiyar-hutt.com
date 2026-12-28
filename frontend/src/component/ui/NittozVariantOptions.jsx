export default function NittozVariantOptions({ options, selected, field, onSelect }) {
  return (
    <fieldset className="min-w-0">
      <legend className="mb-3 font-semibold">Select Variant</legend>
      <div className="flex flex-wrap gap-2 sm:gap-3">
        {options.map(({ size }) => (
          <label
            key={size}
            className={`relative inline-flex min-h-11 max-w-full cursor-pointer items-center rounded-xl border px-4 py-2 text-sm font-semibold [overflow-wrap:anywhere] transition focus-within:ring-2 focus-within:ring-green-700 focus-within:ring-offset-2 ${selected === size
              ? 'border-green-700 bg-green-50 text-green-800'
              : 'border-slate-200 bg-white text-slate-700 hover:border-green-600'
            }`}
          >
            <input
              type="radio"
              value={size}
              {...field}
              onChange={(event) => {
                field.onChange(event);
                onSelect?.(size);
              }}
              className="sr-only"
            />
            {/* The supplier SKU is part of the stored value, not the display label. */}
            {size.replace(/\s+\([^()]+\)$/, '')}
          </label>
        ))}
      </div>
    </fieldset>
  );
}

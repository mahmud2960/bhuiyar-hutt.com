import AddIcon from '@mui/icons-material/Add';
import RemoveIcon from '@mui/icons-material/Remove';

const buttonClass = 'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 disabled:shadow-none';

const QuantityStepper = ({ quantity, max, onChange, disabled = false, label = 'Quantity' }) => (
  <div role="group" aria-label={label} className="inline-flex items-center gap-1 rounded-xl border border-primary-200 bg-primary-50 p-1">
    <button
      type="button"
      aria-label="Decrease quantity"
      disabled={disabled || quantity <= 1}
      onClick={() => onChange(quantity - 1)}
      className={`${buttonClass} bg-white text-primary-700 shadow-sm hover:bg-primary-100`}
    >
      <RemoveIcon fontSize="small" />
    </button>
    <output aria-live="polite" className="min-w-[2.5rem] text-center text-base font-extrabold tabular-nums text-gray-900">
      {quantity}
    </output>
    <button
      type="button"
      aria-label="Increase quantity"
      disabled={disabled || (max != null && quantity >= max)}
      onClick={() => onChange(quantity + 1)}
      className={`${buttonClass} bg-primary-600 text-white shadow-sm hover:bg-primary-700`}
    >
      <AddIcon fontSize="small" />
    </button>
  </div>
);

export default QuantityStepper;

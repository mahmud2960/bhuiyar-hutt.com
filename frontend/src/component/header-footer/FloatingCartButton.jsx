import ShoppingBagOutlinedIcon from '@mui/icons-material/ShoppingBagOutlined';
import './floating-cart-button.css';

export default function FloatingCartButton({ count, isOpen, onOpen }) {
  const label = count === undefined ? 'Cart' : `${count} ${count === 1 ? 'Item' : 'Items'}`;

  return (
    <button type="button" className="storefront-cart-float" onClick={onOpen}
      aria-label={`Open cart${count === undefined ? '' : `, ${label.toLowerCase()}`}`}
      aria-haspopup="dialog" aria-expanded={isOpen}>
      <ShoppingBagOutlinedIcon aria-hidden="true" />
      <span aria-live="polite">{label}</span>
    </button>
  );
}

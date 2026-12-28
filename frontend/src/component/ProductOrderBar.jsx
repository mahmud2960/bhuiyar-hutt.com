import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import ShoppingBagIcon from '@mui/icons-material/ShoppingBag';
import './product-order-bar.css';

const taka = new Intl.NumberFormat('en-BD', { maximumFractionDigits: 2 });
const SHOW_AFTER_SCROLL = 96;

const ProductOrderBar = ({ name, image, price, regularPrice, isOrdering, onOrder }) => {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const update = () => setVisible(window.scrollY >= SHOW_AFTER_SCROLL);
    update();
    window.addEventListener('scroll', update, { passive: true });
    return () => window.removeEventListener('scroll', update);
  }, []);

  if (!visible) return null;

  return createPortal(
    <aside className="product-order-bar" aria-label="Quick order for this product">
      {image && <img className="product-order-bar-image" src={image} alt="" width="56" height="56" />}
      <div className="product-order-bar-info">
        <span className="product-order-bar-name">{name}</span>
        <div className="product-order-bar-prices">
          <span className="text-primary-700">৳{taka.format(price)}</span>
          {regularPrice > price && <del>৳{taka.format(regularPrice)}</del>}
        </div>
      </div>
      <button
        type="button"
        className="product-order-bar-action bg-primary-700 text-white hover:bg-primary-800"
        onClick={onOrder}
        disabled={isOrdering}
      >
        <ShoppingBagIcon aria-hidden="true" fontSize="small" />
        {isOrdering ? 'Ordering…' : 'Order Now'}
      </button>
    </aside>,
    document.body
  );
};

export default ProductOrderBar;

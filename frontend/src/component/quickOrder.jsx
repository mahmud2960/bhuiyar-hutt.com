
import { useRef } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAddToCartMutation } from '../redux/features/api';
import toast from 'react-hot-toast';
import ShoppingBagIcon from '@mui/icons-material/ShoppingBag';
import Loader from './ui/Loader';
import { getApiErrorMessage } from '../utils/apiError';
import ProductOrderBar from './ProductOrderBar';

const QuickOrder = ({
  data,
  id,
  label = 'Order Now',
  floatingProduct,
  beforeOrder,
}) => {
  const navigate = useNavigate();

  const [addToCart, { isLoading }] = useAddToCartMutation();
  const ordering = useRef(false);

  const handleQuickOrder = async () => {
    if (ordering.current || (beforeOrder && !beforeOrder())) return;
    if (!id) {
      toast.error('Invalid product');
      return;
    }

    const qty = Number(data?.qty) || 1;

    const size = data?.size ?? data?.sizes ?? null;
    const color = data?.color ?? data?.colors ?? null;

    // Price and cart identity are verified
    // by the backend. No IP is required.
    const payload = {
      qty,
      size,
      color,
    };

    ordering.current = true;
    try {
      const response = await addToCart({
        id,
        data: payload,
      }).unwrap();

      if (response?.success) {
        toast.success(
          response?.message || 'Product added successfully'
        );

        const confirmedPrice = Number(
          response?.data?.price ??
          data?.discount_price ??
          data?.regular_price ??
          0
        );

        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({
          event: 'add_to_cart',
          event_id: `add_to_cart_${Date.now()}_${id}`,
          ecommerce: {
            currency: 'BDT',
            value: confirmedPrice * qty,
            items: [{
              item_id: id,
              item_name: data?.name || '',
              item_category: data?.category?.name || 'Unknown',
              item_variant: [color, size].filter(Boolean).join(' / '),
              price: confirmedPrice,
              quantity: qty,
            }],
          },
        });

        navigate('/checkout');
      } else {
        toast.error(
          response?.message || 'Failed to add product'
        );
      }
    } catch (error) {
      console.error('Quick Order error:', error);

      toast.error(
        getApiErrorMessage(error, 'Failed to add product')
      );
    } finally {
      ordering.current = false;
    }
  };

  return (
    <>
      <button
        type="button"
        onClick={handleQuickOrder}
        disabled={isLoading}
        className="group flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-primary-500 to-primary-700 px-4 py-3 text-sm font-extrabold text-white shadow-lg shadow-primary-200 transition duration-300 hover:-translate-y-1 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-70"
      >
        {isLoading ? (
          <Loader />
        ) : (
          <>
            <ShoppingBagIcon sx={{ fontSize: 19 }} />
            <span>{label}</span>
          </>
        )}
      </button>
      {floatingProduct && <ProductOrderBar key={id} {...floatingProduct} onOrder={handleQuickOrder} isOrdering={isLoading} />}
    </>
  );
};

export default QuickOrder;

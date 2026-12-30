
import { useCallback, useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { Link, useNavigate, useOutletContext } from 'react-router-dom';
import { useDispatch } from 'react-redux';
import { Rating } from '@mui/material';

import StarIcon from '@mui/icons-material/Star';
import CloseIcon from '@mui/icons-material/Close';
import ShoppingCartIcon from '@mui/icons-material/ShoppingCart';
import LocalOfferIcon from '@mui/icons-material/LocalOffer';
import VisibilityIcon from '@mui/icons-material/Visibility';
import FavoriteBorderIcon from '@mui/icons-material/FavoriteBorder';

import toast from 'react-hot-toast';

import {
  Api,
  useAddToCartMutation,
} from '../redux/features/api';
import { getApiErrorMessage } from '../utils/apiError';

// Return unique, nonempty string values.
const uniqueValues = (values) => [
  ...new Set(
    values
      .filter((value) => value !== null && value !== undefined)
      .map((value) => String(value).trim())
      .filter(Boolean)
  ),
];

// Check the actual product details, not is_variable.
const getProductOptions = (product) => {
  const images = product?.product_images || [];

  const colors = uniqueValues([
    ...(product?.colors || []).map((item) => item?.color),
    ...images.map((item) => item?.color),
  ]);

  const sizes = uniqueValues([
    ...(product?.sizes || []).map((item) => item?.size),
    ...images.map((item) => item?.size),
  ]);

  return { colors, sizes };
};

const getBasePrice = (product) => {
  const discount = Number(product?.discount_price);

  if (Number.isFinite(discount) && discount > 0) {
    return discount;
  }

  return Number(product?.regular_price) || 0;
};

const money = (value) =>
  `৳ ${Number(value || 0).toLocaleString('en-BD', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;

const Products = ({ products, trending = false }) => {
  const { isMarket, isDesignThree, isDesignFour, marketProductActions } = useOutletContext() ?? {};
  const showBothMarketActions = marketProductActions === 'both';
  const showMarketCart = marketProductActions !== 'order';
  const showMarketOrder = showBothMarketActions || marketProductActions === 'order';
  const dispatch = useDispatch();
  const navigate = useNavigate();

  const [addToCart] = useAddToCartMutation();

  const [loadingKey, setLoadingKey] = useState(null);
  const [modalProduct, setModalProduct] = useState(null);
  const [modalAction, setModalAction] = useState('cart');

  const [selectedColor, setSelectedColor] = useState('');
  const [selectedSize, setSelectedSize] = useState('');
  const [quantity, setQuantity] = useState(1);
  const [saving, setSaving] = useState(false);

  const productList = Array.isArray(products)
    ? products
    : products?.data || [];

  const { colors, sizes } = getProductOptions(modalProduct);

  const selectedImage = modalProduct?.product_images?.find(
    (image) =>
      (selectedSize && String(image?.size) === selectedSize) ||
      (selectedColor && String(image?.color) === selectedColor)
  );

  const priceVariant = modalProduct?.product_images?.find(
    (image) =>
      selectedSize &&
      String(image?.size) === selectedSize &&
      image?.price !== null &&
      image?.price !== undefined &&
      image?.price !== ''
  );

  const price = priceVariant
    ? Number(priceVariant.price)
    : getBasePrice(modalProduct);

  const getProductUrl = (product) =>
    Number(product?.is_variable) === 1
      ? `/variable-details/${product?.slug}`
      : `/product-details/${product?.slug}`;

  const closeModal = useCallback(() => {
    if (saving) return;

    setModalProduct(null);
    setSelectedColor('');
    setSelectedSize('');
    setQuantity(1);
  }, [saving]);

  useEffect(() => {
    if (!modalProduct) return;

    const oldOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    const handleEscape = (event) => {
      if (event.key === 'Escape' && !saving) {
        closeModal();
      }
    };

    document.addEventListener('keydown', handleEscape);

    return () => {
      document.body.style.overflow = oldOverflow;
      document.removeEventListener('keydown', handleEscape);
    };
  }, [closeModal, modalProduct, saving]);

  const submitCart = async (
    product,
    action,
    color = null,
    size = null,
    qty = 1
  ) => {
    const response = await addToCart({
      id: product.id,
      data: {
        qty,
        color,
        size,
      },
    }).unwrap();

    if (!response?.success) {
      throw new Error(
        response?.message || 'Unable to add product'
      );
    }

    toast.success(
      response?.message || 'Product added successfully'
    );

    const confirmedPrice = Number(
      response?.data?.price ??
      product?.discount_price ??
      product?.regular_price ??
      0
    );

    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ ecommerce: null });
    window.dataLayer.push({
      event: 'add_to_cart',
      event_id: `add_to_cart_${Date.now()}_${product.id}`,
      ecommerce: {
        currency: 'BDT',
        value: confirmedPrice * Number(qty || 1),
        items: [{
          item_id: product.id,
          item_name: product.name || '',
          item_category: product?.category?.name || 'Unknown',
          item_variant: [color, size].filter(Boolean).join(' / '),
          price: confirmedPrice,
          quantity: Number(qty || 1),
        }],
      },
    });

    if (action === 'order') {
      navigate('/checkout');
    }

    return response;
  };

  // Called by BOTH Add Cart and Order Now.
  // Fetch full details because listing data may
  // not contain the colors and sizes relations.
  const handleProductAction = async (product, action) => {
    if (!product?.id || !product?.slug) {
      toast.error('Product information is unavailable');
      return;
    }

    const key = `${action}-${product.id}`;

    if (loadingKey || saving) return;

    try {
      setLoadingKey(key);

      const detailResponse = await dispatch(
        Api.endpoints.getSpecificProduct.initiate(
          product.slug,
          { subscribe: false }
        )
      ).unwrap();

      const fullProduct = detailResponse?.data?.product;

      if (!fullProduct?.id) {
        throw new Error('Product details could not be loaded');
      }

      if (
        fullProduct.qty !== null &&
        fullProduct.qty !== undefined &&
        Number(fullProduct.qty) <= 0
      ) {
        toast.error('This product is out of stock');
        return;
      }

      const options = getProductOptions(fullProduct);

      // ANY product with Color OR Size opens popup.
      // is_variable is NOT used for this decision.
      if (
        options.colors.length > 0 ||
        options.sizes.length > 0
      ) {
        setSelectedColor('');
        setSelectedSize('');
        setQuantity(1);
        setModalAction(action);
        setModalProduct(fullProduct);
        return;
      }

      // No color and no size: add directly.
      await submitCart(
        fullProduct,
        action,
        null,
        null,
        1
      );
    } catch (error) {
      console.error('Product action error:', error);

      toast.error(
        getApiErrorMessage(error, 'Unable to process this product')
      );
    } finally {
      setLoadingKey(null);
    }
  };

  const handleModalSubmit = async () => {
    if (!modalProduct || saving) return;

    if (colors.length > 0 && !selectedColor) {
      toast.error('Please select a color');
      return;
    }

    if (sizes.length > 0 && !selectedSize) {
      toast.error('Please select a size');
      return;
    }

    if (
      modalProduct.qty !== null &&
      modalProduct.qty !== undefined &&
      quantity > Number(modalProduct.qty)
    ) {
      toast.error('Requested quantity exceeds stock');
      return;
    }

    try {
      setSaving(true);

      await submitCart(
        modalProduct,
        modalAction,
        selectedColor || null,
        selectedSize || null,
        quantity
      );

      setModalProduct(null);
      setSelectedColor('');
      setSelectedSize('');
      setQuantity(1);
    } catch (error) {
      console.error('Variant cart error:', error);

      toast.error(
        error?.data?.message ||
        error?.message ||
        'Failed to add selected product'
      );
    } finally {
      setSaving(false);
    }
  };

  return (
    <>
      {/* PRODUCT GRID */}
      {productList.length > 0 ? (
        <div className={isMarket ? 'market-products' : 'grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6'}>
          {productList.map((product, index) => {
            const regularPrice =
              Number(product?.regular_price) || 0;

            const discountPrice =
              Number(product?.discount_price) || 0;

            const hasDiscount = discountPrice > 0;

            const discountPercent =
              hasDiscount && regularPrice > discountPrice
                ? Math.round(
                  ((regularPrice - discountPrice) /
                    regularPrice) *
                  100
                )
                : 0;

            const cartLoading =
              loadingKey === `cart-${product.id}`;

            const orderLoading =
              loadingKey === `order-${product.id}`;

            const outOfStock =
              product.qty !== null &&
              product.qty !== undefined &&
              Number(product.qty) <= 0;

            if (isMarket) {
              return (
                <article key={product.id || index} className={`market-product${isDesignThree ? ' design-three-product' : ''}${isDesignFour ? ' design-four-product' : ''}`}>
                  {trending && <span className="market-product-trending">Trending</span>}
                  {discountPercent > 0 && <span className="market-product-saving market-product-image-saving">Save {discountPercent}%</span>}
                  <Link to={getProductUrl(product)} className="market-product-link">
                    <div className="market-product-image">
                      {product.imageUrl && <img
                        src={product.imageUrl}
                        alt=""
                        loading="lazy"
                        onError={(event) => {
                          if (!isDesignFour || event.currentTarget.dataset.fallbackApplied) return;
                          event.currentTarget.dataset.fallbackApplied = 'true';
                          event.currentTarget.src = `${import.meta.env.BASE_URL}images/product-image.jpg`;
                        }}
                      />}
                    </div>
                    <h3>{product.name}</h3>
                  </Link>
                  <p className="market-product-prices">
                    <strong>{money(getBasePrice(product))}</strong>
                    {discountPercent > 0 && <del>{money(regularPrice)}</del>}
                    {discountPercent > 0 && <span className="market-product-price-saving">Save {discountPercent}%</span>}
                  </p>
                  {isDesignThree && <div className="d3-product-rating">
                    <Rating value={Number(product.rating) || 0} readOnly precision={0.5} size="small" emptyIcon={<StarIcon style={{ opacity: 0.32 }} fontSize="inherit" />} />
                    <span>({Number(product.reviews_count ?? product.reviews?.length ?? 0)})</span>
                  </div>}
                  {outOfStock ? (
                    <span className="market-add market-stock-label">Out of Stock</span>
                  ) : (
                    <div className={showBothMarketActions ? 'market-card-actions market-card-actions-both' : 'market-card-actions'}>
                      {showMarketCart && (
                        <button type="button" className="market-add" disabled={Boolean(loadingKey)} onClick={() => handleProductAction(product, 'cart')}>
                          {!showBothMarketActions && <ShoppingCartIcon sx={{ fontSize: 17 }} />}
                          {cartLoading ? 'Adding…' : 'Add to Cart'}
                        </button>
                      )}
                      {showMarketOrder && (
                        <button type="button" className="market-add market-order-now" disabled={Boolean(loadingKey)} onClick={() => handleProductAction(product, 'order')}>
                          {orderLoading ? 'Loading…' : 'Order Now'}
                        </button>
                      )}
                    </div>
                  )}
                </article>
              );
            }

            return (
              <div
                key={product.id || index}
                className="group relative overflow-hidden rounded-3xl border border-primary-50 bg-white shadow-md transition duration-300 hover:-translate-y-2 hover:shadow-2xl"
              >
                {product.product_type && (
                  <span className="absolute left-3 top-3 z-20 rounded-full bg-primary-500 px-3 py-1 text-[10px] font-extrabold uppercase text-white shadow-md">
                    {product.product_type}
                  </span>
                )}

                {discountPercent > 0 && (
                  <span className="absolute right-3 top-3 z-20 flex items-center gap-1 rounded-full bg-secondary-950 px-3 py-1 text-[10px] font-bold text-white">
                    <LocalOfferIcon sx={{ fontSize: 13 }} />
                    {discountPercent}% OFF
                  </span>
                )}

                <Link
                  to={getProductUrl(product)}
                  className="block"
                >
                  <div className="relative overflow-hidden bg-gradient-to-b from-primary-50 to-white p-3">
                    <div className="flex h-40 items-center justify-center overflow-hidden rounded-2xl bg-white md:h-48">
                      <img
                        src={product.imageUrl}
                        alt={product.name}
                        loading="lazy"
                        className="h-full w-full object-contain transition duration-500 group-hover:scale-110"
                      />
                    </div>

                    <div className="absolute bottom-4 left-1/2 flex -translate-x-1/2 gap-2 opacity-0 transition group-hover:opacity-100">
                      <span className="flex h-9 w-9 items-center justify-center rounded-full bg-white shadow-lg">
                        <VisibilityIcon sx={{ fontSize: 18 }} />
                      </span>

                      <span className="flex h-9 w-9 items-center justify-center rounded-full bg-white shadow-lg">
                        <FavoriteBorderIcon sx={{ fontSize: 18 }} />
                      </span>
                    </div>
                  </div>

                  <div className="p-4">
                    <h4 className="line-clamp-2 min-h-[46px] text-sm font-bold text-secondary-950 lg:text-base">
                      {product.name}
                    </h4>

                    <div className="mt-2">
                      <Rating
                        value={Number(product.rating) || 0}
                        readOnly
                        precision={0.5}
                        size="small"
                        emptyIcon={
                          <StarIcon
                            style={{ opacity: 0.45 }}
                            fontSize="inherit"
                          />
                        }
                      />
                    </div>

                    <div className="mt-3 min-h-[45px]">
                      <p className="text-lg font-extrabold text-primary-600">
                        {hasDiscount
                          ? product.discount_price
                          : product.regular_price}{' '}
                        TK.
                      </p>

                      {hasDiscount && (
                        <p className="text-sm font-semibold text-secondary-400 line-through">
                          {product.regular_price} TK.
                        </p>
                      )}
                    </div>
                  </div>
                </Link>

                <div className="px-4 pb-4">
                  {outOfStock ? (
                    <div className="flex h-10 items-center justify-center rounded-xl bg-gray-200 text-xs font-bold text-gray-600">
                      Stock Out
                    </div>
                  ) : (
                    <div className="grid grid-cols-2 gap-2">
                      <button
                        type="button"
                        onClick={() =>
                          handleProductAction(product, 'cart')
                        }
                        disabled={Boolean(loadingKey)}
                        className="flex h-10 items-center justify-center gap-1 rounded-xl bg-gradient-to-r from-primary-500 to-primary-700 px-2 text-[10px] font-extrabold text-white shadow-md disabled:opacity-60 sm:text-xs"
                      >
                        <ShoppingCartIcon sx={{ fontSize: 14 }} />
                        {cartLoading ? 'Loading...' : 'Add Cart'}
                      </button>

                      <button
                        type="button"
                        onClick={() =>
                          handleProductAction(product, 'order')
                        }
                        disabled={Boolean(loadingKey)}
                        className="flex h-10 items-center justify-center rounded-xl bg-gradient-to-r from-primary-500 to-primary-700 px-2 text-[10px] font-extrabold text-white shadow-md disabled:opacity-60 sm:text-xs"
                      >
                        {orderLoading ? 'Loading...' : 'Order Now'}
                      </button>
                    </div>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      ) : (
        <div className="flex min-h-[320px] items-center justify-center rounded-3xl bg-white shadow-md">
          <p className="text-xl font-bold text-secondary-500">
            There is no products
          </p>
        </div>
      )}

      {/* COLOR / SIZE POPUP */}
      {modalProduct &&
        createPortal(
          <div
            className="fixed inset-0 z-[10000] flex items-center justify-center bg-black/60 px-3 py-5 backdrop-blur-[2px]"
            onMouseDown={(event) => {
              if (event.target === event.currentTarget) {
                closeModal();
              }
            }}
          >
            <div
              role="dialog"
              aria-modal="true"
              aria-label="Select product options"
              className="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl"
            >
              <div className="flex items-center justify-between border-b px-5 py-4">
                <div>
                  <h2 className="text-lg font-extrabold">
                    Select Product Options
                  </h2>

                  <p className="text-xs text-gray-500">
                    Select available options before adding
                  </p>
                </div>

                <button
                  type="button"
                  onClick={closeModal}
                  disabled={saving}
                  className="rounded-full bg-gray-100 p-2 disabled:opacity-50"
                  aria-label="Close popup"
                >
                  <CloseIcon />
                </button>
              </div>

              <div className="max-h-[65vh] overflow-y-auto px-5 py-5">
                <div className="mb-5 flex gap-4 rounded-2xl bg-gray-50 p-3">
                  <img
                    src={
                      selectedImage?.imageUrl ||
                      modalProduct.imageUrl
                    }
                    alt={modalProduct.name}
                    className="h-24 w-24 rounded-xl bg-white object-contain"
                  />

                  <div className="min-w-0 flex-1">
                    <h3 className="line-clamp-2 font-bold">
                      {modalProduct.name}
                    </h3>

                    <p className="mt-3 text-xl font-extrabold text-primary-600">
                      {money(price)}
                    </p>
                  </div>
                </div>

                {colors.length > 0 && (
                  <div className="mb-5">
                    <h4 className="mb-3 font-bold">
                      Select Color *
                    </h4>

                    <div className="flex flex-wrap gap-2">
                      {colors.map((color) => (
                        <button
                          key={color}
                          type="button"
                          onClick={() =>
                            setSelectedColor(color)
                          }
                          className={`rounded-xl border-2 px-4 py-2.5 text-sm font-semibold ${selectedColor === color
                              ? 'border-primary-500 bg-primary-50 text-primary-700'
                              : 'border-gray-200 text-gray-700'
                            }`}
                        >
                          {color}
                        </button>
                      ))}
                    </div>
                  </div>
                )}

                {sizes.length > 0 && (
                  <div className="mb-5">
                    <h4 className="mb-3 font-bold">
                      Select Size *
                    </h4>

                    <div className="flex flex-wrap gap-2">
                      {sizes.map((size) => (
                        <button
                          key={size}
                          type="button"
                          onClick={() =>
                            setSelectedSize(size)
                          }
                          className={`rounded-xl border-2 px-4 py-2.5 text-sm font-semibold ${selectedSize === size
                              ? 'border-primary-500 bg-primary-50 text-primary-700'
                              : 'border-gray-200 text-gray-700'
                            }`}
                        >
                          {size}
                        </button>
                      ))}
                    </div>
                  </div>
                )}

                <div className="mb-5">
                  <h4 className="mb-3 font-bold">
                    Quantity
                  </h4>

                  <div className="inline-flex items-center overflow-hidden rounded-xl border">
                    <button
                      type="button"
                      onClick={() =>
                        setQuantity((q) => Math.max(1, q - 1))
                      }
                      disabled={quantity <= 1}
                      className="h-11 w-12 bg-gray-50 text-xl disabled:opacity-40"
                    >
                      -
                    </button>

                    <span className="min-w-12 text-center font-bold">
                      {quantity}
                    </span>

                    <button
                      type="button"
                      onClick={() =>
                        setQuantity((q) => q + 1)
                      }
                      className="h-11 w-12 bg-gray-50 text-xl"
                    >
                      +
                    </button>
                  </div>
                </div>

                <div className="flex items-center justify-between rounded-xl bg-primary-50 p-4">
                  <span className="font-semibold">
                    Total
                  </span>

                  <span className="text-xl font-extrabold text-primary-600">
                    {money(price * quantity)}
                  </span>
                </div>
              </div>

              <div className="border-t p-5">
                <button
                  type="button"
                  onClick={handleModalSubmit}
                  disabled={
                    saving ||
                    (colors.length > 0 && !selectedColor) ||
                    (sizes.length > 0 && !selectedSize)
                  }
                  className="flex w-full items-center justify-center gap-2 rounded-xl bg-primary-500 px-5 py-3.5 font-extrabold text-white disabled:opacity-50"
                >
                  <ShoppingCartIcon fontSize="small" />

                  {saving
                    ? 'Processing...'
                    : modalAction === 'order'
                      ? 'Add & Checkout'
                      : 'Add to Cart'}
                </button>
              </div>
            </div>
          </div>,
          document.body
        )}
    </>
  );
};

export default Products;

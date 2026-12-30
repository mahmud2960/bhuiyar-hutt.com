
import { useEffect, useMemo, useState } from 'react';
import { createPortal } from 'react-dom';
import toast from 'react-hot-toast';

import CloseIcon from '@mui/icons-material/Close';
import CheckCircleOutlineIcon from '@mui/icons-material/CheckCircleOutline';
import ShoppingCartOutlinedIcon from '@mui/icons-material/ShoppingCartOutlined';

import { baseApi } from '../redux/features/base-api';
import { useGetSpecificProductQuery } from '../redux/features/api';

// Separate endpoint, so existing api.jsx does not need
// to be changed and quantity update keeps working.
const cartVariantApi = baseApi.injectEndpoints({
    endpoints: (builder) => ({
        updateCartVariant: builder.mutation({
            query: ({ id, color, size, qty }) => ({
                url: `/cart/${id}`,
                method: 'PUT',
                body: { color, size, qty },
            }),
            invalidatesTags: ['carts'],
        }),
    }),
});

const { useUpdateCartVariantMutation } = cartVariantApi;

const uniqueOptions = (values) =>
    [...new Set(
        values
            .filter((value) => value !== null && value !== undefined)
            .map((value) => String(value).trim())
            .filter(Boolean)
    )];

const money = (value) =>
    `৳ ${Number(value || 0).toLocaleString('en-BD', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;

const getOptions = (product) => {
    const images = product?.product_images || [];

    return {
        colors: uniqueOptions([
            ...(product?.colors || []).map((item) => item?.color),
            ...images.map((item) => item?.color),
        ]),
        sizes: uniqueOptions([
            ...(product?.sizes || []).map((item) => item?.size),
            ...images.map((item) => item?.size),
        ]),
    };
};

const CartVariantModal = ({
    isOpen,
    cartItem,
    onClose,
}) => {
    const [selectedColor, setSelectedColor] = useState('');
    const [selectedSize, setSelectedSize] = useState('');
    const [quantity, setQuantity] = useState(1);

    const slug = cartItem?.product?.slug;

    const {
        data: productResponse,
        isLoading: productLoading,
        isError: productError,
    } = useGetSpecificProductQuery(slug, {
        skip: !isOpen || !slug,
    });

    const [
        updateCartVariant,
        { isLoading: saving },
    ] = useUpdateCartVariantMutation();

    const product = productResponse?.data?.product;
    const cartItemId = cartItem?.id;
    const cartItemColor = cartItem?.color || '';
    const cartItemSize = cartItem?.size || '';
    const cartItemQuantity = Math.max(1, Number(cartItem?.qty) || 1);
    const options = useMemo(
        () => getOptions(product),
        [product]
    );

    // Restore the item's current selections each time
    // a different cart item is opened.
    useEffect(() => {
        if (!isOpen || !cartItemId) return;

        setSelectedColor(cartItemColor);
        setSelectedSize(cartItemSize);
        setQuantity(cartItemQuantity);
    }, [
        isOpen,
        cartItemId,
        cartItemColor,
        cartItemSize,
        cartItemQuantity,
    ]);

    useEffect(() => {
        if (!isOpen) return;

        const previousOverflow = document.body.style.overflow;

        document.body.style.overflow = 'hidden';

        const onKeyDown = (event) => {
            if (event.key === 'Escape' && !saving) {
                onClose();
            }
        };

        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.body.style.overflow = previousOverflow;
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [isOpen, saving, onClose]);

    const selectedImage = product?.product_images?.find(
        (image) =>
            (selectedSize &&
                String(image?.size) === selectedSize) ||
            (selectedColor &&
                String(image?.color) === selectedColor)
    );

    // Keep the same size-based preview pricing rule
    // currently used by ProductController.
    const priceVariant = product?.product_images?.find(
        (image) =>
            selectedSize &&
            String(image?.size) === selectedSize &&
            image?.price !== null &&
            image?.price !== undefined &&
            image?.price !== ''
    );

    const basePrice = Number(product?.discount_price) > 0
        ? Number(product.discount_price)
        : Number(product?.regular_price || 0);

    const nittozPrices = product?.nittoz_variant_prices;
    const unitPrice = nittozPrices
        ? Number(nittozPrices[selectedSize] ?? basePrice)
        : priceVariant &&
        Number.isFinite(Number(priceVariant.price))
        ? Number(priceVariant.price)
        : basePrice;

    const hasOptions =
        options.colors.length > 0 ||
        options.sizes.length > 0;

    const canSave =
        Boolean(product && cartItem) &&
        (!options.colors.length || Boolean(selectedColor)) &&
        (!options.sizes.length || Boolean(selectedSize)) &&
        quantity >= 1 &&
        !saving;

    const handleSave = async () => {
        if (!canSave) return;

        if (
            product.qty !== null &&
            product.qty !== undefined &&
            quantity > Number(product.qty)
        ) {
            toast.error('Requested quantity exceeds available stock.');
            return;
        }

        try {
            const response = await updateCartVariant({
                id: cartItem.id,
                color: selectedColor || null,
                size: selectedSize || null,
                qty: quantity,
            }).unwrap();

            if (!response?.success) {
                throw new Error(
                    response?.message || 'Cart update failed.'
                );
            }

            toast.success(
                response.message || 'Product options updated.'
            );

            onClose();
        } catch (error) {
            const validationMessage = error?.data?.errors
                ? Object.values(error.data.errors).flat()[0]
                : null;

            toast.error(
                validationMessage ||
                error?.data?.message ||
                error?.message ||
                'Unable to update product options.'
            );
        }
    };

    if (!isOpen || !cartItem) return null;

    return createPortal(
        <div
            className="fixed inset-0 z-[11000] flex items-center justify-center bg-black/60 px-3 py-5 backdrop-blur-[2px]"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget && !saving) {
                    onClose();
                }
            }}
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-label="Change product color and size"
                className="flex max-h-[90dvh] w-full max-w-lg flex-col overflow-hidden rounded-3xl bg-white shadow-2xl"
            >
                {/* Header */}
                <div className="flex shrink-0 items-center justify-between border-b px-5 py-4">
                    <div>
                        <h2 className="text-lg font-extrabold text-gray-900">
                            Change Product Options
                        </h2>

                        <p className="text-xs text-gray-500">
                            Update color, size and quantity
                        </p>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        disabled={saving}
                        aria-label="Close popup"
                        className="rounded-full bg-gray-100 p-2 text-gray-700 hover:bg-gray-200 disabled:opacity-50"
                    >
                        <CloseIcon />
                    </button>
                </div>

                {/* Content */}
                <div className="min-h-0 flex-1 overflow-y-auto px-5 py-5">
                    {productLoading ? (
                        <div className="animate-pulse space-y-4">
                            <div className="h-24 rounded-xl bg-gray-100" />
                            <div className="h-12 rounded-xl bg-gray-100" />
                            <div className="h-12 rounded-xl bg-gray-100" />
                        </div>
                    ) : productError || !product ? (
                        <div className="py-12 text-center">
                            <p className="font-semibold text-red-600">
                                Unable to load product options.
                            </p>

                            <p className="mt-2 text-sm text-gray-500">
                                Please close this popup and try again.
                            </p>
                        </div>
                    ) : (
                        <>
                            {/* Product Summary */}
                            <div className="mb-5 flex gap-4 rounded-2xl bg-gray-50 p-3">
                                <img
                                    src={
                                        selectedImage?.imageUrl ||
                                        product.imageUrl
                                    }
                                    alt={product.name}
                                    className="h-24 w-24 shrink-0 rounded-xl bg-white object-contain"
                                />

                                <div className="min-w-0 flex-1">
                                    <h3 className="line-clamp-2 font-bold text-gray-900">
                                        {product.name}
                                    </h3>

                                    <p className="mt-3 text-xl font-extrabold text-primary-600">
                                        {money(unitPrice)}
                                    </p>

                                    <p className="text-xs text-gray-500">
                                        Current selection: {[
                                            cartItem.color,
                                            cartItem.size,
                                        ].filter(Boolean).join(' / ') || 'Default'}
                                    </p>
                                </div>
                            </div>

                            {/* Color */}
                            {options.colors.length > 0 && (
                                <div className="mb-5">
                                    <h4 className="mb-3 text-sm font-bold text-gray-900">
                                        Select Color *
                                    </h4>

                                    <div className="flex flex-wrap gap-2">
                                        {options.colors.map((color) => (
                                            <button
                                                key={color}
                                                type="button"
                                                onClick={() => setSelectedColor(color)}
                                                disabled={saving}
                                                className={`rounded-xl border-2 px-4 py-2.5 text-sm font-semibold transition ${selectedColor === color
                                                        ? 'border-primary-500 bg-primary-50 text-primary-700'
                                                        : 'border-gray-200 bg-white text-gray-700 hover:border-primary-200'
                                                    }`}
                                            >
                                                {color}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* Size */}
                            {options.sizes.length > 0 && (
                                <div className="mb-5">
                                    <h4 className="mb-3 text-sm font-bold text-gray-900">
                                        Select Size *
                                    </h4>

                                    <div className="flex flex-wrap gap-2">
                                        {options.sizes.map((size) => (
                                            <button
                                                key={size}
                                                type="button"
                                                onClick={() => setSelectedSize(size)}
                                                disabled={saving}
                                                className={`min-w-14 rounded-xl border-2 px-4 py-2.5 text-sm font-semibold transition ${selectedSize === size
                                                        ? 'border-primary-500 bg-primary-50 text-primary-700'
                                                        : 'border-gray-200 bg-white text-gray-700 hover:border-primary-200'
                                                    }`}
                                            >
                                                {size}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {!hasOptions && (
                                <p className="mb-5 rounded-xl bg-gray-50 p-3 text-sm text-gray-600">
                                    This product has no color or size options.
                                    You can still change its quantity.
                                </p>
                            )}

                            {/* Quantity */}
                            <div className="mb-5">
                                <h4 className="mb-3 text-sm font-bold text-gray-900">
                                    Quantity
                                </h4>

                                <div className="inline-flex items-center overflow-hidden rounded-xl border border-gray-200">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setQuantity((value) => Math.max(1, value - 1))
                                        }
                                        disabled={quantity <= 1 || saving}
                                        className="h-11 w-12 bg-gray-50 text-xl font-bold disabled:opacity-40"
                                    >
                                        −
                                    </button>

                                    <span className="min-w-12 text-center font-bold">
                                        {quantity}
                                    </span>

                                    <button
                                        type="button"
                                        onClick={() =>
                                            setQuantity((value) => value + 1)
                                        }
                                        disabled={saving}
                                        className="h-11 w-12 bg-gray-50 text-xl font-bold disabled:opacity-40"
                                    >
                                        +
                                    </button>
                                </div>
                            </div>

                            {/* Preview Total */}
                            <div className="flex items-center justify-between rounded-xl bg-primary-50 p-4">
                                <span className="text-sm font-semibold text-gray-700">
                                    Updated Item Total
                                </span>

                                <span className="text-xl font-extrabold text-primary-600">
                                    {money(unitPrice * quantity)}
                                </span>
                            </div>

                            <p className="mt-2 text-xs text-gray-500">
                                Final price and stock are verified by the server.
                            </p>
                        </>
                    )}
                </div>

                {/* Footer */}
                <div className="shrink-0 border-t bg-white px-5 py-4">
                    <button
                        type="button"
                        onClick={handleSave}
                        disabled={!canSave}
                        className="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary-500 to-primary-700 px-5 py-3.5 font-extrabold text-white shadow-md transition hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {saving ? (
                            'Saving Changes...'
                        ) : (
                            <>
                                <CheckCircleOutlineIcon fontSize="small" />
                                Save Changes
                            </>
                        )}
                    </button>

                    <div className="mt-3 flex items-center justify-center gap-2 text-xs text-gray-500">
                        <ShoppingCartOutlinedIcon sx={{ fontSize: 16 }} />
                        Your cart totals refresh after saving.
                    </div>
                </div>
            </div>
        </div>,
        document.body
    );
};

export default CartVariantModal;

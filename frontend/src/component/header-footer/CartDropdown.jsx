
import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import toast from 'react-hot-toast';
import swal from 'sweetalert';

import ShoppingCartOutlinedIcon from '@mui/icons-material/ShoppingCartOutlined';
import DeleteOutlineIcon from '@mui/icons-material/DeleteOutline';
import AddIcon from '@mui/icons-material/Add';
import RemoveIcon from '@mui/icons-material/Remove';
import ArrowForwardIcon from '@mui/icons-material/ArrowForward';
import ShoppingBagOutlinedIcon from '@mui/icons-material/ShoppingBagOutlined';
import ErrorOutlineIcon from '@mui/icons-material/ErrorOutline';
import EditOutlinedIcon from '@mui/icons-material/EditOutlined';

import CartVariantModal from '../CartVariantModal';

import {
  useGetCartsProductsQuery,
  useUpdateCartMutation,
  useDeleteCartMutation,
} from '../../redux/features/api';

const formatPrice = (value) =>
  `৳ ${Number(value || 0).toLocaleString('en-BD', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;

const CartDropdown = ({ isOpen, setIsOpen }) => {
  const [updatingId, setUpdatingId] = useState(null);
  const [deletingId, setDeletingId] = useState(null);

  // Selected item for Color / Size popup.
  const [editingItem, setEditingItem] = useState(null);

  const {
    data: cartResponse,
    isLoading,
    isError,
    refetch,
  } = useGetCartsProductsQuery(undefined, {
    skip: !isOpen,
    refetchOnMountOrArgChange: true,
    refetchOnFocus: true,
    refetchOnReconnect: true,
  });

  const [updateCart] = useUpdateCartMutation();
  const [deleteCart] = useDeleteCartMutation();

  const carts = cartResponse?.data?.carts || [];
  const subTotal = Number(
    cartResponse?.data?.subTotal || 0
  );

  const closeDrawer = () => {
    setEditingItem(null);
    setIsOpen(false);
  };

  const updateQuantity = async (item, change) => {
    if (updatingId !== null || deletingId !== null) {
      return;
    }

    const currentQty = Number(item?.qty || 1);
    const nextQty = currentQty + change;

    if (nextQty < 1) return;

    const availableStock = item?.product?.qty;

    if (
      availableStock !== null &&
      availableStock !== undefined &&
      nextQty > Number(availableStock)
    ) {
      toast.error(
        'Requested quantity exceeds available stock.'
      );
      return;
    }

    try {
      setUpdatingId(item.id);

      const response = await updateCart({
        id: item.id,
        qty: nextQty,
      }).unwrap();

      if (!response?.success) {
        throw new Error(
          response?.message || 'Cart update failed.'
        );
      }

      toast.success(
        response?.message || 'Cart updated successfully'
      );
    } catch (error) {
      toast.error(
        error?.data?.message ||
        error?.message ||
        'Unable to update cart quantity.'
      );
    } finally {
      setUpdatingId(null);
    }
  };

  const removeProduct = async (id) => {
    if (updatingId !== null || deletingId !== null) {
      return;
    }

    const confirmed = await swal({
      title: 'Remove product?',
      text: 'Do you want to remove this item from your cart?',
      icon: 'warning',
      buttons: true,
      dangerMode: true,
    });

    if (!confirmed) return;

    try {
      setDeletingId(id);

      const response = await deleteCart(id).unwrap();

      if (!response?.success) {
        throw new Error(
          response?.message || 'Unable to remove product.'
        );
      }

      toast.success(
        response?.message || 'Product removed from cart.'
      );
    } catch (error) {
      toast.error(
        error?.data?.message ||
        error?.message ||
        'Unable to remove this product.'
      );
    } finally {
      setDeletingId(null);
    }
  };

  return (
    <>
      <div className="flex min-h-full flex-col bg-white">
        {/* Loading State */}
        {isLoading && (
          <div className="flex flex-1 flex-col gap-4 py-4">
            {[1, 2, 3].map((item) => (
              <div
                key={item}
                className="flex animate-pulse gap-3 rounded-2xl border border-gray-100 p-3"
              >
                <div className="h-20 w-20 shrink-0 rounded-xl bg-gray-200" />

                <div className="flex flex-1 flex-col gap-3 py-1">
                  <div className="h-4 w-full rounded bg-gray-200" />
                  <div className="h-4 w-2/3 rounded bg-gray-200" />
                  <div className="h-4 w-1/2 rounded bg-gray-200" />
                </div>
              </div>
            ))}
          </div>
        )}

        {/* Error State */}
        {!isLoading && isError && (
          <div className="flex flex-1 flex-col items-center justify-center px-4 py-14 text-center">
            <ErrorOutlineIcon
              sx={{ fontSize: 54 }}
              className="text-red-500"
            />

            <h3 className="mt-4 text-lg font-bold text-gray-900">
              Unable to load your cart
            </h3>

            <p className="mt-2 text-sm text-gray-500">
              Please check your connection and try again.
            </p>

            <button
              type="button"
              onClick={() => refetch()}
              className="mt-5 rounded-xl bg-primary-500 px-6 py-3 text-sm font-bold text-white"
            >
              Try Again
            </button>
          </div>
        )}

        {/* Empty Cart */}
        {!isLoading && !isError && carts.length === 0 && (
          <div className="flex flex-1 flex-col items-center justify-center px-4 py-14 text-center">
            <div className="flex h-24 w-24 items-center justify-center rounded-full bg-primary-50">
              <ShoppingCartOutlinedIcon
                sx={{ fontSize: 48 }}
                className="text-primary-500"
              />
            </div>

            <h3 className="mt-6 text-xl font-extrabold text-secondary-950">
              Your Cart is Empty
            </h3>

            <p className="mt-2 max-w-xs text-sm leading-6 text-secondary-500">
              আপনার পছন্দের পণ্যগুলো Cart-এ যোগ করুন।
              তারপর এখান থেকেই Checkout করতে পারবেন।
            </p>

            <Link
              to="/shop"
              onClick={closeDrawer}
              className="mt-6 flex items-center justify-center gap-2 rounded-xl bg-primary-500 px-7 py-3 text-sm font-bold text-white"
            >
              Explore Products
              <ArrowForwardIcon fontSize="small" />
            </Link>
          </div>
        )}

        {/* Cart Products */}
        {!isLoading && !isError && carts.length > 0 && (
          <>
            <div className="space-y-3 pb-4">
              {carts.map((item) => {
                const quantity = Number(item?.qty || 1);
                const unitPrice = Number(item?.price || 0);
                const lineTotal = unitPrice * quantity;

                const isUpdating = updatingId === item.id;
                const isDeleting = deletingId === item.id;

                return (
                  <div
                    key={item.id}
                    className="relative rounded-2xl border border-gray-100 bg-white p-3 shadow-sm transition hover:border-primary-100 hover:shadow-md"
                  >
                    <div className="flex gap-3">
                      {/* Product Image */}
                      <div className="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-gray-50">
                        {item?.product?.imageUrl ? (
                          <img
                            src={item.product.imageUrl}
                            alt={item?.product?.name || 'Product'}
                            className="h-full w-full object-contain"
                            loading="lazy"
                          />
                        ) : (
                          <div className="flex h-full w-full items-center justify-center text-xs text-gray-400">
                            No Image
                          </div>
                        )}
                      </div>

                      {/* Product Information */}
                      <div className="min-w-0 flex-1 pr-5">
                        <h4 className="line-clamp-2 text-sm font-bold leading-5 text-secondary-950">
                          {item?.product?.name || 'Product'}
                        </h4>

                        <div className="mt-2 flex flex-wrap gap-1">
                          {item.color && (
                            <span className="rounded-md bg-gray-100 px-2 py-1 text-[11px] text-gray-600">
                              Color: {item.color}
                            </span>
                          )}

                          {item.size && (
                            <span className="rounded-md bg-gray-100 px-2 py-1 text-[11px] text-gray-600">
                              Size: {item.size}
                            </span>
                          )}
                        </div>

                        {/* Edit Color / Size */}
                        <button
                          type="button"
                          onClick={() => setEditingItem(item)}
                          disabled={
                            updatingId !== null ||
                            deletingId !== null
                          }
                          className="mt-2 flex items-center gap-1 text-xs font-bold text-primary-600 transition hover:underline disabled:opacity-40"
                        >
                          <EditOutlinedIcon
                            sx={{ fontSize: 15 }}
                          />
                          Change Color / Size
                        </button>

                        <p className="mt-2 text-sm font-extrabold text-primary-600">
                          {formatPrice(unitPrice)}
                        </p>

                        <p className="mt-1 text-xs text-gray-500">
                          Item Total:{' '}
                          <span className="font-bold text-gray-800">
                            {formatPrice(lineTotal)}
                          </span>
                        </p>
                      </div>

                      {/* Remove Product */}
                      <button
                        type="button"
                        onClick={() => removeProduct(item.id)}
                        disabled={
                          isDeleting ||
                          updatingId !== null ||
                          deletingId !== null
                        }
                        className="absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full text-gray-400 transition hover:bg-red-50 hover:text-red-600 disabled:opacity-40"
                        aria-label="Remove product"
                        title="Remove product"
                      >
                        {isDeleting ? (
                          <span className="text-xs">...</span>
                        ) : (
                          <DeleteOutlineIcon fontSize="small" />
                        )}
                      </button>
                    </div>

                    {/* Quantity Controls */}
                    <div className="mt-3 flex items-center justify-between border-t border-gray-100 pt-3">
                      <span className="text-xs font-medium text-gray-500">
                        Quantity
                      </span>

                      <div className="flex items-center overflow-hidden rounded-xl border border-primary-100">
                        <button
                          type="button"
                          onClick={() =>
                            updateQuantity(item, -1)
                          }
                          disabled={
                            quantity <= 1 ||
                            updatingId !== null ||
                            deletingId !== null
                          }
                          className="flex h-9 w-9 items-center justify-center bg-primary-50 text-primary-600 disabled:opacity-40"
                          aria-label="Decrease quantity"
                        >
                          <RemoveIcon fontSize="small" />
                        </button>

                        <span className="min-w-[44px] px-2 text-center text-sm font-extrabold">
                          {isUpdating ? '...' : quantity}
                        </span>

                        <button
                          type="button"
                          onClick={() =>
                            updateQuantity(item, 1)
                          }
                          disabled={
                            updatingId !== null ||
                            deletingId !== null
                          }
                          className="flex h-9 w-9 items-center justify-center bg-primary-50 text-primary-600 disabled:opacity-40"
                          aria-label="Increase quantity"
                        >
                          <AddIcon fontSize="small" />
                        </button>
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>

            {/* Cart Summary */}
            <div className="mt-3 rounded-2xl border border-primary-100 bg-primary-50 p-4">
              <div className="flex items-center justify-between gap-3">
                <span className="text-sm font-semibold text-secondary-700">
                  Subtotal
                </span>

                <span className="text-xl font-extrabold text-primary-600">
                  {formatPrice(subTotal)}
                </span>
              </div>

              <p className="mt-2 text-xs text-secondary-500">
                Delivery charge will be added at checkout.
              </p>
            </div>

            {/* Actions */}
            <div className="mt-4 grid grid-cols-2 gap-3">
              <Link
                to="/cart"
                onClick={closeDrawer}
                className="flex min-h-12 items-center justify-center rounded-xl border-2 border-primary-500 px-2 text-center text-sm font-extrabold text-primary-600"
              >
                View Cart
              </Link>

              <Link
                to="/checkout"
                onClick={closeDrawer}
                className="flex min-h-12 items-center justify-center gap-2 rounded-xl bg-primary-500 px-2 text-center text-sm font-extrabold text-white"
              >
                <ShoppingBagOutlinedIcon
                  sx={{ fontSize: 18 }}
                />
                Checkout
              </Link>
            </div>

            <p className="mt-4 text-center text-xs font-semibold text-gray-500">
              পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন।
            </p>
          </>
        )}
      </div>

      {/* Common Edit Color / Size Popup */}
      <CartVariantModal
        isOpen={Boolean(editingItem)}
        cartItem={editingItem}
        onClose={() => setEditingItem(null)}
      />
    </>
  );
};

export default CartDropdown;

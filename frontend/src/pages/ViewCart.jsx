
import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import DeleteIcon from '@mui/icons-material/Delete';
import AddIcon from '@mui/icons-material/Add';
import RemoveIcon from '@mui/icons-material/Remove';
import ShoppingCartOutlinedIcon from '@mui/icons-material/ShoppingCartOutlined';
import { Button } from '@mui/material';
import swal from 'sweetalert';
import toast from 'react-hot-toast';

import Title from '../component/helmet/Title';
import ViewCartSkeleton from '../component/Skeleton/ViewCartSkeleton';
import YouMayLike from '../component/YouMayLike';

import {
  useDeleteCartMutation,
  useGetCartsProductsQuery,
  useUpdateCartMutation,
} from '../redux/features/api';

const EMPTY_CARTS = [];

const ViewCart = () => {
  const [updatingId, setUpdatingId] = useState(null);
  const [deletingId, setDeletingId] = useState(null);

  const {
    data: cartResponse,
    isLoading,
    isError,
    refetch,
  } = useGetCartsProductsQuery();

  const [deleteCart] = useDeleteCartMutation();
  const [updateCart] = useUpdateCartMutation();

  const carts = cartResponse?.data?.carts || EMPTY_CARTS;
  const subTotal = Number(cartResponse?.data?.subTotal || 0);

  useEffect(() => {
    window.scrollTo(0, 0);
  }, []);

  // Google Tag Manager: View Cart
  useEffect(() => {
    if (!cartResponse?.data || !Array.isArray(carts)) {
      return;
    }

    if (carts.length === 0) {
      return;
    }

    const items = carts.map((item, index) => ({
      item_name: item?.product?.name || '',
      item_id: item?.product?.id,
      price: Number(item?.price || 0),
      item_brand: 'Unknown',
      item_category:
        item?.product?.category?.name || 'Unknown',
      item_variant: [item?.color, item?.size]
        .filter(Boolean)
        .join(' / '),
      item_list_name: '',
      item_list_id: '',
      index,
      quantity: Number(item?.qty || 0),
    }));

    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ ecommerce: null });

    window.dataLayer.push({
      event: 'view_cart',
      ecommerce: {
        currency: 'BDT',
        value: subTotal,
        items,
      },
    });
  }, [cartResponse, carts, subTotal]);

  // Update Cart Quantity
  const handleUpdateQuantity = async (item, change) => {
    const currentQty = Number(item?.qty || 0);
    const newQty = currentQty + change;

    if (newQty < 1) {
      toast.error('Minimum quantity is 1');
      return;
    }

    const stock = Number(item?.product?.qty);

    if (
      item?.product?.qty !== null &&
      item?.product?.qty !== undefined &&
      newQty > stock
    ) {
      toast.error('Requested quantity exceeds available stock');
      return;
    }

    try {
      setUpdatingId(item.id);

      const response = await updateCart({
        id: item.id,
        qty: newQty,
      }).unwrap();

      toast.success(
        response?.message || 'Quantity updated successfully'
      );
    } catch (error) {
      console.error('Cart update failed:', error);

      toast.error(
        error?.data?.message ||
        'Failed to update quantity'
      );
    } finally {
      setUpdatingId(null);
    }
  };

  // Remove Product From Cart
  const deleteHandler = async (id) => {
    const removedItem = carts.find((item) => item.id === id);
    const confirmed = await swal({
      title: 'Remove product?',
      text: 'Are you sure you want to remove this product?',
      icon: 'warning',
      buttons: true,
      dangerMode: true,
    });

    if (!confirmed) {
      return;
    }

    try {
      setDeletingId(id);

      const response = await deleteCart(id).unwrap();

      toast.success(
        response?.message || 'Product removed successfully'
      );

      if (removedItem) {
        const price = Number(removedItem?.price || 0);
        const quantity = Number(removedItem?.qty || 1);
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({
          event: 'remove_from_cart',
          event_id: `remove_from_cart_${Date.now()}_${id}`,
          ecommerce: {
            currency: 'BDT',
            value: price * quantity,
            items: [{
              item_id: removedItem?.product?.id,
              item_name: removedItem?.product?.name || '',
              price,
              quantity,
            }],
          },
        });
      }
    } catch (error) {
      console.error('Cart delete failed:', error);

      toast.error(
        error?.data?.message ||
        'Failed to remove product'
      );
    } finally {
      setDeletingId(null);
    }
  };

  if (isLoading) {
    return <ViewCartSkeleton />;
  }

  return (
    <section className="container mx-auto px-3">
      <Title
        title="View Cart"
        content="View your shopping cart products."
      />

      <div className="my-5 lg:my-10">
        <p className="text-center text-xl font-semibold uppercase lg:text-2xl">
          পণ্যের জন্য এক টাকাও অগ্রিম দিতে হবে না।
        </p>
      </div>

      {isError ? (
        <div className="my-12 rounded-2xl border bg-white p-8 text-center shadow-sm">
          <p className="mb-4 text-red-600">
            Unable to load your cart.
          </p>

          <Button
            variant="contained"
            onClick={refetch}
          >
            Try Again
          </Button>
        </div>
      ) : carts.length === 0 ? (
        <div className="my-12 flex flex-col items-center justify-center rounded-3xl border bg-white px-4 py-14 text-center shadow-md">
          <ShoppingCartOutlinedIcon
            sx={{ fontSize: 72 }}
            className="mb-5 text-primary-500"
          />

          <h2 className="text-2xl font-bold text-secondary-950">
            Your Cart is Empty
          </h2>

          <p className="mt-3 text-secondary-500">
            You haven&apos;t added any products to your cart yet.
          </p>

          <Link
            to="/shop"
            className="mt-6 rounded-xl bg-primary-500 px-8 py-3 font-semibold text-white transition hover:bg-primary-600"
          >
            Continue Shopping
          </Link>
        </div>
      ) : (
        <>
          {/* Cart Table */}
          <div className="relative mt-10 overflow-x-auto border-y">
            <table className="w-full text-left text-sm text-base_500">
              <thead className="bg-base text-base_700 uppercase">
                <tr>
                  <th className="px-4 py-4">
                    Image
                  </th>

                  <th className="py-4">
                    Product Name
                  </th>

                  <th className="p-4">
                    Price
                  </th>

                  <th className="px-4 py-4">
                    Quantity
                  </th>

                  <th className="p-4">
                    Total
                  </th>

                  <th className="p-2">
                    Remove
                  </th>
                </tr>
              </thead>

              <tbody>
                {carts.map((item) => {
                  const quantity = Number(item?.qty || 1);
                  const unitPrice = Number(item?.price || 0);
                  const totalPrice = unitPrice * quantity;

                  const isUpdating = updatingId === item.id;
                  const isDeleting = deletingId === item.id;

                  return (
                    <tr
                      key={item.id}
                      className="border-b bg-base_300 text-black"
                    >
                      {/* Image */}
                      <td className="px-4 py-3">
                        <img
                          src={item?.product?.imageUrl}
                          alt={item?.product?.name || 'Product'}
                          className="h-20 w-20 rounded-lg object-contain"
                        />
                      </td>

                      {/* Product Information */}
                      <td className="p-2 font-medium">
                        <h2 className="w-44 text-base lg:w-96">
                          {item?.product?.name}
                        </h2>

                        {(item?.color || item?.size) && (
                          <div className="mt-2 space-y-1 text-xs text-secondary-500">
                            {item?.color && (
                              <p>Color: {item.color}</p>
                            )}

                            {item?.size && (
                              <p>Size: {item.size}</p>
                            )}
                          </div>
                        )}
                      </td>

                      {/* Unit Price */}
                      <td className="whitespace-nowrap px-4 py-3 font-medium">
                        {unitPrice.toFixed(2)} TK.
                      </td>

                      {/* Quantity Controls */}
                      <td className="px-4 py-3">
                        <div className="flex w-fit items-center overflow-hidden rounded-xl border border-primary-200">
                          <button
                            type="button"
                            disabled={
                              isUpdating ||
                              isDeleting ||
                              quantity <= 1
                            }
                            onClick={() =>
                              handleUpdateQuantity(item, -1)
                            }
                            className="flex h-10 w-9 items-center justify-center bg-primary-50 text-primary-600 transition hover:bg-primary-100 disabled:opacity-40"
                          >
                            <RemoveIcon fontSize="small" />
                          </button>

                          <span className="min-w-[42px] px-2 text-center font-bold">
                            {isUpdating ? '...' : quantity}
                          </span>

                          <button
                            type="button"
                            disabled={isUpdating || isDeleting}
                            onClick={() =>
                              handleUpdateQuantity(item, 1)
                            }
                            className="flex h-10 w-9 items-center justify-center bg-primary-50 text-primary-600 transition hover:bg-primary-100 disabled:opacity-40"
                          >
                            <AddIcon fontSize="small" />
                          </button>
                        </div>
                      </td>

                      {/* Line Total */}
                      <td className="whitespace-nowrap px-4 py-3 font-semibold">
                        {totalPrice.toFixed(2)} TK.
                      </td>

                      {/* Delete */}
                      <td className="px-4 py-3 text-center">
                        <button
                          type="button"
                          disabled={isDeleting || isUpdating}
                          onClick={() => deleteHandler(item.id)}
                          className="text-primary-500 transition hover:text-red-600 disabled:opacity-40"
                          aria-label="Remove product"
                        >
                          <DeleteIcon />
                        </button>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>

          {/* Cart Summary */}
          <div className="my-8 flex flex-col items-end gap-4">
            <div className="w-full rounded-2xl border bg-white p-5 shadow-md md:w-96">
              <div className="flex items-center justify-between">
                <p className="font-semibold text-secondary-600">
                  Subtotal
                </p>

                <p className="text-xl font-extrabold text-primary-600">
                  {subTotal.toFixed(2)} TK.
                </p>
              </div>

              <p className="mt-2 text-xs text-secondary-500">
                Delivery charge will be calculated at checkout.
              </p>

              <Link
                to="/checkout"
                className="mt-5 block rounded-xl bg-primary-500 px-5 py-3 text-center font-bold text-white transition hover:bg-primary-600"
              >
                Proceed to Checkout
              </Link>
            </div>
          </div>
        </>
      )}

      {/* Recommended Products */}
      <div className="my-10">
        <YouMayLike />
      </div>
    </section>
  );
};

export default ViewCart;

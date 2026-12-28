
import { useEffect, useMemo, useRef, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import toast from 'react-hot-toast';

import ShoppingBagOutlinedIcon from '@mui/icons-material/ShoppingBagOutlined';
import LocalShippingOutlinedIcon from '@mui/icons-material/LocalShippingOutlined';
import VerifiedUserOutlinedIcon from '@mui/icons-material/VerifiedUserOutlined';
import CheckCircleOutlineIcon from '@mui/icons-material/CheckCircleOutline';
import PersonOutlineIcon from '@mui/icons-material/PersonOutline';
import PhoneOutlinedIcon from '@mui/icons-material/PhoneOutlined';
import LocationOnOutlinedIcon from '@mui/icons-material/LocationOnOutlined';
import DeleteOutlineIcon from '@mui/icons-material/DeleteOutline';

import Title from '../component/helmet/Title';
import QuantityStepper from '../component/ui/QuantityStepper';
import { getApiErrorMessage } from '../utils/apiError';

import {
  useDeleteCartMutation,
  useGetCartsProductsQuery,
  useGetCheckoutOtpConfigQuery,
  useCaptureIncompleteOrderMutation,
  useGeneralDataQuery,
  usePlaceOrderMutation,
  useSendCheckoutOtpMutation,
  useVerifyCheckoutOtpMutation,
  useUpdateCartMutation,
} from '../redux/features/api';

const DELIVERY_CHARGES = {
  inside: 60,
  outside: 120,
};

const SUCCESS_STORAGE_KEY = 'masemart_last_guest_order';
const ADDRESS_HINT = 'আপনার সঠিক ঠিকানা লিখুন।';
const checkoutGuardUrl = '/js/checkout-guard.js?v=1';
const loadCheckoutGuard = () => import(/* @vite-ignore */ checkoutGuardUrl);

const hasEnoughAddressParts = (value) => {
  const parts = value.toLowerCase().split(/[\s\p{Z},;،，।]+/u)
    .map((part) => part.replace(/[^\p{L}\p{M}\p{N}]/gu, ''))
    .filter((part) => /[\p{L}\p{N}]/u.test(part));

  return /\p{L}/u.test(value) && new Set(parts).size >= 3;
};

const money = (amount) =>
  `৳${Number(amount || 0).toLocaleString('en-BD', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;

const normalizeBdPhone = (value) => {
  const phone = String(value || '')
    .trim()
    .replace(/[\s()-]/g, '');

  if (/^01[3-9][0-9]{8}$/.test(phone)) return phone;

  if (/^\+8801[3-9][0-9]{8}$/.test(phone)) {
    return `0${phone.slice(4)}`;
  }

  if (/^8801[3-9][0-9]{8}$/.test(phone)) {
    return `0${phone.slice(3)}`;
  }

  return null;
};

const newCaptureAttempt = () =>
  window.crypto?.randomUUID?.() ||
  Date.now() + '-' + Math.random().toString(36).slice(2);

const getSavedOrder = (orderNumber) => {
  if (!orderNumber) return null;

  try {
    const saved = sessionStorage.getItem(SUCCESS_STORAGE_KEY);
    if (!saved) return null;

    const order = JSON.parse(saved);

    return String(order?.orderId) === String(orderNumber)
      ? order
      : null;
  } catch {
    return null;
  }
};

const Checkout = () => {
  const { data: generalData } = useGeneralDataQuery();
  const siteName = generalData?.generalData?.site_name || 'Masemart';
  const [searchParams, setSearchParams] = useSearchParams();
  const thankYouOrderId = searchParams.get('thank-you');

  const [deliveryArea, setDeliveryArea] = useState('inside');
  const [deletingId, setDeletingId] = useState(null);
  const [updatingQuantity, setUpdatingQuantity] = useState(false);
  const [otpOpen, setOtpOpen] = useState(false);
  const [otpCode, setOtpCode] = useState('');
  const [otpCountdown, setOtpCountdown] = useState(0);
  const [pendingOrderPayload, setPendingOrderPayload] = useState(null);
  const [checkoutBusy, setCheckoutBusy] = useState(false);
  const [metaAdsConsent, setMetaAdsConsent] = useState(false);
  const metaAdVisit = window.masemartMetaAdVisit?.();
  const checkoutInFlight = useRef(false);
  const checkoutWidget = useRef(null);
  const otpWidget = useRef(null);
  const checkoutHoneypot = useRef(null);
  const orderCompleted = useRef(false);
  const incompleteOrderToken = useRef(null);
  const incompleteAttempt = useRef(null);
  const incompletePhone = useRef(null);

  const [confirmedOrder, setConfirmedOrder] = useState(
    () => getSavedOrder(thankYouOrderId)
  );

  const {
    register,
    handleSubmit,
    formState: { errors },
    reset,
    watch,
  } = useForm({
    defaultValues: {
      customer_name: '',
      customer_phone: '',
      customer_address: '',
    },
  });

  const {
    data: cartResponse,
    isLoading: cartLoading,
    isFetching: cartFetching,
    isError: cartError,
    refetch,
  } = useGetCartsProductsQuery(undefined, {
    skip: Boolean(thankYouOrderId && confirmedOrder),
  });

  const [placeOrder, { isLoading: orderLoading }] =
    usePlaceOrderMutation();
  const [captureIncompleteOrder] = useCaptureIncompleteOrderMutation();
  const watchedName = watch('customer_name');
  const watchedPhone = watch('customer_phone');
  const watchedAddress = watch('customer_address');

  const { data: otpConfig, isLoading: otpConfigLoading } =
    useGetCheckoutOtpConfigQuery();
  const [sendCheckoutOtp, { isLoading: otpSending }] =
    useSendCheckoutOtpMutation();
  const [verifyCheckoutOtp, { isLoading: otpVerifying }] =
    useVerifyCheckoutOtpMutation();

  const [deleteCart] = useDeleteCartMutation();
  const [updateCart] = useUpdateCartMutation();
  const cartControlsDisabled = checkoutBusy || orderLoading || cartFetching || otpSending || otpOpen ||
    deletingId !== null || updatingQuantity;

  const carts = useMemo(
    () => cartResponse?.data?.carts || [],
    [cartResponse?.data?.carts]
  );
  const subTotal = Number(cartResponse?.data?.subTotal || 0);
  const deliveryCharge = DELIVERY_CHARGES[deliveryArea];
  const grandTotal = subTotal + deliveryCharge;

  const totalQuantity = useMemo(
    () =>
      carts.reduce(
        (total, item) => total + Number(item?.qty || 0),
        0
      ),
    [carts]
  );

  const successOrder = thankYouOrderId
    ? confirmedOrder?.orderId === thankYouOrderId
      ? confirmedOrder
      : getSavedOrder(thankYouOrderId)
    : null;

  useEffect(() => {
    if (orderCompleted.current || thankYouOrderId || !carts.length) return undefined;

    const name = String(watchedName || '').trim();
    const phone = normalizeBdPhone(watchedPhone);

    if (!phone) {
      incompletePhone.current = null;
      return undefined;
    }

    if (incompletePhone.current !== phone) {
      incompletePhone.current = phone;
      incompleteAttempt.current = newCaptureAttempt();
      incompleteOrderToken.current = null;
    }

    if (name.length < 2) return undefined;

    const timer = window.setTimeout(() => {
      captureIncompleteOrder({
        customer_name: name,
        customer_phone: phone,
        customer_address: String(watchedAddress || '').trim() || null,
        delivery_area: String(deliveryCharge),
        capture_attempt: incompleteAttempt.current,
        source_path: `${window.location.pathname}${window.location.search}`,
      }).unwrap().then((response) => {
        if (response?.data?.token) incompleteOrderToken.current = response.data.token;
      }).catch(() => {
        // Draft capture must never interrupt the customer's checkout.
      });
    }, 900);

    return () => window.clearTimeout(timer);
  }, [
    watchedName,
    watchedPhone,
    watchedAddress,
    deliveryCharge,
    carts,
    thankYouOrderId,
    captureIncompleteOrder,
  ]);

  useEffect(() => {
    if (!thankYouOrderId) orderCompleted.current = false;
    window.scrollTo(0, 0);
  }, [thankYouOrderId]);

  useEffect(() => {
    if (!otpCountdown) return undefined;

    const timer = window.setInterval(() => {
      setOtpCountdown((seconds) => Math.max(0, seconds - 1));
    }, 1000);

    return () => window.clearInterval(timer);
  }, [otpCountdown]);

  useEffect(() => {
    if (
      thankYouOrderId ||
      !carts.length
    ) {
      return;
    }

    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ ecommerce: null });

    window.dataLayer.push({
      event: 'begin_checkout',
      ecommerce: {
        currency: 'BDT',
        value: subTotal,
        items: carts.map((item, index) => ({
          item_id: item?.product_id,
          item_name: item?.product?.name || '',
          item_category:
            item?.product?.category?.name || 'Unknown',
          price: Number(item?.price || 0),
          quantity: Number(item?.qty || 0),
          item_variant: [
            item?.color,
            item?.size,
          ].filter(Boolean).join(' / '),
          index,
        })),
      },
    });
  }, [carts, subTotal, thankYouOrderId]);

  const handleQuantityChange = async (item, qty) => {
    if (cartControlsDisabled) return;

    setUpdatingQuantity(true);
    try {
      await updateCart({ id: item.id, qty }).unwrap();
      await refetch();
    } catch (error) {
      toast.error(getApiErrorMessage(error, 'Could not update quantity. Please try again.'));
    } finally {
      setUpdatingQuantity(false);
    }
  };

  const handleDeleteProduct = async (item) => {
    if (cartControlsDisabled) return;

    const confirmed = window.confirm(
      `Remove "${item?.product?.name || 'this product'}" from your order?`
    );

    if (!confirmed) return;

    try {
      setDeletingId(item.id);

      const response = await deleteCart(item.id).unwrap();

      if (!response?.success) {
        throw new Error(
          response?.message || 'Failed to remove product.'
        );
      }

      toast.success('Product removed successfully.');
    } catch (error) {
      toast.error(
        error?.data?.message ||
        error?.message ||
        'Failed to remove product.'
      );
    } finally {
      setDeletingId(null);
    }
  };

  const runCheckoutAction = async (action) => {
    // Event handlers can run again before React renders disabled controls.
    if (checkoutInFlight.current || orderCompleted.current) return;

    checkoutInFlight.current = true;
    setCheckoutBusy(true);
    try {
      await action();
    } finally {
      checkoutInFlight.current = false;
      setCheckoutBusy(false);
    }
  };

  const completeOrder = async (payload, canRequestOtp = true) => {
    try {
      const { prepareCheckout } = await loadCheckoutGuard();
      const proof = await prepareCheckout('storefront_order', otpOpen ? otpWidget.current : checkoutWidget.current, checkoutHoneypot.current);
      const response = await placeOrder({ ...payload, ...proof }).unwrap();

      if (!response?.success || !response?.data) {
        throw new Error(
          response?.message || 'Order could not be confirmed.'
        );
      }

      orderCompleted.current = true;
      const order = response.data;
      const orderNumber = String(
        order?.orderId || order?.id || ''
      );

      const savedOrder = {
        ...order,
        orderId: orderNumber,
        price: Number(order?.price ?? grandTotal),
      };

      try {
        sessionStorage.setItem(
          SUCCESS_STORAGE_KEY,
          JSON.stringify({
            orderId: orderNumber,
            price: savedOrder.price,
          })
        );
      } catch {
        // Current page confirmation still works.
      }

      setConfirmedOrder(savedOrder);
      setOtpOpen(false);
      setOtpCode('');
      setPendingOrderPayload(null);

      toast.success(
        'Your order has been placed successfully!'
      );

      reset();

      setSearchParams(
        { 'thank-you': orderNumber },
        { replace: true }
      );

      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (error) {
      const validationErrors = error?.data?.errors;
      const serverMessage = error?.data?.message || '';

      if (canRequestOtp && serverMessage === 'OTP verification is required for this phone number.') {
        await requestOtp(payload);
        return;
      }

      const firstValidationError = validationErrors
        ? Object.values(validationErrors).flat()[0]
        : null;

      toast.error(
        firstValidationError ||
        error?.data?.message ||
        error?.message ||
        'Unable to place the order. Please try again.'
      );
    }
  };

  const requestOtp = async (payload) => {
    try {
      const { prepareCheckout } = await loadCheckoutGuard();
      const proof = await prepareCheckout('send_otp', otpOpen ? otpWidget.current : checkoutWidget.current, checkoutHoneypot.current);
      const response = await sendCheckoutOtp({
        phone: payload.customer_phone,
        ...proof,
      }).unwrap();

      if (response?.data?.otp_required === false) {
        await completeOrder(payload, false);
        return;
      }

      if (!response?.success) {
        throw new Error(response?.message || 'OTP পাঠানো যায়নি।');
      }

      setPendingOrderPayload(payload);
      setOtpCode('');
      setOtpCountdown(Number(response?.data?.resend_after || 60));
      setOtpOpen(true);
      toast.success(response?.message || 'OTP পাঠানো হয়েছে।');
    } catch (error) {
      toast.error(
        error?.data?.message ||
        error?.message ||
        'OTP পাঠানো যায়নি। আবার চেষ্টা করুন।'
      );
    }
  };

  const handleVerifyOtp = () => runCheckoutAction(async () => {
    if (!pendingOrderPayload || otpCode.length !== 6) {
      toast.error('৬ সংখ্যার OTP লিখুন।');
      return;
    }

    try {
      const { checkoutDevice } = await loadCheckoutGuard();
      const response = await verifyCheckoutOtp({
        phone: pendingOrderPayload.customer_phone,
        otp: otpCode,
        checkout_device: checkoutDevice(),
      }).unwrap();

      if (!response?.success || !response?.data?.verified) {
        throw new Error(response?.message || 'OTP verification failed.');
      }

      toast.success(response?.message || 'মোবাইল নাম্বার যাচাই হয়েছে।');
      await completeOrder(pendingOrderPayload);
    } catch (error) {
      toast.error(
        error?.data?.message ||
        error?.message ||
        'OTP সঠিক নয়। আবার চেষ্টা করুন।'
      );
    }
  });

  const onSubmit = async (formData) => {
    if (
      orderLoading ||
      otpOpen ||
      otpConfigLoading ||
      updatingQuantity ||
      deletingId !== null ||
      successOrder
    ) {
      return;
    }

    if (cartLoading || cartFetching || cartError) {
      toast.error('Cart is not ready. Please try again.');
      return;
    }

    if (!carts.length) {
      toast.error('Your cart is empty.');
      return;
    }

    const phone = normalizeBdPhone(formData.customer_phone);

    if (!phone) {
      toast.error('Please enter a valid Bangladesh phone number.');
      return;
    }

    const payload = {
      customer_name: formData.customer_name.trim(),
      customer_phone: phone,
      customer_address: formData.customer_address.trim(),
      delivery_area: String(deliveryCharge),
      payment_type: 'cod',
      order_type: 'Website',
      ...(incompleteAttempt.current ? { capture_attempt: incompleteAttempt.current } : {}),
      ...(incompleteOrderToken.current ? { incomplete_order_token: incompleteOrderToken.current } : {}),
      ...(metaAdsConsent && metaAdVisit ? {meta_ads_consent: true, meta_ad_visit: metaAdVisit} : {}),
      ...(window.masemartGa4Context?.() || {}),
    };

    await runCheckoutAction(() => otpConfig?.data?.enabled
      ? requestOtp(payload)
      : completeOrder(payload));
  };

  // =====================================
  // ORDER SUCCESS PAGE
  // =====================================

  if (successOrder) {
    return (
      <section className="container mx-auto min-h-[65vh] px-4 py-12">
        <Title
          title="Thank You - Order Confirmed"
          content={`Your ${siteName} order was placed successfully.`}
        />

        <div className="mx-auto max-w-2xl rounded-3xl border bg-white px-6 py-12 text-center shadow-lg">
          <CheckCircleOutlineIcon
            sx={{ fontSize: 85 }}
            className="text-green-600"
          />

          <h1 className="mt-5 text-2xl font-extrabold text-secondary-950 md:text-3xl">
            Thank You for Your Order!
          </h1>

          <p className="mt-3 text-lg font-semibold text-green-600">
            আপনার অর্ডার সফলভাবে সম্পন্ন হয়েছে!
          </p>

          <p className="mt-4 text-secondary-600">
            {siteName}-এ অর্ডার করার জন্য ধন্যবাদ।
            প্রয়োজনে আমাদের টিম আপনার সঙ্গে যোগাযোগ করবে।
          </p>

          <div className="mx-auto mt-7 max-w-sm rounded-2xl bg-orange-50 p-5">
            <p className="text-sm text-gray-600">
              Order Number
            </p>

            <p className="mt-1 break-all text-xl font-extrabold text-primary-600">
              {successOrder.orderId}
            </p>

            <p className="mt-4 text-sm text-gray-600">
              Order Total
            </p>

            <p className="text-2xl font-extrabold text-primary-600">
              {money(successOrder.price)}
            </p>
          </div>

          <div className="mt-8 flex flex-wrap justify-center gap-3">
            <a
              href={`/order/track?order=${encodeURIComponent(successOrder.orderId)}`}
              className="inline-flex rounded-xl bg-primary-500 px-6 py-3 font-bold text-white"
            >
              Track Order
            </a>
            <Link
              to="/"
              className="inline-flex rounded-xl border border-primary-500 px-6 py-3 font-bold text-primary-600"
            >
              Continue Shopping
            </Link>
          </div>
        </div>
      </section>
    );
  }

  if (cartLoading) {
    return (
      <div className="container mx-auto min-h-[65vh] px-4 py-16 text-center">
        Loading your checkout...
      </div>
    );
  }

  if (cartError) {
    return (
      <div className="container mx-auto min-h-[65vh] px-4 py-16 text-center">
        <p className="mb-5 font-semibold text-red-600">
          Unable to load your cart.
        </p>

        <button
          type="button"
          onClick={() => refetch()}
          className="rounded-xl bg-primary-500 px-6 py-3 font-bold text-white"
        >
          Try Again
        </button>
      </div>
    );
  }

  if (carts.length === 0) {
    return (
      <div className="container mx-auto min-h-[65vh] px-4 py-16 text-center">
        <ShoppingBagOutlinedIcon
          sx={{ fontSize: 75 }}
          className="text-primary-500"
        />

        <h1 className="mt-4 text-2xl font-bold">
          Your Cart is Empty
        </h1>

        <Link
          to="/shop"
          className="mt-6 inline-block rounded-xl bg-primary-500 px-8 py-3 font-bold text-white"
        >
          Continue Shopping
        </Link>
      </div>
    );
  }

  return (
    <>
      <section className="container mx-auto px-3 py-8 lg:py-12">
        <Title
          title="Checkout"
          content={`Complete your ${siteName} order.`}
        />

        <div className="mb-9 text-center">
          <h1 className="text-2xl font-extrabold text-secondary-950 lg:text-3xl">
            Checkout
          </h1>

          <p className="mt-2 font-semibold text-primary-600">
            পণ্যের জন্য এক টাকাও অগ্রিম দিতে হবে না।
          </p>
        </div>

        <form onSubmit={handleSubmit(onSubmit)}>
          <div className="sr-only" aria-hidden="true" inert="">
            <label>Leave this field empty <input name="checkout_website" ref={checkoutHoneypot} tabIndex={-1} autoComplete="off" /></label>
          </div>
          <div className="grid grid-cols-1 items-start gap-7 lg:grid-cols-12">
            {/* BILLING DETAILS */}
            <div className="rounded-3xl border bg-white p-5 shadow-md md:p-7 lg:col-span-7">
              <h2 className="mb-6 text-xl font-bold text-secondary-950">
                Billing & Delivery Information
              </h2>

              <div className="space-y-6">
                <div>
                  <label
                    htmlFor="customer_name"
                    className="mb-2 block text-sm font-semibold"
                  >
                    আপনার নাম *
                  </label>

                  <div className="relative">
                    <PersonOutlineIcon
                      className="absolute left-3 top-1/2 -translate-y-1/2 text-secondary-400"
                    />

                    <input
                      id="customer_name"
                      type="text"
                      autoComplete="name"
                      placeholder="আপনার সম্পূর্ণ নাম লিখুন"
                      {...register('customer_name', {
                        required: 'আপনার নাম লিখুন',
                      })}
                      className="w-full rounded-xl border px-11 py-3 outline-none focus:border-primary-500"
                    />
                  </div>

                  {errors.customer_name && (
                    <p className="mt-1 text-xs text-red-600">
                      {errors.customer_name.message}
                    </p>
                  )}
                </div>

                <div>
                  <label
                    htmlFor="customer_phone"
                    className="mb-2 block text-sm font-semibold"
                  >
                    মোবাইল নাম্বার *
                  </label>

                  <div className="relative">
                    <PhoneOutlinedIcon
                      className="absolute left-3 top-1/2 -translate-y-1/2 text-secondary-400"
                    />

                    <input
                      id="customer_phone"
                      type="tel"
                      autoComplete="tel"
                      placeholder="01XXXXXXXXX / +8801XXXXXXXXX"
                      {...register('customer_phone', {
                        required: 'মোবাইল নাম্বার লিখুন',
                        validate: (value) =>
                          Boolean(normalizeBdPhone(value)) ||
                          'সঠিক বাংলাদেশি মোবাইল নাম্বার লিখুন',
                      })}
                      className="w-full rounded-xl border px-11 py-3 outline-none focus:border-primary-500"
                    />
                  </div>

                  {errors.customer_phone && (
                    <p className="mt-1 text-xs text-red-600">
                      {errors.customer_phone.message}
                    </p>
                  )}
                </div>

                <div>
                  <label
                    htmlFor="customer_address"
                    className="mb-2 block text-sm font-semibold"
                  >
                    সম্পূর্ণ ঠিকানা *
                  </label>

                  <div className="relative">
                    <LocationOnOutlinedIcon
                      className="absolute left-3 top-3 text-secondary-400"
                    />

                    <textarea
                      id="customer_address"
                      rows={4}
                      autoComplete="street-address"
                      placeholder="বাড়ি, রোড, এলাকা, থানা, জেলা লিখুন"
                      maxLength={2000}
                      aria-invalid={Boolean(errors.customer_address)}
                      aria-describedby="customer-address-hint"
                      {...register('customer_address', {
                        required: 'ডেলিভারি ঠিকানা লিখুন',
                        validate: (value) => hasEnoughAddressParts(value) || ADDRESS_HINT,
                      })}
                      className="w-full resize-none rounded-xl border py-3 pl-11 pr-4 outline-none focus:border-primary-500"
                    />
                  </div>

                  <p id="customer-address-hint" className={`mt-1 text-xs ${errors.customer_address ? 'text-red-600' : 'text-secondary-600'}`}>
                    {errors.customer_address?.message || ADDRESS_HINT}
                  </p>
                </div>

                <div>
                  <h3 className="mb-3 font-bold">
                    ডেলিভারি এরিয়া নির্বাচন করুন *
                  </h3>

                  <div className="grid gap-3 sm:grid-cols-2">
                    {[
                      { value: 'inside', title: 'ঢাকার ভিতরে', charge: 60 },
                      { value: 'outside', title: 'ঢাকার বাইরে', charge: 120 },
                    ].map((area) => (
                      <label
                        key={area.value}
                        className={`flex cursor-pointer items-center justify-between rounded-xl border-2 p-4 ${deliveryArea === area.value
                            ? 'border-primary-500 bg-primary-50'
                            : 'border-gray-200'
                          }`}
                      >
                        <span className="flex items-center gap-3">
                          <input
                            type="radio"
                            name="delivery_area_selection"
                            value={area.value}
                            checked={deliveryArea === area.value}
                            onChange={() => setDeliveryArea(area.value)}
                            className="accent-primary-500"
                          />

                          <span>
                            <span className="block font-semibold">
                              {area.title}
                            </span>
                            <span className="text-sm text-secondary-500">
                              Delivery Charge
                            </span>
                          </span>
                        </span>

                        <span className="font-extrabold text-primary-600">
                          ৳{area.charge}
                        </span>
                      </label>
                    ))}
                  </div>
                </div>

                <div>
                  <h3 className="mb-3 font-bold">
                    Payment Method
                  </h3>

                  <div className="flex items-center gap-3 rounded-xl border-2 border-primary-500 bg-primary-50 p-4">
                    <input
                      type="radio"
                      checked
                      readOnly
                      className="accent-primary-500"
                    />
                    <span className="font-semibold">
                      Cash on Delivery
                    </span>
                  </div>

                  <p className="mt-2 text-sm text-secondary-500">
                    পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন।
                  </p>
                </div>
              </div>
            </div>

            {/* ORDER SUMMARY */}
            <aside className="rounded-3xl border bg-white p-5 shadow-md md:p-7 lg:sticky lg:top-24 lg:col-span-5">
              <h2 className="mb-6 text-xl font-bold text-secondary-950">
                Your Order Summary
              </h2>

              <div className="max-h-[370px] space-y-4 overflow-y-auto pr-1">
                {carts.map((item) => {
                  const quantity = Number(item.qty || 0);
                  const unitPrice = Number(item.price || 0);
                  const busy = deletingId === item.id;

                  return (
                    <div
                      key={item.id}
                      className="grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-3 border-b pb-5"
                    >
                      <div className="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-gray-50">
                        {item.product?.imageUrl && (
                          <img
                            src={item.product.imageUrl}
                            alt={item.product?.name || 'Product'}
                            className="h-full w-full object-contain"
                          />
                        )}
                      </div>

                      <div className="min-w-0">
                        <h3 className="line-clamp-2 text-sm font-semibold">
                          {item.product?.name || 'Product'}
                        </h3>

                        {(item.color || item.size) && (
                          <div className="mt-2 flex flex-wrap gap-1.5 text-xs">
                            {item.color && (
                              <span className="max-w-full break-words rounded-lg bg-primary-50 px-2 py-1 font-semibold text-primary-700">
                                Color: {item.color}
                              </span>
                            )}
                            {item.size && (
                              <span className="max-w-full break-words rounded-lg bg-gray-100 px-2 py-1 font-semibold text-gray-700">
                                Size: {item.size}
                              </span>
                            )}
                          </div>
                        )}
                      </div>

                      <button
                        type="button"
                        onClick={() => handleDeleteProduct(item)}
                        disabled={cartControlsDisabled}
                        title="Remove this product"
                        aria-label={`Remove ${item.product?.name || 'product'}`}
                        className="flex h-12 w-12 items-center justify-center rounded-full border border-red-100 bg-red-50 text-red-600 shadow-sm transition duration-200 hover:border-red-200 hover:bg-red-600 hover:text-white hover:shadow-md active:scale-95 disabled:cursor-not-allowed disabled:opacity-40"
                      >
                        {busy ? (
                          <span className="text-xs font-bold">...</span>
                        ) : (
                          <DeleteOutlineIcon sx={{ fontSize: 25 }} />
                        )}
                      </button>

                      <div className="col-span-full flex flex-wrap items-center justify-between gap-2">
                        <div>
                          <span className="mb-1 block text-xs font-semibold text-secondary-600">Quantity</span>
                          <QuantityStepper
                            quantity={quantity}
                            max={item.product?.qty == null ? undefined : Number(item.product.qty)}
                            disabled={cartControlsDisabled}
                            onChange={(nextQuantity) => handleQuantityChange(item, nextQuantity)}
                            label={`Quantity for ${item.product?.name || 'product'}`}
                          />
                        </div>
                        <p className="self-end pb-2 font-bold text-primary-600">
                          {money(unitPrice * quantity)}
                        </p>
                      </div>
                    </div>
                  );
                })}
              </div>

              <div className="mt-6 space-y-4">
                <div className="flex justify-between text-sm">
                  <span className="text-secondary-600">
                    Products ({totalQuantity})
                  </span>

                  <span className="font-semibold">
                    {money(subTotal)}
                  </span>
                </div>

                <div className="flex justify-between text-sm">
                  <span className="text-secondary-600">
                    Delivery Charge
                  </span>

                  <span className="font-semibold">
                    {money(deliveryCharge)}
                  </span>
                </div>

                <div className="border-t pt-4">
                  <div className="flex items-center justify-between">
                    <span className="text-lg font-bold">
                      Total
                    </span>

                    <span className="text-2xl font-extrabold text-primary-600">
                      {money(grandTotal)}
                    </span>
                  </div>
                </div>

                <div ref={checkoutWidget} />
                {metaAdVisit && (
                  <div lang="bn" className="space-y-1 text-center text-xs text-secondary-700">
                    <button type="button" role="switch" aria-checked={metaAdsConsent}
                      aria-describedby="checkout-meta-consent-note" aria-label="Meta বিজ্ঞাপন পরিমাপের অনুমতি"
                      onClick={() => setMetaAdsConsent(value => !value)} disabled={cartControlsDisabled}
                      className="min-h-11 rounded-lg border px-3 font-semibold aria-checked:border-primary-500 aria-checked:bg-primary-50">
                      বিজ্ঞাপন পরিমাপ: {metaAdsConsent ? 'চালু' : 'বন্ধ'}
                    </button>
                    <p id="checkout-meta-consent-note">
                      ঐচ্ছিক: চালু করলে বিজ্ঞাপন পরিমাপের জন্য হ্যাশ করা ফোন নম্বর, ব্রাউজার তথ্য ও উপলভ্য Meta কুকি আইডি Meta-তে পাঠানোর অনুমতি দেবেন।
                    </p>
                  </div>
                )}
                <button
                  type="submit"
                  disabled={cartControlsDisabled || otpConfigLoading}
                  className="flex w-full items-center justify-center gap-2 rounded-xl bg-primary-500 px-5 py-4 font-extrabold text-white shadow-md disabled:opacity-60"
                >
                  {orderLoading ? (
                    'Processing Your Order...'
                  ) : otpSending ? (
                    'Sending OTP...'
                  ) : checkoutBusy ? 'Verifying checkout...' : (
                    <>
                      <ShoppingBagOutlinedIcon />
                      Confirm Order | {money(grandTotal)}
                    </>
                  )}
                </button>

                <p lang="bn" className="text-center text-xs text-secondary-700">
                  আমি আমার সম্পূর্ণ সম্মতিতে অর্ডারটি করছি এবং আমি অর্ডারটি সুন্দরভাবে রিসিভ করবো।
                </p>
                <div className="flex items-center justify-center gap-2 text-xs text-secondary-500">
                  <VerifiedUserOutlinedIcon sx={{ fontSize: 17 }} />
                  Secure Order Processing
                </div>

                <div className="flex items-center justify-center gap-2 text-xs text-secondary-500">
                  <LocalShippingOutlinedIcon sx={{ fontSize: 17 }} />
                  Cash on Delivery Available
                </div>

                <Link
                  to="/cart"
                  className="block text-center text-sm font-semibold text-primary-600 hover:underline"
                >
                  Back to Cart
                </Link>
              </div>
            </aside>
          </div>
        </form>
      </section>

      {otpOpen && (
        <div className="fixed inset-0 z-[10000] flex items-center justify-center bg-slate-950/60 px-4 backdrop-blur-sm">
          <div className="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl md:p-8">
            <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-50 text-primary-600">
              <VerifiedUserOutlinedIcon sx={{ fontSize: 38 }} />
            </div>

            <h2 className="mt-5 text-center text-2xl font-extrabold text-secondary-950">
              মোবাইল নাম্বার যাচাই করুন
            </h2>
            <p className="mt-2 text-center text-sm text-secondary-600">
              <strong>{pendingOrderPayload?.customer_phone}</strong> নাম্বারে পাঠানো ৬ সংখ্যার OTP লিখুন।
            </p>
            <div ref={otpWidget} />

            <input
              type="text"
              inputMode="numeric"
              autoComplete="one-time-code"
              maxLength={6}
              value={otpCode}
              onChange={(event) => setOtpCode(event.target.value.replace(/\D/g, '').slice(0, 6))}
              onKeyDown={(event) => {
                if (event.key === 'Enter') {
                  event.preventDefault();
                  handleVerifyOtp();
                }
              }}
              className="mt-6 w-full rounded-2xl border-2 px-4 py-4 text-center text-3xl font-extrabold tracking-[0.45em] outline-none focus:border-primary-500"
              placeholder="000000"
              autoFocus
            />

            <button
              type="button"
              onClick={handleVerifyOtp}
              disabled={checkoutBusy || otpCode.length !== 6}
              className="mt-5 w-full rounded-xl bg-primary-500 px-5 py-4 font-extrabold text-white disabled:opacity-50"
            >
              {otpVerifying || orderLoading ? 'Verifying...' : 'Verify OTP & Confirm Order'}
            </button>

            <div className="mt-4 flex items-center justify-between gap-3 text-sm">
              <button
                type="button"
                onClick={() => runCheckoutAction(() => requestOtp(pendingOrderPayload))}
                disabled={checkoutBusy || !pendingOrderPayload || otpCountdown > 0}
                className="font-bold text-primary-600 disabled:text-secondary-400"
              >
                {otpCountdown > 0 ? `Resend in ${otpCountdown}s` : 'Resend OTP'}
              </button>
              <button
                type="button"
                onClick={() => {
                  setOtpOpen(false);
                  setOtpCode('');
                }}
                disabled={checkoutBusy}
                className="font-semibold text-secondary-500"
              >
                Change details
              </button>
            </div>
          </div>
        </div>
      )}

    </>
  );
};

export default Checkout;


/* eslint-disable react-refresh/only-export-components -- RTK Query generated hooks are intentionally exported from this API module. */

import { baseApi } from './base-api';

export const Api = baseApi.injectEndpoints({
  endpoints: (builder) => ({
    // PRODUCTS

    getTypeProducts: builder.query({
      query: () => '/type-products',
      providesTags: ['products'],
    }),

    getProducts: builder.query({
      query: (page = 1) => `/all-products?page=${page}`,
      providesTags: ['products'],
    }),

    getCategoryWiseProducts: builder.query({
      query: (slug) => `/filter-category-products/${slug}`,
      providesTags: ['products'],
    }),

    getSubcategoryWiseProducts: builder.query({
      query: (slug) => `/filter-subcategory-products/${slug}`,
      providesTags: ['products'],
    }),

    getProductsSearchByName: builder.query({
      query: (slug) => `/product-search/${slug}`,
      providesTags: ['products'],
    }),

    getSpecificProduct: builder.query({
      query: (slug) => `/product/details/${slug}`,
      providesTags: ['products'],
    }),

    getCategories: builder.query({
      query: () => '/categories',
      providesTags: ['categories'],
    }),

    // GUEST CART

    CountCarts: builder.query({
      query: () => '/cart-products-count',
      providesTags: ['carts'],
    }),

    getCartsProducts: builder.query({
      query: () => '/get-cart-products',
      providesTags: ['carts'],
    }),

    addToCart: builder.mutation({
      query: ({ data, id }) => ({
        url: `/product/add-to-cart/${id}`,
        method: 'POST',
        body: data,
      }),
      invalidatesTags: ['carts'],
    }),

    updateCart: builder.mutation({
      query: ({ id, qty }) => ({
        url: `/cart/${id}`,
        method: 'PUT',
        body: { qty },
      }),
      invalidatesTags: ['carts'],
    }),

    deleteCart: builder.mutation({
      query: (id) => ({
        url: `/delete-cart/${id}`,
        method: 'DELETE',
      }),
      invalidatesTags: ['carts'],
    }),

    // CHECKOUT

    getCheckoutOtpConfig: builder.query({
      query: () => '/checkout/otp-config',
    }),

    sendCheckoutOtp: builder.mutation({
      query: (data) => ({
        url: '/checkout/otp/send',
        method: 'POST',
        body: data,
      }),
    }),

    verifyCheckoutOtp: builder.mutation({
      query: (data) => ({
        url: '/checkout/otp/verify',
        method: 'POST',
        body: data,
      }),
    }),

    captureIncompleteOrder: builder.mutation({
      query: (data) => ({
        url: '/checkout/incomplete-order',
        method: 'POST',
        body: data,
      }),
    }),

    placeOrder: builder.mutation({
      query: (data) => ({
        url: '/confirm-order',
        method: 'POST',
        body: data,
      }),
      invalidatesTags: ['carts', 'orders'],
    }),

    getOrder: builder.query({
      query: (orderId) => `/order-details/${orderId}`,
      providesTags: ['orders'],
    }),

    // GENERAL DATA

    getGtm: builder.query({
      query: () => '/gtm',
    }),

    generalData: builder.query({
      query: () => '/general-data',
    }),

    getSliders: builder.query({
      query: () => '/home-sliders',
    }),

    getDesignFourHome: builder.query({
      query: () => '/design4-home',
    }),

    getAbout: builder.query({
      query: () => '/about-us',
    }),

    privacyPolicy: builder.query({
      query: () => '/privacy-policy',
    }),

    termsCondition: builder.query({
      query: () => '/terms-conditions',
    }),

    refundPolicy: builder.query({
      query: () => '/refund-policy',
    }),

    paymentPolicy: builder.query({
      query: () => '/payment-policy',
    }),

    contactForm: builder.mutation({
      query: (data) => ({
        url: '/contact-store',
        method: 'POST',
        body: data,
      }),
    }),
  }),
});

export const {
  useGetTypeProductsQuery,
  useGetProductsQuery,
  useGetSlidersQuery,
  useGetDesignFourHomeQuery,
  useGeneralDataQuery,
  useGetCartsProductsQuery,
  useGetCategoriesQuery,
  useGetCategoryWiseProductsQuery,
  useCountCartsQuery,
  useGetProductsSearchByNameQuery,
  useGetSpecificProductQuery,
  useAddToCartMutation,
  useUpdateCartMutation,
  useContactFormMutation,
  usePlaceOrderMutation,
  useGetCheckoutOtpConfigQuery,
  useSendCheckoutOtpMutation,
  useVerifyCheckoutOtpMutation,
  useCaptureIncompleteOrderMutation,
  useDeleteCartMutation,
  useGetAboutQuery,
  useGetSubcategoryWiseProductsQuery,
  usePaymentPolicyQuery,
  usePrivacyPolicyQuery,
  useRefundPolicyQuery,
  useTermsConditionQuery,
  useGetOrderQuery,
  useGetGtmQuery,
} = Api;

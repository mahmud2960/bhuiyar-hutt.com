import {
  createApi,
  fetchBaseQuery,
} from '@reduxjs/toolkit/query/react';

import { getCartToken } from '../../utils/cartToken';
// ==========================================
// MASEMART API ENVIRONMENT CONFIGURATION
// ==========================================

// Use the same origin in production. During local development Vite proxies
// /api to the local Laravel server (see vite.config.js).
const API_BASE_URL = '/api';

// ==========================================
// REDUX TOOLKIT BASE API
// ==========================================

export const baseApi = createApi({
  reducerPath: 'baseApi',

  baseQuery: fetchBaseQuery({
    baseUrl: API_BASE_URL,

    prepareHeaders: (headers) => {
      const cartToken = getCartToken();

      if (cartToken) {
        headers.set('X-Cart-Token', cartToken);
      }

      headers.set('Accept', 'application/json');

      return headers;
    },
  }),

  tagTypes: [
    'products',
    'carts',
    'orders',
    'categories',
  ],

  endpoints: () => ({}),
});

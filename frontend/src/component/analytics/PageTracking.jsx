import { useEffect } from 'react';
import { useLocation } from 'react-router-dom';
import { useGetGtmQuery } from '../../redux/features/api';

const GTM_ID_PATTERN = /^GTM-[A-Z0-9]+$/i;
const PIXEL_ID_PATTERN = /^[0-9]{5,25}$/;
const GA4_ID_PATTERN = /^G-[A-Z0-9]{4,20}$/i;
const metaEventNames = {
  page_view: 'PageView',
  view_item: 'ViewContent',
  add_to_cart: 'AddToCart',
  begin_checkout: 'InitiateCheckout',
  search: 'Search',
};

const eventId = (name) =>
  `${name}_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;

const metaPayload = (entry) => {
  const ecommerce = entry?.ecommerce || {};
  const items = Array.isArray(ecommerce.items) ? ecommerce.items : [];
  return {
    content_ids: items.map((item) => String(item?.item_id || '')).filter(Boolean),
    contents: items.map((item) => ({
      id: String(item?.item_id || ''),
      quantity: Number(item?.quantity || 1),
      item_price: Number(item?.price || 0),
    })),
    content_name: items[0]?.item_name || document.title,
    content_type: 'product',
    currency: ecommerce.currency || 'BDT',
    value: Number(ecommerce.value || 0),
    num_items: items.reduce(
      (total, item) => total + Number(item?.quantity || 1),
      0
    ),
    order_id: ecommerce.transaction_id
      ? String(ecommerce.transaction_id)
      : undefined,
    search_string: entry?.search_term || undefined,
  };
};

const forwardToMeta = (entry) => {
  const metaName = metaEventNames[entry?.event];
  if (!metaName || typeof window.fbq !== 'function') return;
  const id = entry.event_id || eventId(entry.event);
  entry.event_id = id;
  window.__masemartMetaEvents = window.__masemartMetaEvents || new Set();
  if (window.__masemartMetaEvents.has(id)) return;
  window.__masemartMetaEvents.add(id);
  window.fbq('track', metaName, metaPayload(entry), { eventID: id });
};

const installMetaBridge = () => {
  window.dataLayer = window.dataLayer || [];
  if (!window.__masemartDataLayerBridge) {
    const originalPush = window.dataLayer.push.bind(window.dataLayer);
    window.dataLayer.push = (...entries) => {
      const result = originalPush(...entries);
      entries.forEach(forwardToMeta);
      return result;
    };
    window.__masemartDataLayerBridge = true;
  }
  window.dataLayer.forEach(forwardToMeta);
};

const installMetaPixel = (pixelId) => {
  if (!window.fbq) {
    const fbq = function (...args) {
      fbq.callMethod ? fbq.callMethod(...args) : fbq.queue.push(args);
    };
    fbq.push = fbq;
    fbq.loaded = true;
    fbq.version = '2.0';
    fbq.queue = [];
    window.fbq = fbq;
    window._fbq = fbq;
  }

  window.__masemartPixelIds = window.__masemartPixelIds || new Set();
  if (!window.__masemartPixelIds.has(pixelId)) {
    window.fbq('init', pixelId);
    window.__masemartPixelIds.add(pixelId);
  }

  if (!document.querySelector('script[data-masemart-meta-pixel]')) {
    const script = document.createElement('script');
    script.async = true;
    script.src = 'https://connect.facebook.net/en_US/fbevents.js';
    script.dataset.masemartMetaPixel = 'true';
    document.head.appendChild(script);
  }
  installMetaBridge();
};

const installGtm = (gtmId) => {
  window.dataLayer = window.dataLayer || [];
  if (document.querySelector(`script[data-gtm-id="${gtmId}"]`)) return;
  window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
  const script = document.createElement('script');
  script.async = true;
  script.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(gtmId)}`;
  script.dataset.gtmId = gtmId;
  document.head.appendChild(script);
};

const readCookie = (name) => document.cookie
  .split('; ')
  .find((entry) => entry.startsWith(`${name}=`))
  ?.slice(name.length + 1) || '';

const installGa4Context = (measurementId) => {
  window.masemartGa4Context = () => {
    const ga = readCookie('_ga');
    const clientMatch = ga.match(/^GA\d+\.\d+\.([0-9]{1,20}\.[0-9]{1,20})$/);
    const streamCookie = readCookie(`_ga_${measurementId.slice(2)}`);
    const sessionMatch = streamCookie.match(/^GS\d+\.\d+\.s?([0-9]{10,})(?:[.$]|$)/);
    return {
      ...(clientMatch && { ga_client_id: clientMatch[1] }),
      ...(sessionMatch && { ga_session_id: sessionMatch[1] }),
    };
  };
};

const PageTracking = () => {
  const location = useLocation();
  const { data } = useGetGtmQuery();
  const configuredGtmId = data?.gtm?.gtm_id || import.meta.env.VITE_GTM_ID;
  const configuredPixelId =
    data?.gtm?.meta_pixel_id || import.meta.env.VITE_META_PIXEL_ID;
  const configuredGa4Id = data?.gtm?.ga4_measurement_id;
  const gtmId = GTM_ID_PATTERN.test(configuredGtmId || '')
    ? configuredGtmId.toUpperCase()
    : null;
  const pixelId = PIXEL_ID_PATTERN.test(configuredPixelId || '')
    ? configuredPixelId
    : null;
  const ga4Id = GA4_ID_PATTERN.test(configuredGa4Id || '')
    ? configuredGa4Id.toUpperCase()
    : null;

  useEffect(() => {
    window.dataLayer = window.dataLayer || [];
    if (gtmId) installGtm(gtmId);
    if (pixelId) installMetaPixel(pixelId);
    if (ga4Id) installGa4Context(ga4Id);
  }, [gtmId, pixelId, ga4Id]);

  useEffect(() => {
    const pagePath = `${location.pathname}${location.search}${location.hash}`;
    if (window.__masemartLastTrackedPath === pagePath) return;
    window.__masemartLastTrackedPath = pagePath;
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
      event: 'page_view',
      event_id: eventId('page_view'),
      page_path: pagePath,
      page_location: window.location.href,
      page_title: document.title,
    });
  }, [location.pathname, location.search, location.hash]);

  return null;
};

export default PageTracking;

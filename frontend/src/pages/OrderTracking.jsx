import { useEffect, useRef } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useGeneralDataQuery } from '../redux/features/api';

const title = 'Track Your Order';

function TrackingFrame({ src }) {
  const observer = useRef(null);
  const loaded = useRef(false);

  useEffect(() => () => observer.current?.disconnect(), []);

  function onLoad({ currentTarget: frame }) {
    observer.current?.disconnect();
    const body = frame.contentDocument?.body;
    if (!body) return;

    const resize = () => {
      const height = Math.ceil(body.getBoundingClientRect().height);
      if (height > 0) frame.style.height = `${height + 1}px`;
    };
    resize();
    observer.current = new ResizeObserver(resize);
    observer.current.observe(body);

    if (loaded.current && frame.getBoundingClientRect().top < 0) {
      frame.scrollIntoView({ block: 'start' });
    }
    loaded.current = true;
  }

  return (
    <iframe
      src={src}
      title={title}
      className="block w-full scroll-mt-4 border-0 md:scroll-mt-44 lg:scroll-mt-48"
      height="640"
      referrerPolicy="no-referrer"
      sandbox="allow-forms allow-same-origin allow-popups allow-popups-to-escape-sandbox"
      onLoad={onLoad}
    />
  );
}

export default function OrderTracking() {
  const { data } = useGeneralDataQuery();
  const siteName = data?.generalData?.site_name || 'Masemart';
  const [params] = useSearchParams();
  const invoice = params.get('order') ?? params.get('orderId');
  const query = invoice && /^[A-Za-z0-9_-]{1,64}$/.test(invoice)
    ? `?${new URLSearchParams({ order: invoice })}`
    : '';
  const src = `/order/track/form${query}`;

  useEffect(() => {
    const previousTitle = document.title;
    document.title = `${title} | ${siteName}`;
    return () => { document.title = previousTitle; };
  }, [siteName]);

  // Keep the existing server-rendered form and its script-free policy.
  return <TrackingFrame key={src} src={src} />;
}

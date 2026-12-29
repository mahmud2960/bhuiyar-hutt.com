import Navbar from '../component/header-footer/Navbar';
import { useRef, useEffect } from 'react';
import { Outlet, useMatch } from 'react-router-dom';
import Footer from '../component/header-footer/Footer';
import ChatSpeedDial from '../component/ui/ChatSpeedDial';
import BackToTop from '../component/ui/BackToTop';
import PageTracking from '../component/analytics/PageTracking';
import MarketHeader from '../component/market/MarketHeader';
import DesignThreeHeader from '../component/design-three/DesignThreeHeader';
import DesignFourHeader from '../component/design-four/DesignFourHeader';
import { useCountCartsQuery, useGeneralDataQuery } from '../redux/features/api';
import '../component/market/market.css';
import '../component/design-four/design-four.css';

const Main = () => {
  const topRef = useRef(null);
  const isOrderTracking = useMatch('/order/track');
  const isCheckout = useMatch('/checkout');

  const { data, isLoading } = useGeneralDataQuery(undefined, {
    refetchOnMountOrArgChange: true,
  });

  const { data: cart } = useCountCartsQuery(undefined, {
    refetchOnFocus: true,
    refetchOnReconnect: true,
  });

  const cartCount = cart ? Number(cart.data) : undefined;
  const settings = data?.generalData;

  // Dynamic Favicon from Backend Settings
  const faviconUrl = settings?.favicon_url || settings?.logo_url;

  useEffect(() => {
    if (!faviconUrl) return;

    let icon = document.querySelector('link[rel="icon"]');

    if (!icon) {
      icon = document.createElement('link');
      icon.rel = 'icon';
      document.head.appendChild(icon);
    }

    try {
      const url = new URL(faviconUrl, window.location.origin);

      if (!['http:', 'https:'].includes(url.protocol)) return;

      // Prevent old favicon from being served from browser cache
      url.searchParams.set('v', Date.now().toString());

      icon.removeAttribute('type');
      icon.href = url.toString();
    } catch {
      // Keep the default favicon if the URL is invalid
    }
  }, [faviconUrl]);

  const isDesignThree = settings?.storefront_theme === 'design3';
  const isDesignFour = settings?.storefront_theme === 'design4';

  const isMarket =
    settings?.storefront_theme === 'market' || isDesignThree || isDesignFour;

  if (isLoading) {
    return (
      <div className="min-h-[50vh]" role="status">
        <span className="sr-only">Loading website</span>
      </div>
    );
  }

  return (
    <div
      className={
        isMarket
          ? `storefront-layout market-store relative${isDesignThree ? ' design-three-store' : ''}${isDesignFour ? ' design-four-store' : ''}${isCheckout ? ' market-store-checkout' : ''}`
          : 'storefront-layout relative'
      }
    >
      <span ref={topRef} tabIndex={-1} className="sr-only">
        Top of page
      </span>

      {!isOrderTracking && <PageTracking />}

      {isDesignFour ? (
        <DesignFourHeader
          settings={settings}
          cartCount={cartCount}
        />
      ) : isDesignThree ? (
        <DesignThreeHeader
          settings={settings}
          cartCount={cartCount}
        />
      ) : isMarket ? (
        <MarketHeader
          settings={settings}
          cartCount={cartCount}
        />
      ) : (
        <Navbar cartCount={cartCount} />
      )}

      <div
          className={
            isDesignFour
            ? 'design-four-page market-page'
            : isDesignThree
            ? 'design-three-page market-page'
            : isMarket
              ? 'market-shell market-page'
              : 'container mx-auto px-2 md:mt-40 lg:mt-44'
        }
      >
        <Outlet
          context={{
            isMarket,
            isDesignThree,
            isDesignFour,
            marketProductActions: settings?.market_product_actions,
            siteName: settings?.site_name || 'Masemart',
          }}
        />
      </div>

      <Footer market={isMarket} />

      <div className="storefront-floating-tools">
        <BackToTop topRef={topRef} />
        <ChatSpeedDial />
      </div>
    </div>
  );
};

export default Main;

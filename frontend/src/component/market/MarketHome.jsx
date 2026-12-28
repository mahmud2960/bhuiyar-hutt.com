import { useRef } from 'react';
import { Link } from 'react-router-dom';
import { Swiper, SwiperSlide } from 'swiper/react';
import { A11y, Navigation, Pagination } from 'swiper/modules';
import ChevronLeftIcon from '@mui/icons-material/ChevronLeft';
import ChevronRightIcon from '@mui/icons-material/ChevronRight';
import StorefrontOutlinedIcon from '@mui/icons-material/StorefrontOutlined';
import LocalOfferOutlinedIcon from '@mui/icons-material/LocalOfferOutlined';
import LocalShippingOutlinedIcon from '@mui/icons-material/LocalShippingOutlined';
import PaymentsOutlinedIcon from '@mui/icons-material/PaymentsOutlined';
import SupportAgentOutlinedIcon from '@mui/icons-material/SupportAgentOutlined';
import VerifiedOutlinedIcon from '@mui/icons-material/VerifiedOutlined';
import useMediaQuery from '@mui/material/useMediaQuery';
import Products from '../Products';
import Title from '../helmet/Title';
import HomeProductsSkeleton from '../Skeleton/HomeProductsSkeleton';
import { useGeneralDataQuery, useGetCategoriesQuery, useGetSlidersQuery } from '../../redux/features/api';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

function MarketCategories() {
  const { data } = useGetCategoriesQuery();
  const track = useRef(null);
  const categories = data?.data || [];

  if (!categories.length) return null;

  function move(direction) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    track.current?.scrollBy({ left: direction * track.current.clientWidth, behavior: reducedMotion ? 'instant' : 'smooth' });
  }

  return (
    <section className="market-category-section" aria-labelledby="market-category-title">
      <h2 id="market-category-title">Featured Categories</h2>
      <div className="market-categories">
        {categories.length > 3 && <button type="button" className="market-category-prev" onClick={() => move(-1)} aria-label="Previous categories"><ChevronLeftIcon /></button>}
        <ul ref={track} className="market-category-track">
          {categories.map((category) => (
            <li key={category.id ?? category.slug}>
              <Link to={`/product-category/${category.slug}`}>
                <span className="market-category-image">
                  {category.imageUrl ? <img src={category.imageUrl} alt="" loading="lazy" /> : <StorefrontOutlinedIcon />}
                </span>
                {category.name}
              </Link>
            </li>
          ))}
        </ul>
        {categories.length > 3 && <button type="button" className="market-category-next" onClick={() => move(1)} aria-label="Next categories"><ChevronRightIcon /></button>}
      </div>
    </section>
  );
}

function MarketHero({ feature, loading, siteName }) {
  const { data, isLoading } = useGetSlidersQuery();
  const mobile = useMediaQuery('(max-width: 767px)');
  const slides = (data?.data || []).filter((slide) => slide.imageUrl);
  const side = slides[1];
  const primary = mobile ? slides : slides.filter((_, index) => index !== 1);
  const multiple = primary.length > 1;
  const featureUrl = feature?.slug
    ? `/${Number(feature.is_variable) === 1 ? 'variable-details' : 'product-details'}/${feature.slug}`
    : '/shop';

  if (isLoading || (loading && !side)) {
    return <div className="market-hero-placeholder" role="status"><span className="sr-only">Loading featured offers</span></div>;
  }

  return (
    <section className="market-hero" aria-label={`Featured at ${siteName}`}>
      {primary.length > 0 && <h1 className="sr-only">Shop at {siteName}</h1>}
      <div className={`market-hero-main${primary.length ? '' : ' market-hero-main-text'}`}>
        {primary.length ? (
          <Swiper key={mobile ? 'mobile' : 'desktop'} modules={[A11y, Navigation, Pagination]} navigation={multiple && !mobile} pagination={multiple ? { clickable: true } : false} rewind={multiple}>
            {primary.map((slide, index) => (
              <SwiperSlide key={slide.id ?? index}>
                <Link to="/shop" aria-label={`Shop ${siteName} — banner ${index + 1}`}>
                  <img src={slide.imageUrl} alt={`${siteName} store banner`} fetchPriority={index === 0 ? 'high' : 'auto'} loading={index === 0 ? 'eager' : 'lazy'} />
                </Link>
              </SwiperSlide>
            ))}
          </Swiper>
        ) : (
          <div className="market-hero-copy">
            <span>WELCOME TO {siteName.toUpperCase()}</span>
            <h1>Find your next favourite.</h1>
            <p>Explore the {siteName} collection and shop online.</p>
            <Link to="/shop">Shop Now <ChevronRightIcon /></Link>
          </div>
        )}
      </div>
      {side ? (
        <Link to="/shop" className="market-hero-side" aria-label={`Browse the ${siteName} collection`}>
          <img src={side.imageUrl} alt={`${siteName} collection banner`} />
        </Link>
      ) : (
        <Link to={featureUrl} className="market-hero-side market-hero-feature">
          <span>EXPLORE THE COLLECTION</span>
          {feature?.imageUrl ? <img src={feature.imageUrl} alt="" /> : <StorefrontOutlinedIcon />}
          <strong>{feature?.name || `Shop ${siteName}`} <ChevronRightIcon /></strong>
        </Link>
      )}
    </section>
  );
}

const items = (group) => (group?.data || []).slice(0, 5);

function DesignThreeTrust() {
  const benefits = [
    [VerifiedOutlinedIcon, 'Quality Products', 'Carefully listed products'],
    [LocalShippingOutlinedIcon, 'Order Tracking', 'Track your delivery online'],
    [PaymentsOutlinedIcon, 'Cash on Delivery', 'Pay when your order arrives'],
    [SupportAgentOutlinedIcon, 'Customer Support', 'Help when you need it'],
  ];

  return <section className="d3-trust" aria-label="Shopping benefits">
    {benefits.map(([Icon, title, copy]) => <div key={title}><span><Icon /></span><p><strong>{title}</strong><small>{copy}</small></p></div>)}
  </section>;
}

export default function MarketHome({ groups, isLoading, designThree = false }) {
  const { data: generalData } = useGeneralDataQuery();
  const siteName = generalData?.generalData?.site_name || 'Masemart';
  const featured = items(groups?.hotProducts)[0] || items(groups?.newProducts)[0]
    || items(groups?.discountProducts)[0] || items(groups?.regularProducts)[0];
  const sections = designThree ? [
    { title: 'New Arrivals', products: items(groups?.newProducts) },
    { title: "Today's Deals", products: items(groups?.discountProducts), offer: true },
    { title: 'Best Selling Products', products: items(groups?.marketTopSellingProducts ?? groups?.hotProducts), trending: true },
    { title: 'Featured Products', products: items(groups?.marketFeaturedProducts ?? groups?.regularProducts) },
    { title: 'More Products', products: items(groups?.regularProducts) },
  ] : [
    { title: 'Top Selling Products', products: items(groups?.marketTopSellingProducts ?? groups?.hotProducts), trending: true },
    { title: 'Special Offers', products: items(groups?.discountProducts), offer: true },
    { title: 'New Arrivals', products: items(groups?.newProducts) },
    { title: 'Featured Products', products: items(groups?.marketFeaturedProducts ?? groups?.regularProducts) },
  ];

  return (
    <>
      <Title title="Home" content={`Shop online at ${siteName}`} />
      <MarketHero feature={featured} loading={isLoading} siteName={siteName} />
      {designThree && <DesignThreeTrust />}
      {!designThree && <MarketCategories />}
      {isLoading && <HomeProductsSkeleton />}
      {sections.filter(({ products }) => products.length).map(({ title, products, offer, trending }) => (
        <section key={title} className={`market-collection${offer ? ' market-collection-offer' : ''}${trending ? ' market-collection-trending' : ''}`}>
          <div className="market-collection-heading">
            <h2>{offer && <LocalOfferOutlinedIcon />} {title}</h2>
            <Link to="/shop">View All Products <ChevronRightIcon /></Link>
          </div>
          <Products products={products} trending={trending} />
        </section>
      ))}
    </>
  );
}

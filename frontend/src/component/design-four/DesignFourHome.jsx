import { useEffect } from 'react';
import { Link } from 'react-router-dom';
import ChevronRightIcon from '@mui/icons-material/ChevronRight';
import StorefrontOutlinedIcon from '@mui/icons-material/StorefrontOutlined';
import LocalOfferOutlinedIcon from '@mui/icons-material/LocalOfferOutlined';
import StarIcon from '@mui/icons-material/Star';
import { Swiper, SwiperSlide } from 'swiper/react';
import { Autoplay, Navigation, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import Products from '../Products';
import Title from '../helmet/Title';
import { useGetDesignFourHomeQuery } from '../../redux/features/api';

const designFourImageFallback = `${import.meta.env.BASE_URL}images/product-image.jpg`;

const useDesignFourFallback = (event) => {
  event.currentTarget.onerror = null;
  event.currentTarget.src = designFourImageFallback;
};

function DesignFourHero({ hero, siteName }) {
  const main = (hero?.main || []).filter((banner) => banner?.imageUrl);
  const side = hero?.side?.imageUrl ? hero.side : null;

  return (
    <section className="d4-hero" aria-label={`${siteName} featured offers`}>
      <div className="d4-hero-main">
        {main.length ? (
          <Swiper modules={[Navigation, Pagination, Autoplay]} navigation={main.length > 1} pagination={{ clickable: true }} autoplay={{ delay: 4500, disableOnInteraction: false }} loop={main.length > 1}>
            {main.map((banner, index) => <SwiperSlide key={banner.id}><Link to="/shop"><img src={banner.imageUrl} alt={`${siteName} offer`} loading={index === 0 ? 'eager' : 'lazy'} fetchPriority={index === 0 ? 'high' : 'auto'} onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.style.visibility = 'hidden'; }} /></Link></SwiperSlide>)}
          </Swiper>
        ) : (
          <div className="d4-hero-empty"><span>WELCOME TO {siteName.toUpperCase()}</span><strong>Natural products for your home.</strong><Link to="/shop">Shop Now <ChevronRightIcon /></Link></div>
        )}
      </div>
      <Link to="/shop" className="d4-hero-side" aria-label={`Shop ${siteName} collection`}>
        {side ? <img src={side.imageUrl} alt={`${siteName} collection`} loading="eager" fetchPriority="low" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.style.visibility = 'hidden'; }} /> : <div className="d4-hero-side-empty"><StorefrontOutlinedIcon /><strong>Explore the collection</strong></div>}
      </Link>
    </section>
  );
}

function DesignFourCategories({ items, title }) {
  if (!items?.length) return null;

  return (
    <section className="d4-category-section" aria-labelledby="d4-category-title">
      <h2 id="d4-category-title">{title || 'Featured Categories'}</h2>
      <div className="d4-category-window">
        <button type="button" className="d4-scroll-button d4-scroll-left" onClick={() => document.querySelector('.d4-category-track-items')?.scrollBy({ left: -520, behavior: 'smooth' })} aria-label="Previous categories">‹</button>
        <div className="d4-category-track-items">
          {items.map((category) => <Link key={category.id ?? category.slug} to={`/product-category/${category.slug}`} className="d4-category-item">
            <span>{category.imageUrl ? <img src={category.imageUrl} alt="" loading="lazy" onError={useDesignFourFallback} /> : <StorefrontOutlinedIcon />}</span>
            <strong>{category.name}</strong>
          </Link>)}
        </div>
        <button type="button" className="d4-scroll-button d4-scroll-right" onClick={() => document.querySelector('.d4-category-track-items')?.scrollBy({ left: 520, behavior: 'smooth' })} aria-label="Next categories">›</button>
      </div>
    </section>
  );
}

function DesignFourBrands({ items, title }) {
  if (!items?.length) return null;

  return (
    <section className="d4-brands-section">
      <div className="d4-section-heading"><h2>{title || 'Our Brands'}</h2><Link to="/shop">See All <ChevronRightIcon /></Link></div>
      <div className="d4-brands-grid">
        {items.map((brand) => <Link key={brand.id ?? brand.slug} to={brand.slug ? `/product-search/${encodeURIComponent(brand.name)}` : '/shop'} className="d4-brand-card">
          {brand.imageUrl ? <img src={brand.imageUrl} alt={brand.name} loading="lazy" onError={useDesignFourFallback} /> : <strong>{brand.name}</strong>}
        </Link>)}
      </div>
    </section>
  );
}

function DesignFourReviews({ items, title }) {
  if (!items?.length) return null;

  return (
    <section className="d4-reviews-section">
      <div className="d4-section-heading"><h2>{title || 'Customer Reviews'}</h2></div>
      <div className="d4-reviews-grid">
        {items.map((review) => {
          const rating = Math.max(0, Math.min(5, Number(review.rating) || 0));
          return <article className="d4-review-card" key={review.id}>
            <p className="d4-review-message">{review.message || 'A wonderful shopping experience.'}</p>
            <div className="d4-review-stars">{Array.from({ length: 5 }, (_, index) => <StarIcon key={index} className={index < rating ? 'is-filled' : ''} />)}</div>
            <div className="d4-review-person"><span className="d4-review-avatar">{(review.name || 'C').trim().charAt(0).toUpperCase()}</span><span><strong>{review.name || 'Customer'}</strong><small>{review.address || review.product?.name || 'Verified Customer'}</small></span></div>
          </article>;
        })}
      </div>
    </section>
  );
}

function DesignFourProductsSection({ section }) {
  const products = section.items || [];
  if (!products.length) return null;

  const variant = section.variant || 'standard';
  return (
    <section className={`d4-products-section d4-products-${variant}`}>
      <div className="d4-section-heading">
        <h2>{section.variant === 'combo' && <LocalOfferOutlinedIcon />}{section.title || 'Products'}</h2>
        <Link to="/shop">{section.button_label || 'View All Items'} <ChevronRightIcon /></Link>
      </div>
      <Products products={products} trending={section.key === 'top_selling'} />
    </section>
  );
}

export default function DesignFourHome({ siteName = 'Masemart' }) {
  const { data, isLoading, isError } = useGetDesignFourHomeQuery();
  const payload = data?.data;
  const sections = payload?.sections || [];
  const theme = payload?.config?.theme || {};

  useEffect(() => {
    window.scrollTo(0, 0);
  }, []);

  return (
    <div className="d4-home" style={{ '--d4-primary': theme.primary_color || '#f58220', '--d4-nav': theme.nav_color || '#002522', '--d4-bg': theme.page_background || '#fbfaf7', '--d4-radius': `${theme.card_radius || 8}px` }}>
      <Title title="Home" content={`Shop online at ${siteName}`} />
      {isLoading ? <div className="d4-loading" role="status">Loading homepage…</div> : isError ? <div className="d4-loading">Homepage is temporarily unavailable.</div> : <>
        <DesignFourHero hero={payload?.hero} siteName={siteName} />
        {sections.map((section, index) => {
          if (section.type === 'categories') return <DesignFourCategories key={`${section.key}-${index}`} items={section.items} title={section.title} />;
          if (section.type === 'brands') return <DesignFourBrands key={`${section.key}-${index}`} items={section.items} title={section.title} />;
          if (section.type === 'reviews') return <DesignFourReviews key={`${section.key}-${index}`} items={section.items} title={section.title} />;
          if (section.type === 'banner') return section.banner?.imageUrl ? <section className="d4-mid-banner" key={`${section.key}-${index}`}><img src={section.banner.imageUrl} alt={section.title || `${siteName} banner`} loading="lazy" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.style.visibility = 'hidden'; }} /></section> : null;
          return <DesignFourProductsSection key={`${section.key}-${index}`} section={section} />;
        })}
      </>}
    </div>
  );
}

import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useLocation, useMatch } from 'react-router-dom';
import ChevronLeftIcon from '@mui/icons-material/ChevronLeft';
import ChevronRightIcon from '@mui/icons-material/ChevronRight';
import CloseIcon from '@mui/icons-material/Close';
import GridViewOutlinedIcon from '@mui/icons-material/GridViewOutlined';
import HomeOutlinedIcon from '@mui/icons-material/HomeOutlined';
import LocalShippingOutlinedIcon from '@mui/icons-material/LocalShippingOutlined';
import MenuIcon from '@mui/icons-material/Menu';
import SearchIcon from '@mui/icons-material/Search';
import ShoppingBagOutlinedIcon from '@mui/icons-material/ShoppingBagOutlined';
import StorefrontOutlinedIcon from '@mui/icons-material/StorefrontOutlined';
import Drawer from '@mui/material/Drawer';
import { useGetCategoriesQuery } from '../../redux/features/api';
import CartDropdown from '../header-footer/CartDropdown';
import FloatingCartButton from '../header-footer/FloatingCartButton';
import BrandingLogo from '../header-footer/BrandingLogo';
import MarketSearch from '../market/MarketSearch';

export default function DesignThreeHeader({ settings, cartCount }) {
  const siteName = settings?.site_name || 'Masemart';
  const [cartOpen, setCartOpen] = useState(false);
  const [menuOpen, setMenuOpen] = useState(false);
  const [searchLocation, setSearchLocation] = useState(null);
  const categoryTrack = useRef(null);
  const location = useLocation();
  const checkout = useMatch('/checkout');
  const mobileSearch = searchLocation === location.key;
  const { data: categoryResponse } = useGetCategoriesQuery();
  const categories = categoryResponse?.data || [];

  useEffect(() => {
    setCartOpen(false);
    setMenuOpen(false);
    setSearchLocation(null);
  }, [location.key]);

  function openCart() {
    setMenuOpen(false);
    setSearchLocation(null);
    setCartOpen(true);
  }

  function moveCategories(direction) {
    categoryTrack.current?.scrollBy({ left: direction * 260, behavior: 'smooth' });
  }

  return (
    <>
      <header className="d3-header">
        <div className="d3-mobile-offer"><span>Shop quality products at {siteName}</span><Link to="/shop">All Products</Link></div>
        <div className="market-shell d3-header-main">
          <button type="button" className="d3-mobile-menu" aria-label="Open menu" onClick={() => setMenuOpen(true)}><MenuIcon /></button>
          <Link to="/" className="d3-logo" aria-label={`${siteName} home`} onClick={() => window.scrollTo({ top: 0, left: 0, behavior: 'auto' })}>
            {settings?.logo_url ? <img src={settings.logo_url} alt={siteName} /> : <strong>{siteName}</strong>}
          </Link>
          <MarketSearch key={location.key} mobileOpen={mobileSearch} onMobileClose={() => setSearchLocation(null)} />
          <div className="d3-utilities">
            <BrandingLogo settings={settings} className="d3-branding-logo d3-branding-logo-desktop" alt="Branding logo" />
            <Link to="/order/track" reloadDocument><LocalShippingOutlinedIcon /><span>Track Order</span></Link>
            <Link to="/shop"><StorefrontOutlinedIcon /><span>Shop</span></Link>
            <button type="button" className="d3-mobile-search" onClick={() => setSearchLocation(mobileSearch ? null : location.key)}><SearchIcon /><span>Search</span></button>
            <BrandingLogo settings={settings} className="d3-branding-logo d3-branding-logo-mobile" alt="Branding logo" />
            <button type="button" className="d3-cart-button" onClick={openCart} aria-label={`Cart${cartCount === undefined ? '' : `, ${cartCount} items`}`}>
              <span className="market-cart-icon"><ShoppingBagOutlinedIcon />{cartCount !== undefined && <span className="market-count">{cartCount}</span>}</span><span>Cart</span>
            </button>
            <button type="button" onClick={() => setMenuOpen(true)}><MenuIcon /><span>More</span></button>
          </div>
        </div>
        <nav className="d3-category-nav" aria-label="Product categories">
          <div className="market-shell d3-category-row">
            <button type="button" className="d3-all-categories" onClick={() => setMenuOpen(true)}><GridViewOutlinedIcon /> All Categories</button>
            <button type="button" className="d3-nav-arrow" onClick={() => moveCategories(-1)} aria-label="Previous categories"><ChevronLeftIcon /></button>
            <div ref={categoryTrack} className="d3-category-links">
              <NavLink to="/" end>Home</NavLink>
              <NavLink to="/shop">All Products</NavLink>
              {categories.map((category) => <NavLink key={category.id ?? category.slug} to={`/product-category/${category.slug}`}>{category.name}</NavLink>)}
            </div>
            <button type="button" className="d3-nav-arrow" onClick={() => moveCategories(1)} aria-label="Next categories"><ChevronRightIcon /></button>
          </div>
        </nav>
      </header>

      {!checkout && <nav className="d3-mobile-nav" aria-label="Mobile navigation">
        <NavLink to="/" end><HomeOutlinedIcon /><span>Home</span></NavLink>
        <NavLink to="/shop"><StorefrontOutlinedIcon /><span>Shop</span></NavLink>
        <button type="button" onClick={openCart}><span className="market-cart-icon"><ShoppingBagOutlinedIcon />{cartCount > 0 && <span className="market-count">{cartCount}</span>}</span><span>Cart</span></button>
        <button type="button" onClick={() => setSearchLocation(mobileSearch ? null : location.key)}><SearchIcon /><span>Search</span></button>
        <NavLink to="/order/track" reloadDocument><LocalShippingOutlinedIcon /><span>Track</span></NavLink>
      </nav>}

      <FloatingCartButton count={cartCount} isOpen={cartOpen} onOpen={openCart} />
      <Drawer open={menuOpen} onClose={() => setMenuOpen(false)} PaperProps={{ sx: { width: 'min(86vw, 360px)' } }}>
        <div className="d3-drawer-title"><h2>Shop {siteName}</h2><button type="button" aria-label="Close menu" onClick={() => setMenuOpen(false)}><CloseIcon /></button></div>
        <nav className="d3-drawer-links" onClick={() => setMenuOpen(false)}>
          <Link to="/shop">All Products</Link>
          {categories.map((category) => <Link key={category.id ?? category.slug} to={`/product-category/${category.slug}`}>{category.name}</Link>)}
          <Link to="/order/track" reloadDocument>Track Order</Link>
          <Link to="/contact-us">Contact Us</Link>
          <Link to="/refund">Return Process</Link>
        </nav>
      </Drawer>
      <Drawer anchor="right" open={cartOpen} onClose={() => setCartOpen(false)} ModalProps={{ disableEnforceFocus: true }} PaperProps={{ sx: { width: 'min(100vw, 430px)' } }}>
        <div className="d3-drawer-title"><h2>My Shopping Cart</h2><button type="button" aria-label="Close cart" onClick={() => setCartOpen(false)}><CloseIcon /></button></div>
        <div className="min-h-0 flex-1 overflow-y-auto px-4 py-3">{cartOpen && <CartDropdown isOpen={cartOpen} setIsOpen={setCartOpen} />}</div>
      </Drawer>
    </>
  );
}

import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useLocation, useMatch } from 'react-router-dom';
import LocalShippingOutlinedIcon from '@mui/icons-material/LocalShippingOutlined';
import ShoppingBagOutlinedIcon from '@mui/icons-material/ShoppingBagOutlined';
import MenuIcon from '@mui/icons-material/Menu';
import CloseIcon from '@mui/icons-material/Close';
import HomeOutlinedIcon from '@mui/icons-material/HomeOutlined';
import GridViewOutlinedIcon from '@mui/icons-material/GridViewOutlined';
import SearchIcon from '@mui/icons-material/Search';
import Drawer from '@mui/material/Drawer';
import { useGetCategoriesQuery } from '../../redux/features/api';
import CartDropdown from '../header-footer/CartDropdown';
import FloatingCartButton from '../header-footer/FloatingCartButton';
import BrandingLogo from '../header-footer/BrandingLogo';
import MarketSearch from './MarketSearch';

export default function MarketHeader({ settings, cartCount }) {
  const siteName = settings?.site_name || 'Masemart';
  const [cartOpen, setCartOpen] = useState(false);
  const [mobileMenu, setMobileMenu] = useState(false);
  const menu = useRef(null);
  const location = useLocation();
  const checkout = useMatch('/checkout');
  const [searchLocation, setSearchLocation] = useState(null);
  const mobileSearch = searchLocation === location.key;
  const { data: categoryResponse } = useGetCategoriesQuery();

  useEffect(() => {
    menu.current?.removeAttribute('open');
    setCartOpen(false);
    setMobileMenu(false);
    setSearchLocation(null);
  }, [location.key]);

  function openCart() {
    menu.current?.removeAttribute('open');
    setMobileMenu(false);
    setSearchLocation(null);
    setCartOpen(true);
  }

  return (
    <>
      <header className="market-header">
        <div className="market-shell market-header-row">
          <button type="button" className="market-mobile-menu" aria-label="Open menu" aria-expanded={mobileMenu} onClick={() => setMobileMenu(true)}><MenuIcon /></button>
          <Link to="/" className="market-logo" aria-label={`${siteName} home`}>
            {settings?.logo_url ? <img src={settings.logo_url} alt={siteName} /> : siteName}
          </Link>
          <MarketSearch key={location.key} mobileOpen={mobileSearch} onMobileClose={() => setSearchLocation(null)} />
          <div className="market-utilities">
            <BrandingLogo settings={settings} className="market-branding-logo market-branding-logo-desktop" alt="Branding logo" />
            <Link to="/order/track" reloadDocument><LocalShippingOutlinedIcon /><span>Track Order</span></Link>
            <BrandingLogo settings={settings} className="market-branding-logo market-branding-logo-mobile" alt="Branding logo" />
            <button type="button" onClick={openCart} aria-expanded={cartOpen} aria-label={cartCount === undefined ? 'Cart' : `Cart, ${cartCount} ${cartCount === 1 ? 'item' : 'items'}`}>
              <span className="market-cart-icon"><ShoppingBagOutlinedIcon />{cartCount !== undefined && <span className="market-count">{cartCount}</span>}</span>
              <span>Cart</span>
            </button>
            <details ref={menu} className="market-more" onKeyDown={(event) => {
              if (event.key === 'Escape' && menu.current?.open) {
                menu.current.open = false;
                menu.current.querySelector('summary')?.focus();
              }
            }}>
              <summary><MenuIcon /><span>More</span></summary>
              <div className="market-more-panel">
                <Link to="/all-categories">All Categories</Link>
                <Link to="/contact-us">Contact Us</Link>
                <Link to="/refund">Return Process</Link>
              </div>
            </details>
          </div>
        </div>
        <nav className="market-nav" aria-label="Store categories">
          <div className="market-shell market-nav-track">
            <NavLink to="/" end>Home</NavLink>
            <NavLink to="/shop">Shop</NavLink>
            {(categoryResponse?.data || []).map((category) => (
              <NavLink key={category.id ?? category.slug} to={`/product-category/${category.slug}`}>{category.name}</NavLink>
            ))}
            <NavLink to="/all-categories">All Categories</NavLink>
          </div>
        </nav>
      </header>
      {!checkout && <nav className="market-mobile-nav" aria-label="Mobile navigation">
        <NavLink to="/" end><HomeOutlinedIcon /><span>Home</span></NavLink>
        <button type="button" aria-expanded={mobileMenu} onClick={() => setMobileMenu(true)}><GridViewOutlinedIcon /><span>Menu</span></button>
        <button type="button" aria-expanded={cartOpen} onClick={openCart}><span className="market-cart-icon"><ShoppingBagOutlinedIcon />{cartCount > 0 && <span className="market-count">{cartCount}</span>}</span><span>Cart</span></button>
        <button type="button" aria-expanded={mobileSearch} onClick={() => setSearchLocation(mobileSearch ? null : location.key)}><SearchIcon /><span>Search</span></button>
        <NavLink to="/order/track" reloadDocument><LocalShippingOutlinedIcon /><span>Track Order</span></NavLink>
      </nav>}
      <FloatingCartButton count={cartCount} isOpen={cartOpen} onOpen={openCart} />
      <Drawer open={mobileMenu} onClose={() => setMobileMenu(false)}
        PaperProps={{ role: 'dialog', 'aria-modal': true, 'aria-labelledby': 'market-menu-title', sx: { width: 'min(86vw, 350px)' } }}>
        <div className="market-cart-heading"><h2 id="market-menu-title">Shop {siteName}</h2><button type="button" aria-label="Close menu" onClick={() => setMobileMenu(false)}><CloseIcon /></button></div>
        <nav className="market-mobile-drawer" aria-label="Store menu" onClick={() => setMobileMenu(false)}>
          <Link to="/shop">Shop All Products</Link>
          {(categoryResponse?.data || []).map((category) => <Link key={category.id ?? category.slug} to={`/product-category/${category.slug}`}>{category.name}</Link>)}
          <Link to="/all-categories">All Categories</Link>
          <Link to="/contact-us">Contact Us</Link>
          <Link to="/refund">Return Process</Link>
        </nav>
      </Drawer>
      <Drawer anchor="right" open={cartOpen} onClose={() => setCartOpen(false)} ModalProps={{ disableEnforceFocus: true }}
        PaperProps={{ role: 'dialog', 'aria-modal': true, 'aria-labelledby': 'market-cart-title', sx: { width: 'min(100vw, 430px)' } }}>
        <div className="market-cart-heading">
          <h2 id="market-cart-title">My Shopping Cart</h2>
          <button type="button" aria-label="Close cart" onClick={() => setCartOpen(false)}><CloseIcon /></button>
        </div>
        <div className="min-h-0 flex-1 overflow-y-auto px-4 py-3">
          {cartOpen && <CartDropdown isOpen={cartOpen} setIsOpen={setCartOpen} />}
        </div>
      </Drawer>
    </>
  );
}

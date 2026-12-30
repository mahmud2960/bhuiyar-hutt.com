import { useEffect, useState } from 'react';
import { Link, NavLink, useLocation, useMatch } from 'react-router-dom';
import Drawer from '@mui/material/Drawer';
import MenuIcon from '@mui/icons-material/Menu';
import CloseIcon from '@mui/icons-material/Close';
import SearchIcon from '@mui/icons-material/Search';
import HomeOutlinedIcon from '@mui/icons-material/HomeOutlined';
import GridViewOutlinedIcon from '@mui/icons-material/GridViewOutlined';
import LocalShippingOutlinedIcon from '@mui/icons-material/LocalShippingOutlined';
import ShoppingCartOutlinedIcon from '@mui/icons-material/ShoppingCartOutlined';
import StorefrontOutlinedIcon from '@mui/icons-material/StorefrontOutlined';
import { useGetCategoriesQuery, useGetDesignFourHomeQuery } from '../../redux/features/api';
import CartDropdown from '../header-footer/CartDropdown';
import FloatingCartButton from '../header-footer/FloatingCartButton';
import BrandingLogo from '../header-footer/BrandingLogo';
import MarketSearch from '../market/MarketSearch';

export default function DesignFourHeader({ settings, cartCount }) {
  const siteName = settings?.site_name || 'Masemart';
  const [cartOpen, setCartOpen] = useState(false);
  const [menuOpen, setMenuOpen] = useState(false);
  const [searchLocation, setSearchLocation] = useState(null);
  const location = useLocation();
  const checkout = useMatch('/checkout');
  const mobileSearch = searchLocation === location.key;
  const { data: categoryResponse } = useGetCategoriesQuery();
  const { data: designHome } = useGetDesignFourHomeQuery();
  const categories = categoryResponse?.data || [];
  const theme = designHome?.data?.config?.theme || {};
  const themeStyle = {
    '--d4-primary': theme.primary_color || '#f58220',
    '--d4-nav': theme.nav_color || '#002522',
  };

  useEffect(() => {
    setCartOpen(false);
    setMenuOpen(false);
    setSearchLocation(null);
  }, [location.key]);

  const openCart = () => {
    setMenuOpen(false);
    setSearchLocation(null);
    setCartOpen(true);
  };

  return (
    <>
      <header className="d4-header" style={themeStyle}>
        <div className="d4-header-main market-shell">
          <button type="button" className="d4-mobile-menu" aria-label="Open menu" onClick={() => setMenuOpen(true)}><MenuIcon /></button>
          <Link to="/" className="d4-logo" aria-label={`${siteName} home`}>
            {settings?.logo_url ? <img src={settings.logo_url} alt={siteName} /> : <strong>{siteName}</strong>}
          </Link>
          <MarketSearch key={location.key} mobileOpen={mobileSearch} onMobileClose={() => setSearchLocation(null)} />
          <div className="d4-utilities">
            <BrandingLogo settings={settings} className="d4-branding-logo d4-branding-logo-desktop" alt="Branding logo" />
            <Link to="/order/track" reloadDocument><LocalShippingOutlinedIcon /><span>Track Order</span></Link>
            <BrandingLogo settings={settings} className="d4-branding-logo d4-branding-logo-mobile" alt="Branding logo" />
            <button type="button" className="d4-cart-button" onClick={openCart} aria-expanded={cartOpen} aria-label={`Cart${cartCount === undefined ? '' : `, ${cartCount} items`}`}>
              <span className="market-cart-icon"><ShoppingCartOutlinedIcon />{cartCount !== undefined && <span className="market-count">{cartCount}</span>}</span><span>Cart</span>
            </button>
            <button type="button" className="d4-more-button" onClick={() => setMenuOpen(true)}><MenuIcon /><span>More</span></button>
            <button type="button" className="d4-mobile-search" onClick={() => setSearchLocation(mobileSearch ? null : location.key)} aria-label="Search"><SearchIcon /></button>
          </div>
        </div>
        <nav className="d4-category-nav" aria-label="Store categories">
          <div className="market-shell d4-category-track">
            <NavLink to="/shop">Offer Zone</NavLink>
            <NavLink to="/shop">Combos</NavLink>
            {categories.map((category) => <NavLink key={category.id ?? category.slug} to={`/product-category/${category.slug}`}>{category.name}</NavLink>)}
          </div>
        </nav>
      </header>

      {!checkout && <nav className="d4-mobile-nav" style={themeStyle} aria-label="Mobile navigation">
        <NavLink to="/" end><HomeOutlinedIcon /><span>Home</span></NavLink>
        <button type="button" onClick={() => setMenuOpen(true)}><GridViewOutlinedIcon /><span>Menu</span></button>
        <button type="button" onClick={openCart}><span className="market-cart-icon"><ShoppingCartOutlinedIcon />{cartCount > 0 && <span className="market-count">{cartCount}</span>}</span><span>Cart</span></button>
        <button type="button" onClick={() => setSearchLocation(mobileSearch ? null : location.key)}><SearchIcon /><span>Search</span></button>
        <NavLink to="/order/track" reloadDocument><LocalShippingOutlinedIcon /><span>Track</span></NavLink>
      </nav>}

      <FloatingCartButton count={cartCount} isOpen={cartOpen} onOpen={openCart} />

      <Drawer open={menuOpen} onClose={() => setMenuOpen(false)} PaperProps={{ sx: { width: 'min(88vw, 360px)' } }}>
        <div className="d4-drawer-title"><h2>Shop {siteName}</h2><button type="button" aria-label="Close menu" onClick={() => setMenuOpen(false)}><CloseIcon /></button></div>
        <nav className="d4-drawer-links" onClick={() => setMenuOpen(false)}>
          <Link to="/shop"><StorefrontOutlinedIcon /> All Products</Link>
          <Link to="/shop">Offer Zone</Link>
          <Link to="/shop">Combos</Link>
          {categories.map((category) => <Link key={category.id ?? category.slug} to={`/product-category/${category.slug}`}>{category.name}</Link>)}
          <Link to="/order/track" reloadDocument>Track Order</Link>
          <Link to="/contact-us">Contact Us</Link>
          <Link to="/refund">Return Process</Link>
        </nav>
      </Drawer>

      <Drawer anchor="right" open={cartOpen} onClose={() => setCartOpen(false)} ModalProps={{ disableEnforceFocus: true }} PaperProps={{ sx: { width: 'min(100vw, 430px)' } }}>
        <div className="d4-drawer-title"><h2>My Shopping Cart</h2><button type="button" aria-label="Close cart" onClick={() => setCartOpen(false)}><CloseIcon /></button></div>
        <div className="min-h-0 flex-1 overflow-y-auto px-4 py-3">{cartOpen && <CartDropdown isOpen={cartOpen} setIsOpen={setCartOpen} />}</div>
      </Drawer>
    </>
  );
}

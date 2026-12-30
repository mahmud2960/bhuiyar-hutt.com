import React, { useEffect, useRef, useState } from 'react';

import LocalPhoneIcon from '@mui/icons-material/LocalPhone';
import ShoppingCartIcon from '@mui/icons-material/ShoppingCart';
import MenuIcon from '@mui/icons-material/Menu';
import HomeIcon from '@mui/icons-material/Home';
import HomeOutlinedIcon from '@mui/icons-material/HomeOutlined';
import WidgetsIcon from '@mui/icons-material/Widgets';
import LocalMallIcon from '@mui/icons-material/LocalMall';
import StorefrontOutlinedIcon from '@mui/icons-material/StorefrontOutlined';
import ForumOutlinedIcon from '@mui/icons-material/ForumOutlined';
import AssignmentReturnOutlinedIcon from '@mui/icons-material/AssignmentReturnOutlined';
import CloseIcon from '@mui/icons-material/Close';
import SearchIcon from '@mui/icons-material/Search';
import ArrowBackIcon from '@mui/icons-material/ArrowBack';
import LocalShippingOutlinedIcon from '@mui/icons-material/LocalShippingOutlined';

import {
  Link,
  NavLink,
  useLocation,
  useNavigate,
} from 'react-router-dom';

import { Badge, Button, Skeleton } from '@mui/material';

import CartDropdown from './CartDropdown';
import FloatingCartButton from './FloatingCartButton';
import MenuSidebar from './MenuSidebar';
import CategoriesList from './CategoriesList';
import BrandingLogo from './BrandingLogo';

import {
  useGeneralDataQuery,
  useGetCategoriesQuery,
} from '../../redux/features/api';

import NavbarSkeleton from '../Skeleton/NavbarSkeleton';

const desktopLinks = [
  { label: 'Home', path: '/', Icon: HomeOutlinedIcon },
  { label: 'Shop', path: '/shop', Icon: StorefrontOutlinedIcon },
  { label: 'Contact us', path: '/contact-us', Icon: ForumOutlinedIcon },
  { label: 'Return process', path: '/refund', Icon: AssignmentReturnOutlinedIcon },
  { label: 'Track Order', path: '/order/track', Icon: LocalShippingOutlinedIcon, reloadDocument: true },
];

const glassLink = 'inline-flex min-h-10 items-center justify-center gap-1.5 whitespace-nowrap rounded-full border bg-gradient-to-b px-1.5 text-[13px] font-bold leading-tight transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-950 lg:px-3 lg:text-sm xl:px-4';
const glassIdle = 'border-white/50 from-white/55 to-white/20 text-primary-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.45),0_2px_5px_rgba(102,41,0,0.18)] hover:from-white/80 hover:to-white/50';
const glassActive = 'border-white from-white to-primary-50 text-primary-900 shadow-[0_3px_8px_rgba(102,41,0,0.24)]';

const Navbar = ({ cartCount }) => {
  const navigate = useNavigate();
  const location = useLocation();

  const [isOpenCart, setIsOpenCart] = useState(false);
  const [isCategoryOpen, setIsCategoryOpen] = useState(false);
  const [isOpenSidebar, setIsOpenSidebar] = useState(false);

  const categoriesRef = useRef(null);

  const { data, isLoading } = useGeneralDataQuery();
  const { data: categories } = useGetCategoriesQuery();

  const logo = data?.generalData?.logo_url;
  const phone = data?.generalData?.phone;
  const siteName = data?.generalData?.site_name || 'Masemart';

  // Open cart drawer
  const openCart = () => {
    setIsCategoryOpen(false);
    setIsOpenSidebar(false);
    setIsOpenCart(true);
  };

  // Close cart drawer
  const closeCart = () => {
    setIsOpenCart(false);
  };

  const toggleCart = () => {
    if (isOpenCart) {
      closeCart();
    } else {
      openCart();
    }
  };

  // Close cart on page navigation
  useEffect(() => {
    setIsOpenCart(false);
    setIsCategoryOpen(false);
  }, [location.pathname, location.search]);

  // Escape key and page scroll management
  useEffect(() => {
    if (!isOpenCart) return;

    const handleKeyDown = (event) => {
      if (event.key === 'Escape') {
        closeCart();
      }
    };

    const previousOverflow = document.body.style.overflow;

    document.body.style.overflow = 'hidden';

    document.addEventListener('keydown', handleKeyDown);

    return () => {
      document.body.style.overflow = previousOverflow;
      document.removeEventListener('keydown', handleKeyDown);
    };
  }, [isOpenCart]);

  // Close categories when clicking outside
  useEffect(() => {
    if (!isCategoryOpen) return;

    const handleClickOutside = (event) => {
      if (
        categoriesRef.current &&
        !categoriesRef.current.contains(event.target)
      ) {
        setIsCategoryOpen(false);
      }
    };

    document.addEventListener(
      'mousedown',
      handleClickOutside
    );

    return () => {
      document.removeEventListener(
        'mousedown',
        handleClickOutside
      );
    };
  }, [isCategoryOpen]);

  // Search
  const searchHandler = (event) => {
    event.preventDefault();

    const search = new FormData(event.currentTarget)
      .get('search')
      ?.toString()
      .trim();

    if (!search) return;

    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
      event: 'search',
      event_id: `search_${Date.now()}`,
      search_term: search,
    });

    setIsOpenCart(false);

    navigate(
      `/product-search/${encodeURIComponent(search)}`
    );
  };

  const cartBadge = (
    <Badge
      badgeContent={cartCount}
      color="primary"
      max={99}
    >
      <ShoppingCartIcon />
    </Badge>
  );

  return (
    <>
      {isLoading ? (
        <NavbarSkeleton />
      ) : (
        <header className="sticky top-0 z-40 md:static">
          {/* ==========================================
              DESKTOP NAVBAR
          ========================================== */}

          <nav className="hidden md:block fixed top-0 left-0 right-0 z-50 border-b border-white/20 bg-white/85 backdrop-blur-xl shadow-lg">
            {/* Top Section */}
            <div className="flex items-center justify-between mx-auto container px-4 gap-5 py-3">
              {/* Logo */}
              <Link to="/" className="flex items-center">
                {logo ? (
                  <img
                    src={logo}
                    alt={`${siteName} Logo`}
                    className="w-52 lg:w-60 object-contain"
                  />
                ) : (
                  <Skeleton width={180} height={60} />
                )}
              </Link>

              {/* Search and Categories */}
              <div className="flex-1 min-w-0">
                <form
                  className="flex items-center justify-center mx-auto"
                  onSubmit={searchHandler}
                >
                  <label
                    htmlFor="desktop-search"
                    className="sr-only"
                  >
                    Search
                  </label>

                  <input
                    type="text"
                    id="desktop-search"
                    name="search"
                    className="xl:w-[600px] lg:w-[420px] w-full bg-white/90 backdrop-blur-lg border border-primary-100 text-secondary-900 text-sm rounded-2xl focus:ring-2 focus:ring-primary-400 focus:border-primary-400 p-3 shadow-md outline-none"
                    placeholder="Search your favorite products..."
                    required
                  />

                  <button
                    type="submit"
                    className="inline-flex items-center gap-2 py-3 px-5 ms-2 text-sm font-semibold text-white bg-gradient-to-r from-primary-500 to-primary-700 rounded-2xl shadow-lg hover:scale-105 transition duration-300"
                  >
                    <SearchIcon fontSize="small" />
                    <span>Search</span>
                  </button>
                </form>

                <div className="pt-3 mx-auto hidden lg:block">
                  <ul className="flex items-center justify-center gap-5 text-sm font-medium">
                    {categories?.data
                      ?.slice(0, 6)
                      ?.map((category) => (
                        <li key={category.id}>
                          <Link
                            to={`/product-category/${category.slug}`}
                            className="text-secondary-700 hover:text-primary-600 transition"
                          >
                            {category.name}
                          </Link>
                        </li>
                      ))}
                  </ul>
                </div>
              </div>

              {/* Contact Phone */}
              <div className="flex items-center justify-between rounded-2xl border border-primary-100 bg-white px-4 py-3 gap-3 shadow-md">
                <LocalPhoneIcon className="text-primary-500" />

                <div>
                  <p className="text-xs text-secondary-500">
                    Call us:
                  </p>

                  <a
                    href={`tel:${phone || ''}`}
                    className="text-sm font-bold text-secondary-950"
                  >
                    {phone}
                  </a>
                </div>
              </div>

              {/* Desktop Cart Button */}
              <button
                type="button"
                onClick={toggleCart}
                aria-label="Open shopping cart"
                aria-expanded={isOpenCart}
                aria-controls="masemart-cart-drawer"
                className="relative inline-flex items-center justify-center rounded-full bg-white p-3 shadow-md hover:shadow-xl hover:bg-primary-50 transition"
              >
                <span className="text-secondary-950">
                  {cartBadge}
                </span>
              </button>
            </div>

            {/* Bottom Navigation */}
            <div className="bg-gradient-to-r from-primary-500 via-primary-400 to-primary-600 py-2.5 shadow-md">
              <div className="container mx-auto grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center px-2">
                {/* Categories */}
                <div
                  className="relative justify-self-start"
                  ref={categoriesRef}
                >
                  <Button
                    onClick={() =>
                      setIsCategoryOpen((previous) => !previous)
                    }
                    onMouseEnter={() =>
                      setIsCategoryOpen(true)
                    }
                    variant="contained"
                    type="button"
                    sx={{
                      borderRadius: '14px',
                      fontWeight: 700,
                      px: { xs: 1.25, lg: 2 },
                      fontSize: { xs: '0.75rem', lg: '0.875rem' },
                      letterSpacing: 0,
                      textTransform: { xs: 'none', lg: 'uppercase' },
                      background: '#fff',
                      color: '#111827',
                      boxShadow:
                        '0 10px 25px rgba(0,0,0,.12)',
                      '&:hover': {
                        background: '#111827',
                        color: '#fff',
                      },
                    }}
                  >
                    <span>Categories</span>

                    <svg
                      className="ml-2 h-3 w-3"
                      xmlns="http://www.w3.org/2000/svg"
                      fill="none"
                      viewBox="0 0 10 6"
                    >
                      <path
                        stroke="currentColor"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth="2"
                        d="m1 1 4 4 4-4"
                      />
                    </svg>
                  </Button>

                  {isCategoryOpen && (
                    <div className="absolute left-0 top-[calc(100%+10px)] z-50 w-[280px]">
                      <CategoriesList />
                    </div>
                  )}
                </div>

                {/* Desktop Menu */}
                <ul className="col-start-2 flex items-center justify-center gap-1.5 lg:gap-2.5">
                  {desktopLinks.map(({ label, path, Icon, reloadDocument }) => (
                    <React.Fragment key={path}>
                      {label === 'Track Order' && (
                        <li>
                          <BrandingLogo settings={data?.generalData} className="classic-branding-logo classic-branding-logo-desktop" alt="Branding logo" />
                        </li>
                      )}
                    <li key={path}>
                      <NavLink
                        to={path}
                        reloadDocument={reloadDocument}
                        className={({ isActive }) => `${glassLink} ${isActive ? glassActive : glassIdle}`}
                      >
                        <Icon aria-hidden="true" sx={{ fontSize: 16 }} />
                        <span>{label}</span>
                      </NavLink>
                    </li>
                    </React.Fragment>
                  ))}
                </ul>
              </div>
            </div>
          </nav>

          {/* ==========================================
              MOBILE NAVBAR
          ========================================== */}

          <nav className="block md:hidden">
            <div className="bg-white border shadow-md">
              <div className="w-full flex items-center px-3 py-3 justify-between gap-3">
                {/* Mobile Logo */}
                <Link to="/" className="min-w-0">
                  {logo ? (
                    <img
                      src={logo}
                      alt={`${siteName} Logo`}
                      className="sm:w-52 w-40 object-contain"
                    />
                  ) : (
                    <Skeleton width={140} height={55} />
                  )}
                </Link>

                {/* Mobile Controls */}
                <div className="flex shrink-0 items-center gap-4">
                  <BrandingLogo settings={data?.generalData} className="classic-branding-logo classic-branding-logo-mobile" alt="Branding logo" />
                  <button
                    type="button"
                    onClick={toggleCart}
                    aria-label="Open shopping cart"
                    aria-expanded={isOpenCart}
                    aria-controls="masemart-cart-drawer"
                    className="relative rounded-full bg-primary-50 p-3 text-secondary-950"
                  >
                    {cartBadge}
                  </button>

                  <button
                    type="button"
                    onClick={() =>
                      setIsOpenSidebar(true)
                    }
                    className="rounded-xl bg-primary-500 p-2 text-white shadow-md"
                    aria-label="Open navigation menu"
                  >
                    <MenuIcon />
                  </button>
                </div>
              </div>

              {/* Mobile Search */}
              <div className="px-3 pb-3">
                <form
                  className="flex items-center max-w-sm mx-auto"
                  onSubmit={searchHandler}
                >
                  <label
                    htmlFor="mobile-search"
                    className="sr-only"
                  >
                    Search
                  </label>

                  <input
                    type="text"
                    id="mobile-search"
                    name="search"
                    className="bg-secondary-50 border border-secondary-300 text-secondary-900 text-sm rounded-xl focus:ring-primary-500 focus:border-primary-500 block w-full mx-auto p-3 outline-none"
                    placeholder="Search products..."
                    required
                  />

                  <button
                    type="submit"
                    className="p-3 ms-2 text-sm font-medium text-white bg-primary-500 rounded-xl border border-primary-700 hover:bg-primary-800"
                    aria-label="Search products"
                  >
                    <SearchIcon fontSize="small" />
                  </button>
                </form>
              </div>
            </div>

            {/* Mobile Bottom Navigation */}
            <div className="fixed bottom-0 left-0 right-0 mx-auto bg-white z-30 p-2 shadow-2xl border-t">
              <div className="flex items-center justify-center gap-2">
                <Link
                  to="/"
                  className="mx-auto text-center text-xs font-semibold"
                >
                  <HomeIcon />
                  <p>Home</p>
                </Link>

                <Link
                  to="/all-categories"
                  className="mx-auto text-center text-xs font-semibold"
                >
                  <WidgetsIcon />
                  <p>Categories</p>
                </Link>

                <Link
                  to="/shop"
                  className="mx-auto text-center text-xs font-semibold"
                >
                  <LocalMallIcon />
                  <p>Products</p>
                </Link>

                <a href="/order/track" className="mx-auto text-center text-xs font-semibold">
                  <LocalShippingOutlinedIcon />
                  <p>Track Order</p>
                </a>

                {/* Bottom Cart now opens drawer */}
                <button
                  type="button"
                  onClick={toggleCart}
                  aria-label="Open shopping cart"
                  aria-expanded={isOpenCart}
                  aria-controls="masemart-cart-drawer"
                  className="mx-auto text-center text-xs font-semibold"
                >
                  {cartBadge}
                  <p>Cart</p>
                </button>
              </div>
            </div>

            <MenuSidebar
              isOpen={isOpenSidebar}
              setIsOpen={setIsOpenSidebar}
            />
          </nav>
        </header>
      )}

      <FloatingCartButton count={cartCount} isOpen={isOpenCart} onOpen={openCart} />

      {/* ==========================================
          CART DRAWER BACKDROP
      ========================================== */}

      <div
        className={`fixed inset-0 z-[9998] bg-black/50 backdrop-blur-[2px] transition-opacity duration-300 ${isOpenCart
            ? 'visible opacity-100'
            : 'invisible pointer-events-none opacity-0'
          }`}
        onClick={closeCart}
        aria-hidden="true"
      />

      {/* ==========================================
          RIGHT SIDE CART DRAWER
      ========================================== */}

      <aside
        id="masemart-cart-drawer"
        role="dialog"
        aria-modal={isOpenCart ? 'true' : undefined}
        aria-label="Shopping cart"
        aria-hidden={!isOpenCart}
        inert={!isOpenCart}
        className={`fixed inset-y-0 right-0 z-[9999] flex h-[100dvh] w-full max-w-[430px] flex-col overflow-hidden bg-white shadow-2xl transition-transform duration-300 ease-in-out ${isOpenCart
            ? 'translate-x-0'
            : 'translate-x-full'
          }`}
      >
        {/* Drawer Header */}
        <div className="flex shrink-0 items-center justify-between border-b border-gray-100 bg-white px-5 py-4 shadow-sm">
          <div className="flex items-center gap-3">
            <div className="rounded-xl bg-primary-50 p-2 text-primary-600">
              <ShoppingCartIcon />
            </div>

            <div>
              <h2 className="text-lg font-extrabold text-secondary-950">
                My Shopping Cart
              </h2>

              <p className="text-xs text-secondary-500">
                {cartCount === undefined ? 'Cart' : `${cartCount} item${cartCount !== 1 ? 's' : ''}`}
              </p>
            </div>
          </div>

          <button
            type="button"
            onClick={closeCart}
            className="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-700 transition hover:bg-red-50 hover:text-red-600"
            aria-label="Close cart"
          >
            <CloseIcon />
          </button>
        </div>

        {/* Existing Cart Component */}
        <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-3">
          {isOpenCart && (
            <CartDropdown
              isOpen={isOpenCart}
              setIsOpen={setIsOpenCart}
            />
          )}
        </div>

        {/* Drawer Footer */}
        <div className="shrink-0 border-t border-gray-100 bg-white px-4 py-4">
          <button
            type="button"
            onClick={closeCart}
            className="flex w-full items-center justify-center gap-2 rounded-xl border border-gray-200 py-3 text-sm font-bold text-gray-700 transition hover:bg-gray-50"
          >
            <ArrowBackIcon fontSize="small" />
            Continue Shopping
          </button>
        </div>
      </aside>
    </>
  );
};

export default Navbar;

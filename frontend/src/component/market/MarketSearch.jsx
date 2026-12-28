import { useEffect, useId, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import SearchIcon from '@mui/icons-material/Search';
import CloseIcon from '@mui/icons-material/Close';
import ImageOutlinedIcon from '@mui/icons-material/ImageOutlined';
import { useGetProductsSearchByNameQuery } from '../../redux/features/api';

const priceFormat = new Intl.NumberFormat('en-BD', { maximumFractionDigits: 2 });
const productUrl = ({ is_variable, slug }) =>
  `/${Number(is_variable) === 1 ? 'variable-details' : 'product-details'}/${encodeURIComponent(slug)}`;

export default function MarketSearch({ mobileOpen, onMobileClose }) {
  const [text, setText] = useState('');
  const [lookup, setLookup] = useState('');
  const [open, setOpen] = useState(false);
  const [selected, setSelected] = useState(-1);
  const form = useRef(null);
  const input = useRef(null);
  const listId = useId();
  const navigate = useNavigate();
  const term = text.trim();
  const expanded = open && term.length >= 2;
  const ready = expanded && term === lookup;
  const { currentData, error, isFetching } = useGetProductsSearchByNameQuery(encodeURIComponent(lookup), { skip: !ready });
  const products = ready ? (currentData?.data ?? []).filter((product) => product.slug).slice(0, 12) : [];
  const selectedId = products[selected] ? `${listId}-${selected}` : undefined;

  useEffect(() => {
    const timer = setTimeout(() => setLookup(term), 260);
    return () => clearTimeout(timer);
  }, [term]);

  useEffect(() => {
    if (mobileOpen) {
      form.current?.scrollIntoView({ block: 'nearest' });
      input.current?.focus({ preventScroll: true });
    }
  }, [mobileOpen]);

  useEffect(() => {
    if (!open) return;
    function outside(event) {
      if (form.current && !form.current.contains(event.target)) {
        setOpen(false);
        setSelected(-1);
      }
    }
    document.addEventListener('pointerdown', outside);
    return () => document.removeEventListener('pointerdown', outside);
  }, [open]);

  useEffect(() => {
    if (selectedId) document.getElementById(selectedId)?.scrollIntoView({ block: 'nearest' });
  }, [selectedId]);

  function trackSearch() {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event: 'search', event_id: `search_${Date.now()}`, search_term: term });
  }

  function submit(event) {
    event.preventDefault();
    if (!term) return;
    trackSearch();
    navigate(`/product-search/${encodeURIComponent(term)}`);
  }

  function onInputKeyDown(event) {
    if (event.nativeEvent.isComposing) return;
    if (event.key === 'Escape' && expanded) {
      event.preventDefault();
      setOpen(false);
      setSelected(-1);
    } else if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && term.length >= 2) {
      event.preventDefault();
      setOpen(true);
      if (!products.length) return;
      setSelected((index) => event.key === 'ArrowDown'
        ? (index + 1) % products.length
        : (index <= 0 ? products.length - 1 : index - 1));
    } else if (event.key === 'Enter' && expanded && products[selected]) {
      event.preventDefault();
      trackSearch();
      navigate(productUrl(products[selected]));
    }
  }

  const message = !ready || isFetching ? 'Searching products…'
    : error && error.status !== 404 ? 'Suggestions are unavailable. Press Enter to search.'
    : 'No matching products found.';

  return (
    <form ref={form} className={`market-search${mobileOpen ? ' market-search-mobile-open' : ''}`} role="search" onSubmit={submit} onBlur={(event) => {
      if (event.relatedTarget && !event.currentTarget.contains(event.relatedTarget)) {
        setOpen(false);
        setSelected(-1);
      }
    }}>
      <input ref={input} type="search" name="search" role="combobox" aria-label="Search products"
        aria-autocomplete="list" aria-expanded={expanded} aria-controls={expanded ? listId : undefined}
        aria-activedescendant={expanded ? selectedId : undefined} autoComplete="off"
        placeholder="Search products…" value={text} onFocus={() => setOpen(true)}
        onChange={(event) => { setText(event.target.value); setOpen(true); setSelected(-1); }} onKeyDown={onInputKeyDown} />
      <button type="submit" aria-label="Search"><SearchIcon /></button>
      {mobileOpen && <button type="button" className="market-search-close" aria-label="Close search" onClick={() => { setOpen(false); setSelected(-1); onMobileClose(); }}><CloseIcon /></button>}
      {expanded && <div className="market-search-panel">
        <div id={listId} role="listbox" aria-label="Matching products" aria-busy={!ready || isFetching}>
          {products.map((product, index) => {
            const price = Number(product.discount_price) > 0 ? product.discount_price : product.regular_price;

            return <Link key={product.id ?? product.slug} id={`${listId}-${index}`} to={productUrl(product)}
              className="market-search-option" role="option" tabIndex={-1} aria-selected={index === selected} onClick={trackSearch}>
              <span className="market-search-thumb">
                {product.imageUrl ? <img src={product.imageUrl} alt="" /> : <ImageOutlinedIcon aria-hidden="true" />}
              </span>
              <span className="market-search-details">
                <span>{product.name}</span>
                {price != null && <strong>৳{priceFormat.format(price)}</strong>}
              </span>
            </Link>;
          })}
        </div>
        {!products.length && <p className="market-search-message" role="status">{message}</p>}
      </div>}
    </form>
  );
}

import { useEffect, useRef } from 'react';
import KeyboardArrowUpIcon from '@mui/icons-material/KeyboardArrowUp';
import { bindBackToTop } from '../../../../backend/public/js/storefront-back-to-top.js';
import '../../../../backend/public/css/storefront-back-to-top.css';

export default function BackToTop({ topRef }) {
  const buttonRef = useRef(null);

  useEffect(() => bindBackToTop(buttonRef.current, topRef.current), [topRef]);

  return (
    <button ref={buttonRef} type="button" className="storefront-back-to-top" aria-label="Go to top" title="Go to top" hidden>
      <KeyboardArrowUpIcon aria-hidden="true" />
    </button>
  );
}

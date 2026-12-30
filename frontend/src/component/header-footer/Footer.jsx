import {
  FaFacebook,
  FaInstagram,
  FaTwitter,
  FaYoutube,
  FaMapMarkerAlt,
  FaPhoneAlt,
  FaEnvelope,
} from 'react-icons/fa';

import { Link } from 'react-router-dom';
import { useGeneralDataQuery } from '../../redux/features/api';

const Footer = ({ market = false }) => {
  const { data } = useGeneralDataQuery();
  const general = data?.generalData;
  const siteName = general?.site_name || 'Masemart';

  return (
    <footer className={market ? 'market-footer mt-10 text-white' : 'mt-10 bg-gradient-to-br from-secondary-950 via-secondary-900 to-primary-950 text-white'}>
      <div className="mx-auto max-w-screen-2xl px-4 py-10 lg:px-8">
        <div className="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-4">
          {/* Logo */}
          <div>
            <Link
              to="/"
              className="inline-flex items-center rounded-2xl bg-white px-5 py-3 shadow-lg"
            >
              <img
                src={general?.logo_url}
                alt={`${siteName} Logo`}
                className="w-36 object-contain"
              />
            </Link>

            {general?.branding_logo_enabled && general?.branding_logo_url && (
              <Link to="/" className="storefront-branding-footer-logo" aria-label={siteName + ' branding logo'}>
                <img src={general.branding_logo_url} alt={siteName + ' branding logo'} />
              </Link>
            )}

            <p className="mt-4 text-sm leading-6 text-white/70">
              {siteName} brings quality products, secure shopping and fast delivery for customers across Bangladesh.
            </p>

            <div className="mt-4 flex items-center gap-2">
              {[
                { icon: <FaFacebook />, link: general?.facebook },
                { icon: <FaTwitter />, link: general?.twitter },
                { icon: <FaInstagram />, link: general?.instagram },
                { icon: <FaYoutube />, link: general?.youtube },
              ].map((item, i) => (
                <a
                  key={i}
                  href={item.link}
                  target="_blank"
                  rel="noreferrer"
                  className="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 transition hover:bg-primary-500"
                >
                  {item.icon}
                </a>
              ))}
            </div>
          </div>

          {/* Company */}
          <div>
            <h2 className="text-base font-bold">Company</h2>

            <ul className="mt-4 space-y-2 text-sm text-white/70">
              <li>
                <Link to="/about-us" className="hover:text-primary-300">
                  About Us
                </Link>
              </li>

              <li>
                <Link to="/contact-us" className="hover:text-primary-300">
                  Contact Us
                </Link>
              </li>

              <li>
                <Link to="/shop" className="hover:text-primary-300">
                  Shop
                </Link>
              </li>

              <li>
                <Link to="/all-categories" className="hover:text-primary-300">
                  Categories
                </Link>
              </li>
            </ul>
          </div>

          {/* Policies */}
          <div>
            <h2 className="text-base font-bold">Policies</h2>

            <ul className="mt-4 space-y-2 text-sm text-white/70">
              <li>
                <Link to="/privacy" className="hover:text-primary-300">
                  Privacy Policy
                </Link>
              </li>

              <li>
                <Link
                  to="/terms-condition"
                  className="hover:text-primary-300"
                >
                  Terms & Conditions
                </Link>
              </li>

              <li>
                <Link to="/refund" className="hover:text-primary-300">
                  Refund Policy
                </Link>
              </li>

              <li>
                <Link to="/payment" className="hover:text-primary-300">
                  Payment Policy
                </Link>
              </li>
            </ul>
          </div>

          {/* Contact */}
          <div>
            <h2 className="text-base font-bold">Contact</h2>

            <div className="mt-4 space-y-4 text-sm text-white/70">
              <div className="flex items-start gap-3">
                <FaMapMarkerAlt className="mt-1 text-primary-300" />
                <p>{general?.address}</p>
              </div>

              <div className="flex items-center gap-3">
                <FaPhoneAlt className="text-primary-300" />

                <a
                  href={`tel:${general?.phone}`}
                  className="hover:text-primary-300"
                >
                  {general?.phone}
                </a>
              </div>

              <div className="flex items-center gap-3">
                <FaEnvelope className="text-primary-300" />

                <a
                  href={`mailto:${general?.email}`}
                  className="hover:text-primary-300"
                >
                  {general?.email}
                </a>
              </div>
            </div>
          </div>
        </div>

        {/* Bottom */}
        <div className="mt-8 border-t border-white/10 pt-5">
          <div className="flex flex-col items-center justify-between gap-4 text-center text-sm text-white/60 lg:flex-row">
            <p>
              © {new Date().getFullYear()} {siteName}™. All rights reserved.
            </p>

            <div className="text-center">
              <p>
                Developed by{' '}
                <a
                  href="https://www.webcare-it.com/team/5"
                  target="_blank"
                  rel="noreferrer"
                  className="font-semibold text-white hover:text-primary-300"
                >
                  Mahmud Al Hasan (Shakib)
                </a>
              </p>

              <p className="mt-1 text-xs text-white/50">
                General Manager & System Engineer
              </p>
              <p className="text-xs font-medium tracking-wide text-primary-300">
                Webcare-IT
              </p>
            </div>

            <div className="flex flex-wrap items-center justify-center gap-2">
              <img
                src={`${import.meta.env.BASE_URL}images/bkash.png`}
                alt="bKash"
                className="h-7 rounded bg-white px-2 py-1"
              />

              <img

                src={`${import.meta.env.BASE_URL}images/nagad.png`}
                alt="Nagad"
                className="h-7 rounded bg-white px-2 py-1"
              />

              <img
                src={`${import.meta.env.BASE_URL}images/visa-card.png`}
                alt="Visa"
                className="h-7 rounded bg-white px-2 py-1"
              />

              <img
                src={`${import.meta.env.BASE_URL}images/master-card.webp`}
                alt="Mastercard"
                className="h-7 rounded bg-white px-2 py-1"
              />
            </div>
          </div>
        </div>
      </div>
    </footer>
  );
};

export default Footer;

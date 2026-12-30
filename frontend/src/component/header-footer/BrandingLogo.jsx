export default function BrandingLogo({ settings, className = '', alt = 'Branding logo' }) {
  const brandingLogo = settings?.branding_logo_enabled && settings?.branding_logo_url;

  if (!brandingLogo) {
    return null;
  }

  return (
    <span className={'storefront-branding-logo ' + className}>
      <img src={brandingLogo} alt={alt} />
    </span>
  );
}

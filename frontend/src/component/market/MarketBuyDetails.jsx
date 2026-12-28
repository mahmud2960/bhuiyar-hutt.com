import CallOutlinedIcon from '@mui/icons-material/CallOutlined';
import WhatsAppIcon from '@mui/icons-material/WhatsApp';

const money = new Intl.NumberFormat('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function MarketDetailPrice({ price, regular }) {
  const current = Number(price) || 0;
  const previous = Number(regular) || 0;
  const savings = current > 0 && previous > current ? Math.round((1 - current / previous) * 100) : 0;

  return (
    <div className="market-detail-price">
      <strong>৳{money.format(current)}</strong>
      {savings > 0 && <><del>৳{money.format(previous)}</del><span>Save {savings}%</span></>}
    </div>
  );
}

export function MarketOrderContact({ phone, productName, siteName = 'Masemart' }) {
  const telephone = String(phone ?? '').replace(/[^\d+]/g, '');
  const whatsapp = `https://wa.me/8801754177162?text=${encodeURIComponent(`Hi ${siteName}, I'm interested in ${productName}.`)}`;

  return (
    <div className="market-detail-contact">
      <a href={whatsapp} target="_blank" rel="noopener noreferrer"><WhatsAppIcon /> Order on WhatsApp</a>
      {telephone && <a href={`tel:${telephone}`}><CallOutlinedIcon /> Call for Order</a>}
    </div>
  );
}

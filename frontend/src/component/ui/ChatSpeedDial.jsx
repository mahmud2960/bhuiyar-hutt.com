import SpeedDial from '@mui/material/SpeedDial';
import SpeedDialIcon from '@mui/material/SpeedDialIcon';
import SpeedDialAction from '@mui/material/SpeedDialAction';
import { FaFacebookMessenger } from 'react-icons/fa';
import WhatsAppIcon from '@mui/icons-material/WhatsApp';
import LocalPhoneIcon from '@mui/icons-material/LocalPhone';
import { Link } from 'react-router-dom';
import { useGeneralDataQuery } from '../../redux/features/api';

const ChatSpeedDial = () => {
  const { data } = useGeneralDataQuery();
  const siteName = data?.generalData?.site_name || 'Masemart';
  const actions = [
    {
      icon: <LocalPhoneIcon />,
      name: 'phone',
      href: `tel: ${data?.generalData?.phone}`,
    },
    {
      icon: <WhatsAppIcon color="success" />,
      name: 'Whatsapp',
      href: 'https://wa.me/8801754177162',
    },
    {
      icon: <FaFacebookMessenger className="w-6 h-6 text-blue-500" />,
      name: 'Messenger',
      href: 'https://m.me/masemart.masemart',
    },
  ];
  return (
    <SpeedDial
      ariaLabel={`Contact ${siteName}`}
      className="storefront-chat-menu"
      direction="left"
      icon={<SpeedDialIcon color="primary" />}
    >
      {actions.map((action) => (
        <SpeedDialAction
          key={action.name}
          tooltipTitle={action.name}
          icon={
            <Link to={action.href} style={{ color: 'inherit' }}>
              {action.icon}
            </Link>
          }
        />
      ))}
    </SpeedDial>
  );
};

export default ChatSpeedDial;

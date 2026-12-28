import React from 'react';
import CurrencyExchangeIcon from '@mui/icons-material/CurrencyExchange';
import DeliveryDiningIcon from '@mui/icons-material/DeliveryDining';
import PaymentsIcon from '@mui/icons-material/Payments';
import VerifiedIcon from '@mui/icons-material/Verified';
import LocalShippingIcon from '@mui/icons-material/LocalShipping';
import { Swiper, SwiperSlide } from 'swiper/react';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import { Autoplay, Navigation, Pagination } from 'swiper/modules';
import { useGeneralDataQuery, useGetSlidersQuery } from '../../redux/features/api';
import BannerSkeleton from '../Skeleton/BannerSkeleton';

const trustItems = [
  { icon: <CurrencyExchangeIcon />, title: 'Best Price', text: 'Premium products at fair prices.' },
  { icon: <DeliveryDiningIcon />, title: 'Fast Delivery', text: 'Quick delivery across Bangladesh.' },
  { icon: <PaymentsIcon />, title: 'Safe Payment', text: 'Secure and trusted payment system.' },
  { icon: <VerifiedIcon />, title: 'Authentic Product', text: '100% genuine product guarantee.' },
  { icon: <LocalShippingIcon />, title: 'Cash On Delivery', text: 'Easy nationwide COD service.' },
];

const Banner = () => {
  const { data, isLoading } = useGetSlidersQuery();
  const { data: generalData } = useGeneralDataQuery();
  const siteName = generalData?.generalData?.site_name || 'Masemart';

  return (
    <div>
      {isLoading ? (
        <BannerSkeleton />
      ) : (
        <>
          <div className="overflow-hidden rounded-2xl shadow-xl">
            <Swiper
              navigation={true}
              pagination={{ clickable: true }}
              autoplay={{
                delay: 3000,
                disableOnInteraction: false,
              }}
              modules={[Navigation, Pagination, Autoplay]}
              className="mySwiper"
            >
              {data?.data?.map((slider, index) => (
                <SwiperSlide key={index}>
                  <img
                    src={slider?.imageUrl}
                    alt={`${siteName} banner`}
                    className="h-auto w-full rounded-2xl object-cover"
                  />
                </SwiperSlide>
              ))}
            </Swiper>
          </div>

          <div className="hidden lg:block">
            <div className="my-6 grid grid-cols-5 gap-4">
              {trustItems.map((item, index) => (
                <div
                  key={index}
                  className="rounded-2xl border border-primary-100 bg-white p-5 text-center shadow-md transition duration-300 hover:-translate-y-1 hover:shadow-xl"
                >
                  <div className="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-500 text-white shadow-md">
                    {item.icon}
                  </div>

                  <h4 className="text-sm font-bold text-secondary-950">
                    {item.title}
                  </h4>

                  <p className="mt-1 text-xs text-secondary-500">
                    {item.text}
                  </p>
                </div>
              ))}
            </div>
          </div>
        </>
      )}
    </div>
  );
};

export default Banner;

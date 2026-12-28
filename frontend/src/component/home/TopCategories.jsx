import { Swiper, SwiperSlide } from 'swiper/react';
import { Autoplay, Navigation } from 'swiper/modules';
import './categories.css';
import 'swiper/css';
import 'swiper/css/navigation';
import { Link } from 'react-router-dom';
import { useGetCategoriesQuery } from '../../redux/features/api';
import TopCategoriesSkeleton from '../Skeleton/TopCategoriesSkeleton';

const TopCategories = () => {
  const { data, isLoading } = useGetCategoriesQuery();

  if (isLoading) {
    return <TopCategoriesSkeleton />;
  }

  if (!data?.data?.length) {
    return null;
  }

  return (
    <section className="my-10 lg:my-16">
      <div className="mb-8 text-center">
        <div className="mb-3 inline-block rounded-full bg-primary-50 px-5 py-2 text-xs font-bold uppercase tracking-wider text-primary-600">
          Shop By Category
        </div>

        <h3 className="text-2xl font-bold uppercase text-secondary-950 lg:text-4xl">
          Top Categories
        </h3>

        <p className="mx-auto mt-3 max-w-xl text-sm text-secondary-500 lg:text-base">
          Browse your favorite categories and find the best products quickly.
        </p>
      </div>

      <div className="rounded-3xl bg-white p-4 shadow-lg lg:p-6">
        <Swiper
          slidesPerView={2}
          spaceBetween={12}
          loop={true}
          autoplay={{
            delay: 3000,
            disableOnInteraction: false,
          }}
          breakpoints={{
            480: {
              slidesPerView: 2,
              spaceBetween: 12,
            },
            640: {
              slidesPerView: 2,
              spaceBetween: 14,
            },
            768: {
              slidesPerView: 3,
              spaceBetween: 16,
            },
            1024: {
              slidesPerView: 4,
              spaceBetween: 18,
            },
            1280: {
              slidesPerView: 5,
              spaceBetween: 20,
            },
            1536: {
              slidesPerView: 6,
              spaceBetween: 20,
            },
          }}
          navigation={true}
          modules={[Navigation, Autoplay]}
          className="mySwiper"
        >
          {data?.data?.map((c, index) => (
            <SwiperSlide key={index}>
              <Link to={`/product-category/${c?.slug}`} className="block">
                <div className="group relative my-2 overflow-hidden rounded-3xl border border-primary-50 bg-gradient-to-b from-primary-50 to-white p-4 text-center shadow-md transition duration-300 hover:-translate-y-2 hover:shadow-2xl">
                  <div className="absolute -right-10 -top-10 h-24 w-24 rounded-full bg-primary-200 opacity-40 transition group-hover:scale-125"></div>

                  <div className="relative mx-auto mb-4 flex h-32 w-32 items-center justify-center overflow-hidden rounded-3xl bg-white shadow-md lg:h-36 lg:w-36">
                    <img
                      src={
                        c?.imageUrl ||
                        `${import.meta.env.BASE_URL}images/all-products.png`
                      }
                      alt={c?.name}
                      className="h-full w-full object-cover transition duration-500 group-hover:scale-110"
                    />
                  </div>

                  <h3 className="relative line-clamp-2 min-h-[48px] text-base font-bold text-secondary-950 transition group-hover:text-primary-600 lg:text-lg">
                    {c?.name}
                  </h3>

                  <div className="relative mt-3 inline-block rounded-full bg-primary-500 px-4 py-2 text-xs font-bold text-white transition group-hover:bg-secondary-950">
                    Explore Now
                  </div>
                </div>
              </Link>
            </SwiperSlide>
          ))}
        </Swiper>
      </div>
    </section>
  );
};

export default TopCategories;

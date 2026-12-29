import { useEffect } from 'react';
import { useOutletContext } from 'react-router-dom';
import Banner from '../component/home/Banner';
import NewArrivalProducts from '../component/home/NewArrivalProducts';
import HotProducts from '../component/home/HotProducts';
import DiscountProducts from '../component/home/DiscountProducts';
import TopCategories from '../component/home/TopCategories';
import Title from '../component/helmet/Title';
import { useGetTypeProductsQuery } from '../redux/features/api';
import RegularProducts from '../component/home/RegularProducts';
import MarketHome from '../component/market/MarketHome';
import DesignFourHome from '../component/design-four/DesignFourHome';

const Home = () => {
  const { isMarket, isDesignThree, isDesignFour, siteName = 'Masemart' } = useOutletContext() ?? {};
  useEffect(() => {
    window.scrollTo(0, 0);
  }, []);

  const { data, isLoading } = useGetTypeProductsQuery(undefined, { skip: isDesignFour });

  const hotProducts = data?.data?.hotProducts;
  const discountProducts = data?.data?.discountProducts;
  const regularProducts = data?.data?.regularProducts;
  const newProducts = data?.data?.newProducts;

  if (isDesignFour) {
    return <DesignFourHome siteName={siteName} />;
  }

  if (isMarket) {
    return <div className={isDesignThree ? 'design-three-home' : ''}><MarketHome groups={data?.data} isLoading={isLoading} designThree={isDesignThree} /></div>;
  }

  return (
    <div>
      <Title title="Home" content={`This is the home page of ${siteName}`} />
      <Banner />
      <TopCategories />
      <HotProducts products={hotProducts} isLoading={isLoading} />
      <DiscountProducts products={discountProducts} isLoading={isLoading} />
      <NewArrivalProducts products={newProducts} isLoading={isLoading} />
      <RegularProducts products={regularProducts} isLoading={isLoading} />
    </div>
  );
};

export default Home;

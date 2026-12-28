import React from 'react';
import Products from '../Products';
import HomeProductsSkeleton from '../Skeleton/HomeProductsSkeleton';

const HotProducts = ({ products, isLoading }) => {
  return (
    <>
      {isLoading && <HomeProductsSkeleton />}

      {products?.data?.length > 0 && (
        <section id="products" className="my-10 lg:my-16">
          <div className="mb-8 text-center">
            <div className="mb-3 inline-block rounded-full bg-primary-50 px-5 py-2 text-xs font-bold uppercase tracking-wider text-primary-600">
              Trending Now
            </div>

            <h3 className="text-2xl font-bold uppercase text-secondary-950 lg:text-4xl">
              Hot Products
            </h3>

            <p className="mx-auto mt-3 max-w-xl text-sm text-secondary-500 lg:text-base">
              Discover the most popular products customers are loving right now.
            </p>
          </div>

          <div className="rounded-3xl bg-gradient-to-b from-primary-50 to-white p-4 shadow-sm lg:p-6">
            <Products products={products} />
          </div>
        </section>
      )}
    </>
  );
};

export default HotProducts;
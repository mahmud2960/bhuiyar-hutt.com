
import { useEffect, useRef, useState } from 'react';
import { Link, useOutletContext, useParams } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import DOMPurify from 'dompurify';
import { getApiErrorMessage } from '../../utils/apiError';
import ImageGallery from 'react-image-gallery';
import 'react-image-gallery/styles/css/image-gallery.css';

import {
  Box,
  Paper,
  Rating,
  Tab,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableRow,
  Tabs,
  Typography,
} from '@mui/material';

import TaskAltIcon from '@mui/icons-material/TaskAlt';
import CurrencyExchangeIcon from '@mui/icons-material/CurrencyExchange';
import DeliveryDiningIcon from '@mui/icons-material/DeliveryDining';
import PaymentsIcon from '@mui/icons-material/Payments';
import VerifiedIcon from '@mui/icons-material/Verified';
import CancelIcon from '@mui/icons-material/Cancel';
import StarIcon from '@mui/icons-material/Star';

import QuickOrder from '../../component/quickOrder';
import { MarketDetailPrice, MarketOrderContact } from '../../component/market/MarketBuyDetails';
import NittozVariantOptions from '../../component/ui/NittozVariantOptions';
import QuantityStepper from '../../component/ui/QuantityStepper';
import DetailsSkeleton from '../../component/Skeleton/DetailsSkeleton';
import BreadCrumbs from '../../component/BreadCrumbs';
import Reviews from '../../component/Reviews';
import RelatedProducts from '../../component/RelatedProducts';
import Title from '../../component/helmet/Title';
import Loader from '../../component/ui/Loader';

import {
  useAddToCartMutation,
  useGeneralDataQuery,
  useGetSpecificProductQuery,
} from '../../redux/features/api';

import toast from 'react-hot-toast';

const breadcrumbs = [
  <Link key="1" className="text-primary-500" to="/">
    Home
  </Link>,
  <Typography key="2" color="text.primary">
    Shop
  </Typography>,
];

const ProductDetails = () => {
  const { slug } = useParams();
  const { isMarket, isDesignThree, marketProductActions = 'cart' } = useOutletContext() ?? {};
  const showCartAction = !isMarket || marketProductActions !== 'order';
  const showOrderAction = !isMarket || marketProductActions !== 'cart';
  const selectionFormRef = useRef(null);

  const [thumbnailPosition, setThumbnailPosition] =
    useState('left');

  const [activeTab, setActiveTab] = useState(0);
  const [selection, setSelection] = useState(null);

  const {
    register,
    handleSubmit,
    watch,
    reset,
  } = useForm();

  const selectedColor = watch('colors');
  const selectedSize = watch('sizes');

  const { data, isLoading, isError } =
    useGetSpecificProductQuery(slug);

  const { data: generalData } = useGeneralDataQuery();

  const [addToCart, { isLoading: addCartLoading }] =
    useAddToCartMutation();

  const product = data?.data?.product;
  const relatedProducts = data?.data?.related || [];

  const productId = product?.id;

  const nittozPrices = product?.nittoz_variant_prices;
  const variantPrice = nittozPrices?.[selectedSize] ?? null;
  const regularPrice = variantPrice === null ? Number(product?.regular_price) : undefined;
  const price = Number(variantPrice ?? (product?.discount_price || product?.regular_price || 0));

  const description = DOMPurify.sanitize(
    product?.long_description || ''
  );

  const policy = DOMPurify.sanitize(
    product?.policy || ''
  );

  const images =
    product?.product_images?.length > 0
      ? product.product_images.map((image) => ({
        original: image.imageUrl,
        thumbnail: image.imageUrl,
      }))
      : product?.imageUrl
        ? [
          {
            original: product.imageUrl,
            thumbnail: product.imageUrl,
          },
        ]
        : [];

  const availableColors =
    product?.colors?.filter((item) => item?.color) || [];

  const availableSizes =
    product?.sizes?.filter((item) => item?.size) || [];

  const hasStock = Number(product?.qty) > 0;
  const quantity = Math.max(1, Math.min(selection?.slug === slug ? selection.quantity : 1, Number(product?.qty) || 1));

  // Responsive product gallery
  useEffect(() => {
    window.scrollTo(0, 0);

    const updatePosition = () => {
      setThumbnailPosition(
        (window.innerWidth >= 768) === Boolean(isMarket) ? 'left' : 'bottom'
      );
    };

    updatePosition();

    window.addEventListener('resize', updatePosition);

    return () => {
      window.removeEventListener('resize', updatePosition);
    };
  }, [slug, isMarket]);

  // Product view analytics
  useEffect(() => {
    if (!product?.id) return;

    window.dataLayer = window.dataLayer || [];

    window.dataLayer.push({ ecommerce: null });

    window.dataLayer.push({
      event: 'view_item',
      ecommerce: {
        currency: 'BDT',
        value: price,
        items: [
          {
            item_name: product.name,
            item_id: product.id,
            price,
            item_category: product?.category?.name || 'Unknown',
            quantity: 1,
          },
        ],
      },
    });
  }, [product?.id, product?.name, product?.category?.name, price]);

  // Validate selected product variants
  const validateVariants = () => {
    if (availableColors.length > 0 && !selectedColor) {
      toast.error('Please select a color');
      return false;
    }

    if (availableSizes.length > 0 && !selectedSize) {
      toast.error('Please select a size');
      return false;
    }

    return true;
  };

  // Add to Cart
  const onSubmit = async () => {
    if (!productId) {
      toast.error('Product not found');
      return;
    }

    if (!hasStock) {
      toast.error('This product is out of stock');
      return;
    }

    if (!validateVariants()) return;

    const payload = {
      qty: quantity,
      color: selectedColor || null,
      size: selectedSize || null,
    };

    try {
      const response = await addToCart({
        id: productId,
        data: payload,
      }).unwrap();

      if (!response?.success) {
        throw new Error(
          response?.message || 'Failed to add product'
        );
      }

      toast.success(
        response?.message ||
        'Product added to cart successfully'
      );

      // Track only successful cart additions
      window.dataLayer = window.dataLayer || [];

      window.dataLayer.push({ ecommerce: null });

      window.dataLayer.push({
        event: 'add_to_cart',
        ecommerce: {
          currency: 'BDT',
          value: Number(response?.data?.price ?? price) * quantity,
          items: [
            {
              item_name: product.name,
              item_id: product.id,
              price: Number(response?.data?.price ?? price),
              item_category:
                product?.category?.name || 'Unknown',
              item_variant:
                [selectedColor, selectedSize]
                  .filter(Boolean)
                  .join(' / ') || '',
              quantity,
            },
          ],
        },
      });

      reset();
    } catch (error) {
      console.error('Add to cart error:', error);

      toast.error(
        getApiErrorMessage(error, 'Failed to add product to cart')
      );
    }
  };

  const quickData = {
    qty: quantity,
    color: selectedColor || null,
    size: selectedSize || null,
  };

  const handleTabChange = (event, newValue) => {
    setActiveTab(newValue);
  };

  const trustFeatures = [
    {
      title: 'Money Back Guarantee',
      description: 'We offer competitive prices.',
      icon: CurrencyExchangeIcon,
    },
    {
      title: 'Fast Delivery',
      description: 'Faster delivery on selected items.',
      icon: DeliveryDiningIcon,
    },
    {
      title: 'Safe Payments',
      description: 'Safe payment methods.',
      icon: PaymentsIcon,
    },
    {
      title: '100% Authentic Products',
      description: 'We provide authentic products.',
      icon: VerifiedIcon,
    },
  ];

  if (isLoading) {
    return <DetailsSkeleton />;
  }

  if (isError || !product) {
    return (
      <div className="container mx-auto min-h-[400px] flex flex-col items-center justify-center gap-4">
        <h2 className="text-2xl font-bold">
          Product not found
        </h2>

        <Link
          to="/shop"
          className="rounded-xl bg-primary-500 px-6 py-3 text-white"
        >
          Back to Shop
        </Link>
      </div>
    );
  }

  return (
    <div className={isMarket ? 'market-detail' : 'overflow-x-hidden'}>
      <Title
        title={product?.name || slug}
        content={`Details of ${product?.name || slug}`}
      />

      <section
        className={isDesignThree ? 'd3-product-section' : 'container mx-auto px-2 my-6'}
        id="product-section"
      >
        {!isDesignThree && <div className="my-5 hidden md:block">
          <BreadCrumbs breadcrumbs={breadcrumbs} />
        </div>}

        <div className={isMarket ? 'market-detail-card' : 'md:flex mx-auto justify-between items-start gap-4 xl:gap-8'}>
          {/* Product Gallery */}
          <div className={isMarket ? 'market-detail-gallery' : 'w-full md:w-1/2 mx-auto'}>
            {images.length > 0 && (
              <ImageGallery
                items={images}
                autoPlay={!isMarket}
                showPlayButton={false}
                lazyLoad
                thumbnailPosition={thumbnailPosition}
              />
            )}
          </div>

          {/* Product Information */}
          <div className={isMarket ? 'market-detail-info' : 'w-full md:w-1/2 mx-auto text-center lg:text-left'}>
            <h2 className={isMarket ? 'market-detail-title' : 'text-xl lg:text-2xl font-semibold text-center lg:text-left'}>
              {product.name}
            </h2>

            {/* Price */}
            {isMarket ? <MarketDetailPrice price={price} regular={regularPrice} /> : <div className="my-4 font-medium">
              {variantPrice === null && Number(product.discount_price) > 0 ? (
                <div className="flex justify-center md:justify-start items-center gap-2">
                  <p className="font-semibold text-primary-500 text-xl lg:text-3xl">
                    TK {product.discount_price}
                  </p>

                  <p className="font-normal text-secondary-500 line-through">
                    TK {product.regular_price}
                  </p>
                </div>
              ) : (
                <p className="text-primary-500 text-xl lg:text-3xl">
                  TK {price}
                </p>
              )}
            </div>}

            {product.product_code && (
              <p className="mb-2">
                Product Code: {product.product_code}
              </p>
            )}

            {/* Stock Status */}
            <div className="mb-2">
              {hasStock ? (
                <p className="text-green-600">
                  <TaskAltIcon /> Available in Stock
                </p>
              ) : (
                <p className="text-red-600">
                  <CancelIcon /> Stock Out
                </p>
              )}
            </div>

            <Rating
              name="product-rating"
              value={Number(product.rating) || 0}
              readOnly
              size="medium"
              precision={0.5}
              emptyIcon={
                <StarIcon
                  style={{ opacity: 0.55 }}
                  fontSize="inherit"
                />
              }
            />

            {/* Selected Variants */}
            <div className="my-3 space-y-1">
              {selectedColor && (
                <p>
                  <span className="font-medium">
                    Color:
                  </span>{' '}
                  {selectedColor}
                </p>
              )}

              {selectedSize && !nittozPrices && (
                <p>
                  <span className="font-medium">
                    Size:
                  </span>{' '}
                  {selectedSize}
                </p>
              )}
            </div>

            {/* Variants and Cart */}
            <form ref={selectionFormRef} onSubmit={handleSubmit(onSubmit)}>
              <div className="my-4 flex flex-col gap-5">
                {availableColors.length > 0 && (
                  <div>
                    <h4 className="font-semibold mb-3">
                      Select Color
                    </h4>

                    <div className="flex flex-wrap justify-center md:justify-start gap-3">
                      {availableColors.map((item, index) => (
                        <label
                          key={`${item.color}-${index}`}
                          className={`relative cursor-pointer rounded-lg px-4 py-2 shadow-sm transition ${selectedColor === item.color
                              ? 'bg-primary-500 text-white border-2 border-primary-500'
                              : 'bg-secondary-300 text-secondary-700 border border-secondary-300'
                            }`}
                        >
                          <input
                            type="radio"
                            value={item.color}
                            {...register('colors')}
                            className="sr-only"
                          />
                          {item.color}
                        </label>
                      ))}
                    </div>
                  </div>
                )}

                {availableSizes.length > 0 && (nittozPrices ? (
                  <NittozVariantOptions options={availableSizes} selected={selectedSize} field={register('sizes')} />
                ) : (
                  <div>
                    <h4 className="font-semibold mb-3">
                      Select Size
                    </h4>

                    <div className="flex flex-wrap justify-center md:justify-start gap-3">
                      {availableSizes.map((item, index) => (
                        <label
                          key={`${item.size}-${index}`}
                          className={`relative cursor-pointer rounded-lg px-4 py-2 shadow-sm transition ${selectedSize === item.size
                              ? 'bg-primary-500 text-white border-2 border-primary-500'
                              : 'bg-secondary-300 text-secondary-700 border border-secondary-300'
                            }`}
                        >
                          <input
                            type="radio"
                            value={item.size}
                            {...register('sizes')}
                            className="sr-only"
                          />
                          {item.size}
                        </label>
                      ))}
                    </div>
                  </div>
                ))}

                {hasStock && (
                  <div className={isMarket ? 'market-detail-quantity' : 'mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-3'}>
                    <span className="text-sm font-bold text-gray-900">Quantity</span>
                    <QuantityStepper quantity={quantity} max={Number(product.qty)} onChange={(nextQuantity) => setSelection({ slug, quantity: nextQuantity })} disabled={addCartLoading} />
                  </div>
                )}
                {hasStock ? (
                  <div className={isMarket ? `market-detail-actions${showCartAction && showOrderAction ? '' : ' market-detail-actions-one'}` : 'my-2 flex flex-col lg:flex-row items-center gap-4'}>
                    {showCartAction && <button
                      type="submit"
                      disabled={addCartLoading}
                      className="w-full lg:w-1/2 rounded-2xl bg-primary-500 px-4 py-3 font-bold text-white transition hover:bg-primary-600 disabled:opacity-60"
                    >
                      {addCartLoading ? (
                        <Loader />
                      ) : (
                        'Add to Cart'
                      )}
                    </button>}

                    {showOrderAction && <div className={isMarket ? 'market-detail-buy' : 'w-full lg:w-1/2'}>
                      <QuickOrder
                        data={quickData}
                        id={productId}
                        label={isMarket ? 'Buy Now' : undefined}
                        beforeOrder={() => {
                          if (validateVariants()) return true;
                          selectionFormRef.current?.scrollIntoView({ block: 'center' });
                          return false;
                        }}
                        floatingProduct={{
                          name: product.name,
                          image: images[0]?.original || product.imageUrl,
                          price,
                          regularPrice,
                        }}
                      />
                    </div>}
                  </div>
                ) : (
                  <div className="rounded-xl bg-red-100 py-3 text-center text-red-700 font-semibold">
                    Stock Out
                  </div>
                )}
              </div>
            </form>

            {/* Contact Phone */}
            {isMarket ? (hasStock && <MarketOrderContact phone={generalData?.generalData?.phone} productName={product.name} siteName={generalData?.generalData?.site_name} />) : <div className="mx-auto w-full rounded-md bg-primary-500 p-3 text-center text-white">
              <a
                href={`tel:${generalData?.generalData?.phone || ''}`}
                className="font-medium"
              >
                For Call: {generalData?.generalData?.phone}
              </a>
            </div>}

            <div className="my-5">
              <p className="font-semibold text-xl text-center">
                পণ্যের জন্য এক টাকাও অগ্রিম দিতে হবে না।
              </p>
            </div>

            {/* Customer Trust Features */}
            <div className="hidden lg:block">
              <div className="my-5 grid grid-cols-2 gap-4">
                {trustFeatures.map((feature) => {
                  const IconComponent = feature.icon;

                  return (
                    <div
                      key={feature.title}
                      className="text-center shadow-md p-4 rounded-md border"
                    >
                      <IconComponent color="primary" />

                      <h4 className="font-semibold">
                        {feature.title}
                      </h4>

                      <p className="text-sm">
                        {feature.description}
                      </p>
                    </div>
                  );
                })}
              </div>
            </div>

            {/* Delivery Charges */}
            <div className="my-5">
              <TableContainer component={Paper}>
                <Table
                  sx={{ minWidth: 250 }}
                  aria-label="Delivery information"
                >
                  <TableBody>
                    <TableRow>
                      <TableCell>
                        ঢাকায় ডেলিভারি খরচ
                      </TableCell>
                      <TableCell align="right">
                        ৳ 60.00
                      </TableCell>
                    </TableRow>

                    <TableRow>
                      <TableCell>
                        ঢাকার বাইরের ডেলিভারি খরচ
                      </TableCell>
                      <TableCell align="right">
                        ৳ 120.00
                      </TableCell>
                    </TableRow>

                    <TableRow>
                      <TableCell>
                        বিকাশ ও নগদ (পার্সোনাল) নাম্বার :
                      </TableCell>
                      <TableCell align="right">
                        01774421298
                      </TableCell>
                    </TableRow>
                  </TableBody>
                </Table>
              </TableContainer>
            </div>
          </div>
        </div>

        {/* Product Information Tabs */}
        <div className={isMarket ? 'market-detail-tabs' : 'my-8'}>
          <Box
            sx={{
              borderBottom: 1,
              borderColor: 'divider',
            }}
          >
            <Tabs
              value={activeTab}
              onChange={handleTabChange}
              textColor="inherit"
              variant="scrollable"
              scrollButtons="auto"
            >
              <Tab label={isMarket ? 'Description' : 'Product Details'} />
              <Tab label="Return Policy" />
              <Tab label={isMarket ? `Customer Reviews (${product.reviews?.length ?? 0})` : 'Review'} />
              <Tab label="Video" />
            </Tabs>
          </Box>

          {activeTab === 0 && (
            <div className="p-4">
              <div
                dangerouslySetInnerHTML={{
                  __html: description,
                }}
              />
            </div>
          )}

          {activeTab === 1 && (
            <div className="p-4">
              <div
                dangerouslySetInnerHTML={{
                  __html: policy,
                }}
              />
            </div>
          )}

          {activeTab === 2 && (
            <div className="p-4">
              <Reviews reviews={product?.reviews} />
            </div>
          )}

          {activeTab === 3 && (
            <div className="p-4">
              {product?.video_link ? (
                <iframe
                  src={product.video_link}
                  title="Product Video"
                  className="w-full lg:w-96 h-80 lg:h-96"
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                  referrerPolicy="strict-origin-when-cross-origin"
                  allowFullScreen
                />
              ) : (
                <p>No video available</p>
              )}
            </div>
          )}
        </div>

        {/* Related Products */}
        {relatedProducts.length > 0 && (
          <div className="my-8">
            <h4 className="text-xl lg:text-2xl font-bold my-10">
              Related Products
            </h4>

            <RelatedProducts products={relatedProducts} />
          </div>
        )}
      </section>
    </div>
  );
};

export default ProductDetails;

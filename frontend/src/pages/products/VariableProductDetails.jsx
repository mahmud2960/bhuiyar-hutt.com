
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
  <Link key="home" to="/" className="text-primary-500">
    Home
  </Link>,
  <Typography key="shop" color="text.primary">
    Shop
  </Typography>,
];

const VariableProductDetails = () => {
  const { slug } = useParams();
  const { isMarket, isDesignThree, marketProductActions = 'cart' } = useOutletContext() ?? {};
  const showCartAction = !isMarket || marketProductActions !== 'order';
  const showOrderAction = !isMarket || marketProductActions !== 'cart';

  const galleryRef = useRef(null);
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

  const {
    data,
    isLoading,
    isError,
  } = useGetSpecificProductQuery(slug);

  const { data: generalData } = useGeneralDataQuery();

  const [
    addToCart,
    { isLoading: addCartLoading },
  ] = useAddToCartMutation();

  const product = data?.data?.product;

  const relatedProducts = data?.data?.related || [];

  const productId = product?.id;

  const productImages = product?.product_images || [];

  const availableColors = (
    product?.colors || []
  ).filter((item) => item?.color != null);

  // Existing variable products may store size and
  // variant price inside product_images.
  const sizeRecords = [
    ...(product?.sizes || []),
    ...productImages,
  ].filter((item) => item?.size != null);

  const availableSizes = sizeRecords.filter(
    (item, index, array) =>
      array.findIndex(
        (record) => record.size === item.size
      ) === index
  );

  const basePrice = Number(
    product?.discount_price ||
    product?.regular_price ||
    0
  );
  const nittozPrices = product?.nittoz_variant_prices;
  const selectedVariantPrice = nittozPrices
    ? nittozPrices[selectedSize] ?? null
    : productImages.find((image) => selectedSize && image?.size === selectedSize && image?.price != null && image.price !== '' && Number.isFinite(Number(image.price)))?.price ?? null;

  const displayPrice =
    selectedVariantPrice !== null
      ? Number(selectedVariantPrice)
      : basePrice;

  const hasStock = Number(product?.qty) > 0;
  const quantity = Math.max(1, Math.min(selection?.slug === slug ? selection.quantity : 1, Number(product?.qty) || 1));

  const description = DOMPurify.sanitize(
    product?.long_description || ''
  );

  const policy = DOMPurify.sanitize(
    product?.policy || ''
  );

  const images =
    productImages.length > 0
      ? productImages
        .filter((image) => image?.imageUrl)
        .map((image) => ({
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

  const needsColor = availableColors.length > 0;
  const needsSize = availableSizes.length > 0;

  // Responsive gallery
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

  // Reset selected variant when changing products
  useEffect(() => {
    reset();
  }, [slug, reset]);

  // GTM view item event
  useEffect(() => {
    if (!product?.id) return;

    const price = Number(
      product.discount_price ||
      product.regular_price ||
      0
    );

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
            item_category:
              product?.category?.name || 'Unknown',
            quantity: 1,
          },
        ],
      },
    });
  }, [
    product?.id,
    product?.name,
    product?.category?.name,
    product?.discount_price,
    product?.regular_price,
  ]);

  const showThumbnailSlide = (index) => {
    if (
      galleryRef.current &&
      index >= 0 &&
      index < images.length
    ) {
      galleryRef.current.slideToIndex(index);
    }
  };

  // Color selection
  const handleColorChange = (color) => {
    const imageIndex = productImages.findIndex(
      (image) => image?.color === color
    );

    if (imageIndex >= 0) {
      showThumbnailSlide(imageIndex);
    }
  };

  // Switch to the matching gallery image, if one exists.
  const handleSizeChange = (size) => {
    const imageIndex = productImages.findIndex(
      (image) => image?.size === size
    );

    if (imageIndex >= 0) {
      showThumbnailSlide(imageIndex);
    }
  };

  const validateSelection = () => {
    if (!productId) {
      toast.error('Product not found');
      return false;
    }

    if (!hasStock) {
      toast.error('This product is out of stock');
      return false;
    }

    if (needsColor && !selectedColor) {
      toast.error('Please select a color');
      return false;
    }

    if (needsSize && !selectedSize) {
      toast.error('Please select a size');
      return false;
    }

    return true;
  };

  // Add to cart
  const onSubmit = async () => {
    if (!validateSelection()) return;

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
          response?.message ||
          'Failed to add product'
        );
      }

      toast.success(
        response?.message ||
        'Product added to cart successfully'
      );

      // Track successful cart additions
      const confirmedPrice = Number(
        response?.data?.price ?? displayPrice
      );

      window.dataLayer = window.dataLayer || [];

      window.dataLayer.push({ ecommerce: null });

      window.dataLayer.push({
        event: 'add_to_cart',
        ecommerce: {
          currency: 'BDT',
          value: confirmedPrice * quantity,
          items: [
            {
              item_name: product.name,
              item_id: product.id,
              price: confirmedPrice,
              item_category:
                product?.category?.name || 'Unknown',
              item_variant:
                [
                  selectedColor,
                  selectedSize,
                ]
                  .filter(Boolean)
                  .join(' / ') || '',
              quantity,
            },
          ],
        },
      });
    } catch (error) {
      console.error('Variable cart error:', error);

      toast.error(
        getApiErrorMessage(error, 'Failed to add product')
      );
    }
  };

  const quickData = {
    qty: quantity,
    color: selectedColor || null,
    size: selectedSize || null,
  };

  if (isLoading) {
    return <DetailsSkeleton />;
  }

  if (isError || !product) {
    return (
      <div className="container mx-auto flex min-h-[400px] flex-col items-center justify-center gap-4">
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
        title={product.name || slug}
        content={`Details of ${product.name || slug}`}
      />

      <section className={isDesignThree ? 'd3-product-section' : 'container mx-auto px-2 my-6'}>
        {!isDesignThree && <div className="my-5 hidden md:block">
          <BreadCrumbs breadcrumbs={breadcrumbs} />
        </div>}

        <div className={isMarket ? 'market-detail-card' : 'md:flex mx-auto justify-between items-start gap-4 xl:gap-10'}>
          {/* Image Gallery */}
          <div className={isMarket ? 'market-detail-gallery' : 'w-full md:w-1/2 mx-auto'}>
            {images.length > 0 && (
              <ImageGallery
                items={images}
                ref={galleryRef}
                autoPlay={!isMarket}
                showPlayButton={false}
                lazyLoad
                thumbnailPosition={thumbnailPosition}
              />
            )}
          </div>

          {/* Product Details */}
          <div className={isMarket ? 'market-detail-info' : 'w-full md:w-1/2 mx-auto text-center lg:text-left'}>
            <h2 className={isMarket ? 'market-detail-title' : 'text-xl lg:text-2xl font-semibold text-center lg:text-left'}>
              {product.name}
            </h2>

            {/* Product Price */}
            {isMarket ? <MarketDetailPrice price={displayPrice} regular={selectedVariantPrice === null ? product.regular_price : undefined} /> : <div className="my-4 font-medium">
              <div className="flex justify-center md:justify-start items-center gap-2">
                <p className="font-semibold text-primary-500 text-xl lg:text-3xl">
                  TK {displayPrice.toFixed(2)}
                </p>

                {Number(product?.discount_price) > 0 &&
                  selectedVariantPrice === null && (
                    <p className="font-normal text-secondary-500 line-through">
                      TK {product.regular_price}
                    </p>
                  )}
              </div>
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

            {/* Rating */}
            <Rating
              name="variable-product-rating"
              value={Number(product.rating) || 0}
              readOnly
              precision={0.5}
              size="medium"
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

            {/* Selection Form */}
            <form ref={selectionFormRef} onSubmit={handleSubmit(onSubmit)}>
              <div className="my-4 flex flex-col gap-5">
                {/* Colors */}
                {needsColor && (
                  <div>
                    <h4 className="mb-3 font-semibold">
                      Select Color
                    </h4>

                    <div className="flex flex-wrap justify-center md:justify-start gap-3">
                      {availableColors.map((item, index) => (
                        <label
                          key={`${item.color}-${index}`}
                          className={`cursor-pointer rounded-lg px-4 py-2 shadow-sm transition ${selectedColor === item.color
                              ? 'bg-primary-500 text-white border-2 border-primary-500'
                              : 'bg-secondary-300 text-secondary-700 border border-secondary-300'
                            }`}
                        >
                          <input
                            type="radio"
                            value={item.color}
                            {...register('colors')}
                            onChange={(event) => {
                              register('colors').onChange(event);
                              handleColorChange(event.target.value);
                            }}
                            className="sr-only"
                          />
                          {item.color}
                        </label>
                      ))}
                    </div>
                  </div>
                )}

                {/* Sizes and Prices */}
                {needsSize && (nittozPrices ? (
                  <NittozVariantOptions options={availableSizes} selected={selectedSize} field={register('sizes')} onSelect={handleSizeChange} />
                ) : (
                  <div>
                    <h4 className="mb-3 font-semibold">
                      Select Size
                    </h4>

                    <div className="flex flex-wrap justify-center md:justify-start gap-3">
                      {availableSizes.map((item, index) => (
                        <label
                          key={`${item.size}-${index}`}
                          className={`cursor-pointer rounded-lg px-4 py-2 shadow-sm transition ${selectedSize === item.size
                              ? 'bg-primary-500 text-white border-2 border-primary-500'
                              : 'bg-secondary-300 text-secondary-700 border border-secondary-300'
                            }`}
                        >
                          <input
                            type="radio"
                            value={item.size}
                            {...register('sizes')}
                            onChange={(event) => {
                              register('sizes').onChange(event);
                              handleSizeChange(event.target.value);
                            }}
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
                {/* Cart Buttons */}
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
                          if (validateSelection()) return true;
                          selectionFormRef.current?.scrollIntoView({ block: 'center' });
                          return false;
                        }}
                        floatingProduct={{
                          name: product.name,
                          image: images[0]?.original || product.imageUrl,
                          price: displayPrice,
                          regularPrice: selectedVariantPrice === null ? Number(product.regular_price) : undefined,
                        }}
                      />
                    </div>}
                  </div>
                ) : (
                  <div className="rounded-xl bg-red-100 py-3 text-center font-semibold text-red-700">
                    Stock Out
                  </div>
                )}
              </div>
            </form>

            {/* Customer Support */}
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

            {/* Trust Features */}
            <div className="hidden lg:block">
              <div className="my-5 grid grid-cols-2 gap-4">
                {[
                  {
                    title: 'Money Back Guarantee',
                    description: 'We offer competitive prices.',
                    Icon: CurrencyExchangeIcon,
                  },
                  {
                    title: 'Fast Delivery',
                    description: 'Faster delivery on selected items.',
                    Icon: DeliveryDiningIcon,
                  },
                  {
                    title: 'Safe Payments',
                    description: 'Safe payment methods.',
                    Icon: PaymentsIcon,
                  },
                  {
                    title: '100% Authentic Products',
                    description: 'We provide authentic products.',
                    Icon: VerifiedIcon,
                  },
                ].map(({ title, description, Icon }) => (
                  <div
                    key={title}
                    className="text-center shadow-md p-4 rounded-md border"
                  >
                    <Icon color="primary" />
                    <h4 className="font-semibold">
                      {title}
                    </h4>
                    <p className="text-sm">
                      {description}
                    </p>
                  </div>
                ))}
              </div>
            </div>

            {/* Delivery Charges */}
            <div className="my-5">
              <TableContainer component={Paper}>
                <Table sx={{ minWidth: 250 }}>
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

        {/* Information Tabs */}
        <div className={isMarket ? 'market-detail-tabs' : 'my-8'}>
          <Box
            sx={{
              borderBottom: 1,
              borderColor: 'divider',
            }}
          >
            <Tabs
              value={activeTab}
              onChange={(event, value) =>
                setActiveTab(value)
              }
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
            <div
              className="p-4"
              dangerouslySetInnerHTML={{
                __html: description,
              }}
            />
          )}

          {activeTab === 1 && (
            <div
              className="p-4"
              dangerouslySetInnerHTML={{
                __html: policy,
              }}
            />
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
                  className="h-80 w-full lg:h-96 lg:w-96"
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

export default VariableProductDetails;

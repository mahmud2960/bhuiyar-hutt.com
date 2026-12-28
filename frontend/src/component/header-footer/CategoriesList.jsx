import React, { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { Card } from '@mui/material';
import { useGetCategoriesQuery } from '../../redux/features/api';

const CategoriesList = () => {
  const [isOpenSubcategory, setIsOpenSubcategory] = useState(false);
  const [subcategory, setSubcategory] = useState(null);

  const subCategoryHandler = (category) => {
    setIsOpenSubcategory(true);
    setSubcategory(category);
  };

  const categoryRef = useRef();

  const handleClickOutside = (event) => {
    if (categoryRef.current && !categoryRef.current.contains(event.target)) {
      setIsOpenSubcategory(false);
    }
  };

  useEffect(() => {
    if (isOpenSubcategory) {
      document.addEventListener('mousedown', handleClickOutside);
    } else {
      document.removeEventListener('mousedown', handleClickOutside);
    }
    return () => {
      document.removeEventListener('mousedown', handleClickOutside);
    };
  }, [isOpenSubcategory]);

  const { data } = useGetCategoriesQuery();

  const subCategory = data?.data.find((c) => c?.slug === subcategory);

  return (
    <div
      className="relative w-[280px] z-30"
      onMouseLeave={() => setIsOpenSubcategory(false)}
    >
      {/* Main category */}
      <Card
        className="max-h-[min(480px,calc(100vh-190px))] overflow-hidden rounded-2xl border border-primary-100 bg-white shadow-2xl"
        elevation={0}
      >
        <ul className="max-h-[min(480px,calc(100vh-190px))] overflow-y-auto p-2">
          {data?.data?.map((c, index) => (
            <li
              key={index}
              className="border-b border-secondary-100 last:border-b-0"
              onMouseEnter={() => subCategoryHandler(c?.slug)}
            >
              <Link
                to={`/product-category/${c?.slug}`}
                className="group flex w-full items-center justify-between gap-3 rounded-xl px-4 py-3 text-left text-sm font-semibold text-secondary-900 transition-colors hover:bg-primary-50 hover:text-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-300"
              >
                <span className="min-w-0 flex-1 truncate" title={c?.name}>
                  {c?.name}
                </span>
                <svg
                  className="h-3 w-3 shrink-0 text-secondary-400 transition-transform group-hover:translate-x-0.5 group-hover:text-primary-600"
                  aria-hidden="true"
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 10 6"
                >
                  <path
                    stroke="currentColor"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth="2"
                    d="m2 1 4 4-4 4"
                  />
                </svg>
              </Link>
            </li>
          ))}
        </ul>
      </Card>

      {/* sub category */}
      {isOpenSubcategory && (
        <div>
          <Card
            className="absolute left-[calc(100%+8px)] top-0 z-20 max-h-[min(480px,calc(100vh-190px))] w-64 overflow-hidden rounded-2xl border border-primary-100 bg-white shadow-2xl"
            elevation={0}
          >
            <div className="border-b border-secondary-100 px-4 py-3">
              <p className="text-xs font-bold uppercase tracking-wider text-primary-600">
                {subCategory?.name}
              </p>
            </div>
            <ul className="max-h-[420px] overflow-y-auto p-2">
              {subCategory?.subcategories?.map((s, index) => (
                <li key={index}>
                  <Link
                    to={`/product-subcategory/${s?.slug}`}
                    className="flex w-full items-center rounded-xl px-4 py-3 text-left text-sm font-medium text-secondary-800 transition-colors hover:bg-primary-50 hover:text-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-300"
                    type="button"
                  >
                    <span>{s?.name}</span>
                  </Link>
                </li>
              ))}
            </ul>
          </Card>
        </div>
      )}
    </div>
  );
};

export default CategoriesList;

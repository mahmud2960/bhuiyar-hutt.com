import React from 'react';
import { Helmet } from 'react-helmet-async';
import { useGeneralDataQuery } from '../../redux/features/api';

const Title = ({ title, content }) => {
  const { data } = useGeneralDataQuery();
  const siteName = data?.generalData?.site_name || 'Masemart';
  return (
    <div>
      <Helmet>
        <title>{title} - {siteName}</title>

        <meta name="description" content={content} />
      </Helmet>
    </div>
  );
};

export default Title;

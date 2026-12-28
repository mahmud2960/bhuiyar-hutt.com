export const getApiErrorMessage = (error, fallback) => {
  const errors = error?.data?.errors;

  if (errors && typeof errors === 'object') {
    const firstMessage = Object.values(errors)
      .flat()
      .find(Boolean);

    if (firstMessage) return String(firstMessage);
  }

  return error?.data?.message || error?.message || fallback;
};

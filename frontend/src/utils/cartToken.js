
const CART_TOKEN_KEY = 'masemart_guest_cart_token';

export const getCartToken = () => {
    let token = localStorage.getItem(CART_TOKEN_KEY);

    if (token && /^[a-f0-9]{64}$/.test(token)) {
        return token;
    }

    const bytes = new Uint8Array(32);
    crypto.getRandomValues(bytes);

    token = Array.from(bytes, (byte) =>
        byte.toString(16).padStart(2, '0')
    ).join('');

    localStorage.setItem(CART_TOKEN_KEY, token);

    return token;
};

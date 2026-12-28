const storageKey = 'masemart_checkout_device_v1';
let memoryDevice = null;
let turnstileLoad;

export function checkoutDevice() {
    try {
        return localStorage.getItem(storageKey) || memoryDevice;
    } catch {
        return memoryDevice;
    }
}

function loadTurnstile() {
    if (window.turnstile) return Promise.resolve(window.turnstile);
    if (!turnstileLoad) {
        turnstileLoad = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            const fail = () => {
                clearTimeout(timer);
                script.remove();
                reject(new Error('নিরাপত্তা যাচাই লোড হয়নি। আবার চেষ্টা করুন।'));
            };
            const timer = setTimeout(fail, 12000);
            script.async = true;
            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
            script.onerror = fail;
            script.onload = () => {
                if (!window.turnstile) return fail();
                window.turnstile.ready(() => {
                    clearTimeout(timer);
                    resolve(window.turnstile);
                });
            };
            document.head.append(script);
        }).catch((error) => {
            turnstileLoad = null;
            throw error;
        });
    }
    return turnstileLoad;
}

async function widgetToken(container, sitekey, action, nonce) {
    if (!container?.isConnected) throw new Error('নিরাপত্তা যাচাইয়ের জন্য পেজটি আবার খুলুন।');

    const turnstile = await loadTurnstile();
    let widget;
    let timeout;
    try {
        return await new Promise((resolve, reject) => {
            const fail = () => reject(new Error('নিরাপত্তা যাচাই সম্পূর্ণ হয়নি। আবার চেষ্টা করুন।'));
            timeout = setTimeout(fail, 120000);
            widget = turnstile.render(container, {
                sitekey,
                action,
                cData: nonce,
                size: container.clientWidth < 300 ? 'compact' : 'normal',
                appearance: 'interaction-only',
                'response-field': false,
                callback: resolve,
                'error-callback': fail,
                'expired-callback': fail,
                'timeout-callback': fail,
                'unsupported-callback': fail,
            });
        });
    } finally {
        clearTimeout(timeout);
        if (widget != null) turnstile.remove(widget);
    }
}

export async function prepareCheckout(action, container, honeypot) {
    const response = await fetch('/api/checkout/guard', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, checkout_device: checkoutDevice() }),
    });
    const proof = await response.json().catch(() => ({}));
    if (!response.ok || !proof.checkout_proof) {
        throw new Error(proof.message || 'অর্ডার যাচাই করা যায়নি। আবার চেষ্টা করুন।');
    }

    memoryDevice = proof.checkout_device;
    try {
        localStorage.setItem(storageKey, memoryDevice);
    } catch {
        // Keep the signed ID in memory for this checkout (including OTP).
    }

    const dwell = new Promise((resolve) => setTimeout(resolve, 1050));
    const checkout_turnstile = proof.site_key ? await widgetToken(container, proof.site_key, action, proof.nonce) : null;
    await dwell;

    return {
        checkout_device: proof.checkout_device,
        checkout_proof: proof.checkout_proof,
        checkout_turnstile,
        checkout_website: honeypot?.value || '',
    };
}

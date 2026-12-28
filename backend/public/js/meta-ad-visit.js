(() => {
    const key = 'masemart_meta_ad_visit';
    const ttl = 60 * 60 * 1000;
    const sources = ['facebook', 'instagram', 'meta', 'fb', 'ig'];
    const media = ['paid_social', 'cpc', 'paid'];
    const valid = v => v && sources.includes(v.source) && media.includes(v.medium)
        && typeof v.click === 'string' && /^[A-Za-z0-9_-]{1,256}$/.test(v.click);
    const query = new URLSearchParams(location.search);
    const incoming = {
        source: query.get('utm_source')?.toLowerCase(),
        medium: query.get('utm_medium')?.toLowerCase(),
        click: query.get('fbclid'),
        seen: Date.now(),
    };
    let visit = valid(incoming) ? incoming : null;
    try {
        const referrer = document.referrer ? new URL(document.referrer).origin : null;
        const reload = performance.getEntriesByType('navigation')[0]?.type === 'reload';
        const explicitSource = query.has('utm_source') || query.has('utm_medium') || query.has('fbclid');
        if (!visit && !explicitSource && (referrer === location.origin || reload)) {
            visit = JSON.parse(sessionStorage.getItem(key));
        }
        if (valid(visit)) sessionStorage.setItem(key, JSON.stringify(visit));
        else sessionStorage.removeItem(key);
    } catch { /* Storage unavailable: current ad URL can still be used. */ }

    window.masemartMetaAdVisit = () => valid(visit) && Date.now() - visit.seen >= 0 && Date.now() - visit.seen < ttl
        ? { source: visit.source, medium: visit.medium, click: visit.click }
        : null;
})();

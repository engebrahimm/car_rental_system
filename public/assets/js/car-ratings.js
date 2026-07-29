(() => {
    const rtl = document.documentElement.dir === 'rtl';
    const base = '/car_rental_system/api/car-ratings.php';
    let ratingMap = null;
    let loadingMap = null;

    const escapeHtml = value => String(value).replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[char]));
    const carIdFromUrl = value => {
        try {
            const url = new URL(value, location.origin);
            const directId = Number(url.searchParams.get('id')) || 0;
            if (directId) return directId;
            const next = url.searchParams.get('next');
            return next ? carIdFromUrl(next) : 0;
        } catch (_) { return 0; }
    };
    const summaryMarkup = (rating, extraClass = '') => {
        if (!rating || !rating.total) return '';
        const label = rtl ? `${rating.total} تقييم` : `${rating.total} review${rating.total === 1 ? '' : 's'}`;
        return `<span class="car-rating-summary ${extraClass}" aria-label="${escapeHtml(`${rating.average} ${label}`)}"><span class="car-rating-stars" style="--rating:${Number(rating.average)}" aria-hidden="true">★★★★★</span><strong class="car-rating-score">${Number(rating.average).toFixed(1)}</strong><span class="car-rating-count">(${escapeHtml(label)})</span></span>`;
    };
    const loadMap = () => loadingMap || (loadingMap = fetch(base, {headers:{'Accept':'application/json'}}).then(response => response.ok ? response.json() : Promise.reject()).then(data => ratingMap = data.ratings || {}).catch(() => ratingMap = {}));

    const enhanceCards = async root => {
        await loadMap();
        root.querySelectorAll('a[href*="car-details.php?id="]').forEach(link => {
            const card = link.closest('.guest-fleet-card,.car-card');
            if (!card || card.dataset.ratingReady === '1') return;
            const id = carIdFromUrl(link.href);
            const rating = ratingMap[String(id)];
            if (!rating?.total) return;
            const body = card.querySelector('.guest-fleet-card-body,.car-body');
            const title = body?.querySelector('h2,h3,.car-title-row');
            if (!body || !title) return;
            title.insertAdjacentHTML('afterend', summaryMarkup(rating, body.classList.contains('guest-fleet-card-body') ? 'guest-fleet-rating' : 'car-card-rating'));
            card.dataset.ratingReady = '1';
        });
    };

    const enhanceQuickView = async quickView => {
        if (!quickView || quickView.dataset.ratingReady === '1') return;
        const bookingLink = quickView.querySelector('a[href*="booking.php"],a[href*="next="]');
        const id = bookingLink ? carIdFromUrl(bookingLink.href) : 0;
        if (!id) return;
        await loadMap();
        const rating = ratingMap[String(id)];
        if (!rating?.total) return;
        const titleBlock = quickView.querySelector('.car-quick-title-row>div');
        titleBlock?.insertAdjacentHTML('beforeend', summaryMarkup(rating, 'car-quick-rating'));
        quickView.dataset.ratingReady = '1';
    };

    const enhanceDetailPage = async () => {
        if (!location.pathname.endsWith('/car-details.php')) return;
        const id = Number(new URLSearchParams(location.search).get('id')) || 0;
        const details = document.querySelector('.details-card');
        const title = details?.querySelector('h1');
        if (!id || !details || !title) return;
        try {
            const response = await fetch(`${base}?car_id=${id}`, {headers:{'Accept':'application/json'}});
            if (!response.ok) return;
            const data = await response.json();
            if (!data.total) return;
            title.insertAdjacentHTML('afterend', summaryMarkup(data, 'car-detail-rating'));
            const reviews = (data.reviews || []).filter(review => review.comment).map(review => `
                <article class="car-public-review">
                    <div class="car-public-review-top"><span class="car-public-review-customer"><i class="car-public-review-avatar">${escapeHtml(review.customer.charAt(0))}</i>${escapeHtml(review.customer)}</span><span class="car-public-review-stars" aria-label="${review.rating} / 5">${'★'.repeat(review.rating)}${'☆'.repeat(5-review.rating)}</span></div>
                    <p>${escapeHtml(review.comment)}</p><time datetime="${escapeHtml(review.date)}">${escapeHtml(review.date)}</time>
                </article>`).join('');
            if (reviews) details.insertAdjacentHTML('beforeend', `<section class="car-public-reviews"><div class="car-public-reviews-head"><div><h2>${rtl?'آراء العملاء':'Customer reviews'}</h2><p>${rtl?'تجارب حقيقية من حجوزات مكتملة':'Feedback from completed rentals'}</p></div>${summaryMarkup(data)}</div><div class="car-public-review-list">${reviews}</div></section>`);
        } catch (_) {}
    };

    enhanceCards(document);
    enhanceDetailPage();
    new MutationObserver(mutations => {
        mutations.forEach(mutation => mutation.addedNodes.forEach(node => {
            if (!(node instanceof Element)) return;
            enhanceCards(node);
            enhanceQuickView(node.matches('.car-quick-view') ? node : node.querySelector('.car-quick-view'));
        }));
    }).observe(document.body, {childList:true, subtree:true});
})();

/*
 * GDPR cookie consent: Google Analytics is only loaded after the visitor accepts.
 * The choice is stored in localStorage and can be changed from the footer link "Gestion des cookies".
 * Markup: src/AcMarche/Volontariat/templates/_analytics.html.twig
 */
const STORAGE_KEY = 'volontariat_cookie_consent';

function getConsent() {
    try {
        return localStorage.getItem(STORAGE_KEY);
    } catch {
        return null;
    }
}

function setConsent(value) {
    try {
        localStorage.setItem(STORAGE_KEY, value);
    } catch {
        // storage unavailable: the choice only lasts for this page
    }
}

function loadAnalytics(id) {
    window[`ga-disable-${id}`] = false;
    if (window.gtag) {
        return;
    }
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () {
        window.dataLayer.push(arguments);
    };
    window.gtag('js', new Date());
    window.gtag('config', id);

    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
    document.head.appendChild(script);
}

function disableAnalytics(id) {
    window[`ga-disable-${id}`] = true;
    // Remove the Google Analytics cookies already set (_ga, _ga_XXXX, _gid)
    const host = window.location.hostname;
    const domains = ['', host, `.${host.replace(/^www\./, '')}`];
    document.cookie
        .split(';')
        .map((c) => c.split('=')[0].trim())
        .filter((name) => name === '_ga' || name === '_gid' || name.startsWith('_ga_'))
        .forEach((name) => {
            domains.forEach((domain) => {
                document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/${domain ? `; domain=${domain}` : ''}`;
            });
        });
}

function init() {
    const banner = document.querySelector('[data-cookie-consent]');
    if (!banner) {
        return;
    }
    const id = banner.dataset.measurementId;
    const show = () => (banner.hidden = false);
    const hide = () => (banner.hidden = true);

    const consent = getConsent();
    if (consent === 'granted') {
        loadAnalytics(id);
    } else if (consent === null) {
        show();
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-cookie-consent-action]');
        if (!trigger) {
            return;
        }
        event.preventDefault();
        switch (trigger.dataset.cookieConsentAction) {
            case 'accept':
                setConsent('granted');
                hide();
                loadAnalytics(id);
                break;
            case 'refuse':
                setConsent('denied');
                hide();
                disableAnalytics(id);
                break;
            case 'open':
                show();
                break;
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

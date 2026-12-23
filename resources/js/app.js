/* London Exclusive Club — small, progressive enhancements. */

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initCookieBanner();
    initLightbox();
    initBookingEstimate();
});

function initMobileMenu() {
    const toggle = document.querySelector('[data-menu-toggle]');
    const drawer = document.querySelector('[data-menu-drawer]');

    if (!toggle || !drawer) return;

    toggle.addEventListener('click', () => {
        const open = drawer.hasAttribute('hidden');
        if (open) {
            drawer.removeAttribute('hidden');
            toggle.setAttribute('aria-expanded', 'true');
        } else {
            drawer.setAttribute('hidden', '');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });
}

function initCookieBanner() {
    const banner = document.querySelector('[data-cookie-banner]');
    const key = 'cec_cookie_choice';

    if (!banner) return;

    const stored = readCookie(key);

    if (!stored) {
        banner.removeAttribute('hidden');
    }

    banner.querySelectorAll('[data-cookie-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            const choice = button.getAttribute('data-cookie-choice');
            const value = JSON.stringify({
                necessary: true,
                preferences: choice === 'all',
                analytics: choice === 'all',
                marketing: false,
                at: new Date().toISOString(),
            });

            document.cookie = `${key}=${encodeURIComponent(value)}; path=/; max-age=${60 * 60 * 24 * 365}; SameSite=Lax`;
            banner.setAttribute('hidden', '');

            const settings = document.querySelector('[data-cookie-settings]');
            if (settings) settings.focus();
        });
    });
}

function readCookie(name) {
    const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : null;
}

function initLightbox() {
    const triggers = Array.from(document.querySelectorAll('[data-lightbox]'));
    if (!triggers.length) return;

    const items = triggers.map((trigger) => ({
        src: trigger.getAttribute('data-lightbox'),
        thumb: trigger.querySelector('img')?.getAttribute('src') || trigger.getAttribute('data-lightbox'),
        alt: trigger.getAttribute('data-alt') || trigger.querySelector('img')?.getAttribute('alt') || '',
    }));
    const multiple = items.length > 1;

    const buttonStyle = 'background:rgba(11,20,38,.7);border:1px solid #C9A961;color:#F5EFE0;border-radius:4px;min-height:44px;min-width:44px;padding:0 16px;font:inherit;cursor:pointer;';

    const overlay = document.createElement('div');
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Photo viewer');
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(11,20,38,.96);display:none;flex-direction:column;z-index:80;padding:16px 24px;';
    overlay.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;color:#F5EFE0;min-height:44px;">
            <span data-counter aria-live="polite" style="font-size:14px;"></span>
            <button type="button" data-close style="${buttonStyle}">Close</button>
        </div>
        <div style="flex:1;min-height:0;display:flex;align-items:center;justify-content:center;gap:16px;position:relative;">
            <button type="button" data-prev aria-label="Previous photo" style="${buttonStyle}font-size:26px;line-height:1;">&#8249;</button>
            <img alt="" style="max-width:min(1100px,80vw);max-height:100%;min-width:0;object-fit:contain;border-radius:4px;">
            <button type="button" data-next aria-label="Next photo" style="${buttonStyle}font-size:26px;line-height:1;">&#8250;</button>
        </div>
        <div data-thumbs style="display:flex;gap:8px;overflow-x:auto;justify-content:safe center;padding:12px 0 4px;"></div>
    `;
    document.body.appendChild(overlay);

    const image = overlay.querySelector('img');
    const counter = overlay.querySelector('[data-counter]');
    const prevButton = overlay.querySelector('[data-prev]');
    const nextButton = overlay.querySelector('[data-next]');
    const thumbs = overlay.querySelector('[data-thumbs]');
    let current = 0;

    const thumbButtons = items.map((item, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', `Show photo ${index + 1}`);
        button.style.cssText = 'flex:0 0 auto;padding:0;border:2px solid transparent;border-radius:4px;background:none;cursor:pointer;opacity:.6;overflow:hidden;';
        const img = document.createElement('img');
        img.src = item.thumb;
        img.alt = '';
        img.loading = 'lazy';
        img.style.cssText = 'display:block;width:88px;height:64px;object-fit:cover;';
        button.appendChild(img);
        button.addEventListener('click', () => show(index));
        thumbs.appendChild(button);
        return button;
    });

    function show(index) {
        current = (index + items.length) % items.length;
        const item = items[current];
        image.src = item.src;
        image.alt = item.alt;
        counter.textContent = `${current + 1} / ${items.length}`;

        thumbButtons.forEach((button, i) => {
            const active = i === current;
            button.style.borderColor = active ? '#C9A961' : 'transparent';
            button.style.opacity = active ? '1' : '.6';
            if (active) button.setAttribute('aria-current', 'true');
            else button.removeAttribute('aria-current');
        });
        thumbButtons[current].scrollIntoView({ block: 'nearest', inline: 'center' });
    }

    const isOpen = () => overlay.style.display !== 'none';

    const open = (index) => {
        overlay.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        show(index);
        overlay.querySelector('[data-close]').focus();
    };

    const close = () => {
        overlay.style.display = 'none';
        document.body.style.overflow = '';
        image.removeAttribute('src');
    };

    if (!multiple) {
        prevButton.style.visibility = 'hidden';
        nextButton.style.visibility = 'hidden';
        thumbs.style.display = 'none';
        counter.textContent = '';
    }

    triggers.forEach((trigger, index) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            open(index);
        });
    });

    prevButton.addEventListener('click', () => show(current - 1));
    nextButton.addEventListener('click', () => show(current + 1));
    overlay.querySelector('[data-close]').addEventListener('click', close);
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) close();
    });

    let touchStartX = null;
    overlay.addEventListener('touchstart', (event) => {
        touchStartX = event.changedTouches[0].clientX;
    }, { passive: true });
    overlay.addEventListener('touchend', (event) => {
        if (touchStartX === null || !multiple) return;
        const delta = event.changedTouches[0].clientX - touchStartX;
        touchStartX = null;
        if (Math.abs(delta) > 50) show(current + (delta < 0 ? 1 : -1));
    }, { passive: true });

    document.addEventListener('keydown', (event) => {
        if (!isOpen()) return;
        if (event.key === 'Escape') close();
        else if (multiple && event.key === 'ArrowLeft') show(current - 1);
        else if (multiple && event.key === 'ArrowRight') show(current + 1);
    });
}
/**
 * Live estimate for hall bookings: reads the hourly rate from the selected
 * date + start/end times and shows the member/standard estimate.
 */
function initBookingEstimate() {
    const form = document.querySelector('[data-booking-form]');
    if (!form) return;

    const startInput = form.querySelector('[name="start_time"]');
    const endInput = form.querySelector('[name="end_time"]');
    const output = document.querySelector('[data-estimate]');
    const rates = JSON.parse(form.getAttribute('data-rates') || '{}');

    if (!startInput || !endInput || !output) return;

    const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    const update = () => {
        if (!startInput.value || !endInput.value) return;

        const start = new Date(startInput.value);
        const end = new Date(endInput.value);

        if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end <= start) {
            output.textContent = '';
            return;
        }

        const key = weekdays[start.getDay()];
        const rate = rates[key];

        if (!rate) {
            output.textContent = 'No published rate for this day type yet.';
            return;
        }

        const hours = (end - start) / 3600000;
        const standardPence = rate.standard_price_pence ?? (rate.price != null ? Math.round(rate.price * 100) : 0);
        const totalStandardPence = Math.round(standardPence * hours);
        let totalMemberPence = totalStandardPence;
        if (rate.discount_type === 'fixed') {
            totalMemberPence = Math.max(0, totalStandardPence - Math.round((rate.discount_value || 0) * hours));
        } else {
            const pct = Math.min(100, Math.max(0, Number(rate.discount_value ?? rate.discount ?? 0)));
            totalMemberPence = Math.round(totalStandardPence * (1 - pct / 100));
        }

        output.textContent = `${hours.toFixed(1)} hours · standard estimate £${(totalStandardPence / 100).toFixed(2)} · member estimate £${(totalMemberPence / 100).toFixed(2)}`;
    };

    startInput.addEventListener('change', update);
    endInput.addEventListener('change', update);
}

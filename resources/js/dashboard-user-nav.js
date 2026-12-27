const typingSelector = 'input:not([type=checkbox]):not([type=radio]):not([type=hidden]):not([type=submit]):not([type=button]):not([type=file]), textarea, select';

function sessionStore() {
    try {
        return window.sessionStorage;
    } catch {
        return null;
    }
}

function isDashboardPath(pathname) {
    return pathname === '/dashboard' || pathname.startsWith('/dashboard/');
}

// Back returns to the previous dashboard page; otherwise the link keeps its parent-section href.
// Reloads of the same page (filters, form posts) keep the original target.
function initBack() {
    const back = document.querySelector('[data-dashboard-back]');
    const store = sessionStore();
    if (!store) return;

    const here = window.location.pathname;
    const key = `dashboard-back:${here}`;

    try {
        const arrivedByBack = store.getItem('dashboard-back-going') === here;
        store.removeItem('dashboard-back-going');

        const from = document.referrer ? new URL(document.referrer) : null;
        if (
            !arrivedByBack
            && from
            && from.origin === window.location.origin
            && from.pathname !== here
            && isDashboardPath(from.pathname)
            && !from.pathname.endsWith('/callback')
        ) {
            store.setItem(key, from.pathname + from.search);
        } else if (!arrivedByBack && (!from || from.origin !== window.location.origin || !isDashboardPath(from.pathname))) {
            store.removeItem(key);
        }

        if (!back) return;

        const target = store.getItem(key);
        if (target && target !== here) {
            back.setAttribute('href', target);
        }

        back.addEventListener('click', () => {
            try {
                store.setItem('dashboard-back-going', new URL(back.href).pathname);
            } catch {
                // Ignore storage errors.
            }
        });
    } catch {
        // Keep the fallback href.
    }
}

// Hide the floating bar while typing so it never covers the keyboard or a field.
function initBottomBar() {
    if (!document.querySelector('[data-dashboard-bottom-bar]')) return;

    let timer = null;
    document.addEventListener('focusin', (event) => {
        if (event.target.matches?.(typingSelector)) {
            clearTimeout(timer);
            document.body.classList.add('dashboard-typing');
        }
    });
    document.addEventListener('focusout', (event) => {
        if (event.target.matches?.(typingSelector)) {
            timer = setTimeout(() => document.body.classList.remove('dashboard-typing'), 120);
        }
    });
    window.visualViewport?.addEventListener('resize', () => {
        const keyboardLikelyOpen = window.innerHeight - window.visualViewport.height > 140;
        document.body.classList.toggle(
            'dashboard-typing',
            keyboardLikelyOpen || Boolean(document.activeElement?.matches?.(typingSelector)),
        );
    });
}

export function initDashboardUserNav() {
    if (document.body?.dataset?.dashboardShell !== 'user') return;
    initBack();
    initBottomBar();
}

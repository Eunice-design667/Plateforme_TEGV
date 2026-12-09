import { isInternalLink } from './navigation';

/**
 * Loading screen between two pages. It only shows when the next page is slow to arrive,
 * so fast pages do not flash. The opening of the app is handled in loading-screen.blade.php.
 */
const DELAY = 350;
const GIVE_UP = 20000;

let showTimer;
let hideTimer;

function hide() {
    clearTimeout(showTimer);
    clearTimeout(hideTimer);
    document.getElementById('loading-screen')?.removeAttribute('data-open');
}

function showSoon() {
    hide();
    showTimer = setTimeout(() => {
        document.getElementById('loading-screen')?.setAttribute('data-open', 'waiting');
    }, DELAY);
    // The page never came (cancelled, connection lost): give the screen back.
    hideTimer = setTimeout(hide, GIVE_UP);
}

function staysOnPage(link) {
    const url = new URL(link.href, location.href);

    return url.hash !== '' && url.pathname === location.pathname && url.search === location.search;
}

/** Must run before setupNavigation(), which cancels the clicks to replace the page itself. */
export default function setupLoadingScreen() {
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');

        if (isInternalLink(link, event) && !staysOnPage(link)) {
            showSoon();
        }
    });

    document.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) {
            showSoon();
        }
    });

    // Page restored by the "back" button exactly as it was left, loading screen included.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            hide();
        }
    });
}

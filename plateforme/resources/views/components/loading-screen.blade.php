{{--
    Écran de chargement : à l'ouverture de l'application, puis quand une page tarde
    (resources/js/loading.js). Le script est dans la page pour s'exécuter avant le premier
    affichage, et pour que l'écran se retire même si app.js ne se charge pas.
--}}
<div id="loading-screen" class="loading-screen" role="status">
    <div class="loading-logo">
        <img src="/images/logo-rond.png" alt="" width="112" height="112">
    </div>
    <p class="mt-7 text-3xl font-black tracking-[0.12em] text-white" aria-hidden="true">{{ config('tegv.platform.name') }}</p>
    <p class="mt-1 font-serif text-lg text-gold-300 italic" aria-hidden="true">« {{ config('tegv.platform.meaning') }} »</p>
    <p class="mt-3 text-[11px] font-semibold tracking-[0.2em] text-white/70 uppercase" aria-hidden="true">Temple Évangélique<br>Grâce et Victoire</p>
    <p class="sr-only">Chargement…</p>
</div>
<script>
    (() => {
        const screen = document.getElementById('loading-screen');
        const close = () => {
            // Not the one shown since then, if the member is already going to another page.
            if (screen.dataset.open === 'opening') screen.removeAttribute('data-open');
        };

        try {
            if (sessionStorage.getItem('tegv-ecran-ouverture')) return;
            sessionStorage.setItem('tegv-ecran-ouverture', '1');
        } catch {
            return;
        }

        screen.dataset.open = 'opening';
        // Long enough to be seen, and never longer than 4 seconds on a slow connection.
        const shown = new Promise((resolve) => setTimeout(resolve, 700));
        const loaded = new Promise((resolve) => addEventListener('load', resolve, { once: true }));
        Promise.all([shown, loaded]).then(close);
        setTimeout(close, 4000);
    })();
</script>

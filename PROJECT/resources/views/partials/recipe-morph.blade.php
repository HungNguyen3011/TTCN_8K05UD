{{-- Keep normal links; only a recipe image shared by the two pages animates. --}}
<script>
    (() => {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const pathname = (url) => url && new URL(url, location.origin).pathname;
        let activeImage;
        let activeTransition;

        const morph = (event, otherUrl) => {
            const transition = event.viewTransition;
            if (activeImage) {
                activeImage.style.removeProperty('view-transition-name');
                activeImage = null;
            }
            if (!transition || reducedMotion.matches) return;

            const otherPath = pathname(otherUrl);
            const detail = document.querySelector('[data-recipe-morph-detail]');
            const image = !otherPath ? null : detail
                ? (otherPath === pathname(detail.dataset.recipeMorphDetail)
                    && location.pathname === pathname(detail.dataset.recipeMorphImage) ? detail : null)
                : [...document.querySelectorAll('[data-recipe-morph-image]')]
                    .find((photo) => pathname(photo.dataset.recipeMorphImage) === otherPath);

            if (!image || (event.type === 'pageswap' && (!image.complete || !image.naturalWidth))) return;

            image.style.viewTransitionName = 'recipe-photo';
            activeImage = image;
            activeTransition = transition;
            const clear = () => {
                if (activeTransition !== transition) return;
                image.style.removeProperty('view-transition-name');
                activeImage = null;
            };
            transition.finished.then(clear, clear);
        };

        window.addEventListener('pageswap', (event) => morph(event, event.activation?.entry?.url));
        window.addEventListener('pagereveal', (event) => morph(event, window.navigation?.activation?.from?.url));
    })();
</script>

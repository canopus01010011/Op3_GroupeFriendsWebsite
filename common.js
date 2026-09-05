(() => {
    const nav = document.querySelector('nav');

    if (!nav) return;


    /*
     * =========================================================
     * NORMAL NAVIGATION
     * =========================================================
     *
     * The navigation is intentionally NOT converted into a
     * burger menu here.
     *
     * Chat and other pages can use the same normal navigation.
     */


    /*
     * Close any temporary navigation state if another script
     * happens to add it.
     */
    nav.classList.remove('menu-open');
    nav.classList.remove('mobile-open');


    /*
     * Close navigation-related states when a link is clicked.
     */
    nav.querySelectorAll('a').forEach((link) => {

        link.addEventListener('click', () => {
            nav.classList.remove('menu-open');
            nav.classList.remove('mobile-open');
        });

    });


    /*
     * =========================================================
     * MEMBER CARD CLICK BEHAVIOR
     * =========================================================
     *
     * Keeps the mobile/tablet member-card behavior.
     */

    const profileCards = document.querySelectorAll(
        '.member-cards .member-card'
    );

    profileCards.forEach((card) => {

        card.addEventListener('click', (event) => {

            if (
                event.target.closest(
                    'a, button, input, textarea, select'
                )
            ) {
                return;
            }

            const wasOpen = card.classList.contains('info-open');

            profileCards.forEach((item) => {
                item.classList.remove('info-open');
            });

            if (!wasOpen) {
                card.classList.add('info-open');
            }

        });

    });

})();


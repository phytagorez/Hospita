import { createInertiaApp, router } from '@inertiajs/vue3';

import type { Directive } from 'vue';
import { showError } from '@/lib/alerts';

router.on('error', ({ detail: { errors } }) => {
    const messages = [...new Set(Object.values(errors).flat())].filter(Boolean);
    if (messages.length) showError(messages.join('\n'));
});

let revealObserver: IntersectionObserver | undefined;
const scrollReveal: Directive<HTMLElement> = {
    mounted(element) {
        if (
            typeof IntersectionObserver === 'undefined' ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }

        revealObserver ??= new IntersectionObserver(
            (entries, observer) => {
                for (const entry of entries) {
                    if (!entry.isIntersecting) continue;

                    entry.target.classList.remove('clinic-scroll-pending');
                    observer.unobserve(entry.target);
                }
            },
            { rootMargin: '0px 0px -12px 0px' },
        );

        element.classList.add('clinic-scroll-reveal', 'clinic-scroll-pending');
        revealObserver.observe(element);
    },
    unmounted(element) {
        revealObserver?.unobserve(element);
    },
};

const appName = import.meta.env.VITE_APP_NAME || 'Hospia';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        app.directive('scroll-reveal', scrollReveal);
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#1d4ed8',
    },
});

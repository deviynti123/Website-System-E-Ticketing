/*
 * Animasi muncul saat scroll, dua arah (turun dan naik).
 * Memakai CSS AOS yang sudah ada (atribut data-aos, data-aos-delay, kelas aos-animate),
 * tetapi pemicunya IntersectionObserver: elemen memudar masuk setiap kali tampil
 * dan direset saat keluar layar lewat atas maupun bawah.
 * data-aos-once="true" membuat elemen hanya beranimasi satu kali.
 */
const SHOW_RATIO = 0.08;

export function initReveal({ duration = 800, easing = 'ease-out-cubic' } = {}) {
    document.body.setAttribute('data-aos-duration', String(duration));
    document.body.setAttribute('data-aos-easing', easing);

    const items = [...document.querySelectorAll('[data-aos]')];
    if (!items.length) {
        return;
    }

    items.forEach((el) => el.classList.add('aos-init'));

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('aos-animate'));

        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(({ target, intersectionRatio }) => {
            const once = target.dataset.aosOnce === 'true';

            if (intersectionRatio >= SHOW_RATIO) {
                target.classList.add('aos-animate');

                if (once) {
                    observer.unobserve(target);
                }
            } else if (!once) {
                target.classList.remove('aos-animate');
            }
        });
    }, { threshold: [SHOW_RATIO], rootMargin: '0px 0px -6% 0px' });

    items.forEach((el) => observer.observe(el));
}

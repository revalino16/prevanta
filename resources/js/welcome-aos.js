import 'aos/dist/aos.css';
import AOS from 'aos';

function initAos() {
    try {
        AOS.init({
            duration: 700,
            easing: 'ease-out-cubic',
            once: true,
            offset: 40,
        });
    } catch (err) {
        console.warn('AOS initialization skipped:', err);
    }
}

if (document.readyState === 'complete') {
    initAos();
} else {
    window.addEventListener('load', initAos, { once: true });
}

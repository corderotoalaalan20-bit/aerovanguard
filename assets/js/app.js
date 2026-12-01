document.addEventListener('DOMContentLoaded', () => {
    // 1. Menú móvil dinámico
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            const expanded = navLinks.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', String(expanded));
        });
        navLinks.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => navLinks.classList.remove('open'));
        });
    }

    // 2. Carrusel interactivo con autoplay, teclado y swipe
    const slides = Array.from(document.querySelectorAll('.carousel-slide'));
    const dots = Array.from(document.querySelectorAll('.dot'));
    const prevBtn = document.getElementById('carouselPrev');
    const nextBtn = document.getElementById('carouselNext');
    const hero = document.querySelector('.hero-carousel');
    let current = 0;
    let timer = null;

    function goTo(index) {
        if (!slides.length) return;
        current = (index + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('is-active', i === current));
        dots.forEach((d, i) => d.classList.toggle('is-active', i === current));
    }

    function startAuto() {
        stopAuto();
        if (slides.length > 1) {
            timer = setInterval(() => goTo(current + 1), 6000);
        }
    }
    function stopAuto() {
        if (timer) clearInterval(timer);
    }

    if (prevBtn) prevBtn.addEventListener('click', () => { goTo(current - 1); startAuto(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { goTo(current + 1); startAuto(); });
    dots.forEach(dot => {
        dot.addEventListener('click', () => {
            goTo(Number(dot.dataset.slide || 0));
            startAuto();
        });
    });

    if (hero) {
        hero.addEventListener('mouseenter', stopAuto);
        hero.addEventListener('mouseleave', startAuto);

        let touchStartX = 0;
        hero.addEventListener('touchstart', e => { touchStartX = e.changedTouches[0].screenX; }, { passive: true });
        hero.addEventListener('touchend', e => {
            const diff = e.changedTouches[0].screenX - touchStartX;
            if (Math.abs(diff) > 45) {
                goTo(diff > 0 ? current - 1 : current + 1);
                startAuto();
            }
        });
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight') { goTo(current + 1); startAuto(); }
        if (e.key === 'ArrowLeft') { goTo(current - 1); startAuto(); }
    });
    startAuto();

    // 3. Pestañas interactivas de Anatomía Interior
    const tabButtons = document.querySelectorAll('#interiorTabs .tab-btn');
    const tabPanels = document.querySelectorAll('#interiorTabs .tab-panel');
    tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.tab;
            tabButtons.forEach(b => b.classList.toggle('is-active', b === btn));
            tabPanels.forEach(p => p.classList.toggle('is-active', p.id === 'tab-' + target));
        });
    });

    // 4. Filtro en tiempo real para todas las tablas técnicas
    const filterInput = document.getElementById('tableFilter');
    if (filterInput) {
        filterInput.addEventListener('input', () => {
            const q = filterInput.value.trim().toLowerCase();
            document.querySelectorAll('.filterable-table tbody tr').forEach(tr => {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }

    // 5. Lightbox para ver imágenes en tamaño completo
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightboxImg');
    const lightboxCaption = document.getElementById('lightboxCaption');
    const lightboxClose = document.getElementById('lightboxClose');

    document.querySelectorAll('.lightbox-trigger').forEach(el => {
        el.addEventListener('click', () => {
            if (!lightbox || !lightboxImg) return;
            lightboxImg.src = el.dataset.img || el.getAttribute('src') || '';
            lightboxCaption.textContent = el.dataset.caption || el.getAttribute('alt') || '';
            lightbox.classList.add('open');
            lightbox.setAttribute('aria-hidden', 'false');
        });
    });

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('open');
        lightbox.setAttribute('aria-hidden', 'true');
    }
    if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
    if (lightbox) {
        lightbox.addEventListener('click', e => {
            if (e.target === lightbox) closeLightbox();
        });
    }
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeLightbox();
    });
});

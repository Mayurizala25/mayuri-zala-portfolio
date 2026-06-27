/**
 * Mayuri Zala Portfolio - Frontend Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Menu Toggle
    const mobileToggle = document.getElementById('mobileToggle');
    const navMenu = document.getElementById('navMenu');
    const header = document.querySelector('.header');
    
    if (mobileToggle && navMenu) {
        mobileToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileToggle.classList.toggle('active');
            
            // Toggle hamburger icon animation
            const spans = mobileToggle.querySelectorAll('span');
            if (mobileToggle.classList.contains('active')) {
                spans[0].style.transform = 'rotate(-45deg) translate(-5px, 6px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(45deg) translate(-5px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        });

        // Close menu when links are clicked
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
                mobileToggle.classList.remove('active');
                
                const spans = mobileToggle.querySelectorAll('span');
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            });
        });
    }

    // 2. Intersection Observer for Scroll Fade-In Animations
    const faders = document.querySelectorAll('.fade-in');
    if (faders.length > 0) {
        const appearOptions = {
            threshold: 0.15,
            rootMargin: "0px 0px -50px 0px"
        };
        const appearOnScroll = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('appear');
                    observer.unobserve(entry.target);
                }
            });
        }, appearOptions);

        faders.forEach(fader => {
            appearOnScroll.observe(fader);
        });
    }

    // 3. Active Section Link Indicator on Scroll
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.nav-menu .nav-link');

    function highlightNav() {
        let scrollY = window.scrollY || window.pageYOffset;
        let currentSectionId = 'home'; // default active

        sections.forEach(current => {
            const sectionHeight = current.offsetHeight;
            const sectionTop = current.offsetTop - 160;
            const sectionId = current.getAttribute('id');

            if (scrollY > sectionTop && scrollY <= sectionTop + sectionHeight) {
                currentSectionId = sectionId;
            }
        });

        // Special case for reaching the bottom of the page
        if ((window.innerHeight + scrollY) >= document.documentElement.scrollHeight - 20) {
            currentSectionId = 'contact';
        }

        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === `#${currentSectionId}`) {
                link.classList.add('active');
            }
        });
    }

    if (sections.length > 0 && navLinks.length > 0) {
        window.addEventListener('scroll', highlightNav);
        highlightNav(); // Trigger once on load
    }

    // 3.5. Header Glassmorphism Enhancement on Scroll
    if (header) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
    }

    // 4. Typing Effect for Hero Section
    const typingText = document.getElementById('typing-text');
    if (typingText) {
        const words = [
            "MCA Student",
            "Web Developer",
            "Business Development Executive"
        ];
        let wordIndex = 0;
        let charIndex = 0;
        let isDeleting = false;

        function type() {
            const currentWord = words[wordIndex];
            if (isDeleting) {
                typingText.textContent = currentWord.substring(0, charIndex - 1);
                charIndex--;
            } else {
                typingText.textContent = currentWord.substring(0, charIndex + 1);
                charIndex++;
            }

            let typeSpeed = isDeleting ? 50 : 100;

            if (!isDeleting && charIndex === currentWord.length) {
                typeSpeed = 1500; // Pause at full word
                isDeleting = true;
            } else if (isDeleting && charIndex === 0) {
                isDeleting = false;
                wordIndex = (wordIndex + 1) % words.length;
                typeSpeed = 500; // Pause before next word
            }

            setTimeout(type, typeSpeed);
        }

        // Start typing after a short delay
        setTimeout(type, 1000);
    }

    // 4.5. Scroll parallax for hero background and floating shapes
    const heroGlows = document.querySelectorAll('.hero-glow-1, .hero-glow-2, .hero-glow-3, .hero-particle, .hero-dots-pattern, .hero-dots-pattern-right');
    const heroGraphicWrapper = document.querySelector('.hero-graphic-wrapper');
    window.addEventListener('scroll', () => {
        const scrollY = window.scrollY || window.pageYOffset;
        heroGlows.forEach((element, index) => {
            const speed = 0.02 + (index * 0.01);
            element.style.transform = `translateY(${scrollY * speed}px)`;
        });
        if (heroGraphicWrapper) {
            heroGraphicWrapper.style.transform = `translateY(${scrollY * 0.03}px)`;
        }
    });

    // 4.6. Contact form animation, validation, and AJAX submission
    const contactFormElement = document.getElementById('contactForm');
    const contactStatus = document.getElementById('contactStatus');
    const contactLoading = document.getElementById('contactLoading');
    const submitButton = contactFormElement ? contactFormElement.querySelector('.form-submit') : null;

    if (contactFormElement) {
        contactFormElement.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!contactFormElement.reportValidity()) {
                return;
            }

            const formData = new FormData(contactFormElement);
            const name = formData.get('name')?.toString().trim() || '';
            const email = formData.get('email')?.toString().trim() || '';
            const message = formData.get('message')?.toString().trim() || '';

            if (!name || !email || !message) {
                contactStatus.textContent = 'Please fill in all fields before sending your message.';
                contactStatus.className = 'contact-form-message contact-form-error';
                contactStatus.style.display = 'block';
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                contactStatus.textContent = 'Please enter a valid email address.';
                contactStatus.className = 'contact-form-message contact-form-error';
                contactStatus.style.display = 'block';
                return;
            }

            submitButton?.setAttribute('disabled', 'disabled');
            contactLoading.classList.add('active');
            contactStatus.style.display = 'none';

            try {
                const response = await fetch(contactFormElement.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json'
                    },
                    body: formData,
                });

                const result = await response.json().catch(() => null);
                const responseMessage = result?.message || 'Unable to send the message right now. Please try again later.';
                const isSuccess = result?.success === true;

                contactStatus.textContent = responseMessage;
                contactStatus.className = `contact-form-message ${isSuccess ? 'contact-form-success' : 'contact-form-error'}`;
                contactStatus.style.display = 'block';

                if (isSuccess) {
                    contactFormElement.reset();
                }
            } catch (error) {
                contactStatus.textContent = 'An error occurred while sending your message. Please try again in a few moments.';
                contactStatus.className = 'contact-form-message contact-form-error';
                contactStatus.style.display = 'block';
            } finally {
                submitButton?.removeAttribute('disabled');
                contactLoading.classList.remove('active');
            }
        });
    }

    // 5. Project gallery slider behavior for multiple project screenshots
    const projectGalleries = document.querySelectorAll('.project-gallery');
    projectGalleries.forEach(gallery => {
        const slides = Array.from(gallery.querySelectorAll('.project-slide'));
        const prevButton = gallery.querySelector('.gallery-prev');
        const nextButton = gallery.querySelector('.gallery-next');
        let currentIndex = 0;

        const showSlide = index => {
            slides.forEach((slide, slideIndex) => {
                slide.style.display = slideIndex === index ? 'block' : 'none';
            });

            // update thumbs active state if present
            const card = gallery.closest('.project-card');
            if (card) {
                const thumbs = Array.from(card.querySelectorAll('.project-thumb'));
                thumbs.forEach(t => t.classList.remove('active'));
                const activeThumb = card.querySelector(`.project-thumb[data-index=\"${index}\"]`);
                if (activeThumb) activeThumb.classList.add('active');
            }
        };

        // initialize
        showSlide(0);

        if (prevButton && slides.length > 1) {
            prevButton.addEventListener('click', () => {
                currentIndex = (currentIndex - 1 + slides.length) % slides.length;
                showSlide(currentIndex);
            });
        }

        if (nextButton && slides.length > 1) {
            nextButton.addEventListener('click', () => {
                currentIndex = (currentIndex + 1) % slides.length;
                showSlide(currentIndex);
            });
        }

        // thumbnail click-to-preview
        const parentCard = gallery.closest('.project-card');
        if (parentCard) {
            const thumbs = Array.from(parentCard.querySelectorAll('.project-thumb'));
            thumbs.forEach(thumb => {
                thumb.addEventListener('click', (e) => {
                    const idx = parseInt(thumb.getAttribute('data-index'), 10) || 0;
                    currentIndex = idx;
                    showSlide(currentIndex);
                });
            });
        }
    });

    // Card modal/lightbox for project thumbnails on index
    const cardLightbox = document.getElementById('cardLightbox');
    const cardLightboxImage = document.getElementById('cardLightboxImage');
    const cardLightboxClose = document.getElementById('cardLightboxClose');
    const cardOpenDetails = document.getElementById('cardOpenDetails');
    const cardPrev = document.getElementById('cardPrev');
    const cardNext = document.getElementById('cardNext');

    document.querySelectorAll('.projects-grid .project-card').forEach(card => {
        const openBtn = card.querySelector('.project-info a.btn-primary');
        if (!openBtn) return;
        openBtn.addEventListener('click', (e) => {
            e.preventDefault();
            // gather images from this card
            let imgs = [];
            const gallery = card.querySelectorAll('.project-slide');
            if (gallery && gallery.length) {
                gallery.forEach(img => imgs.push(img.src));
            } else {
                const single = card.querySelector('.project-img');
                if (single && single.src) imgs.push(single.src);
            }

            let current = 0;
            function showCard(index) {
                if (!cardLightbox || !cardLightboxImage) return;
                if (!imgs.length) {
                    // fallback SVG placeholder
                    cardLightboxImage.src = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450"><rect width="100%" height="100%" fill="%23F8FAFC"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="%23072A45" font-family="Arial, Helvetica, sans-serif" font-size="20">No screenshots available</text></svg>';
                } else {
                    cardLightboxImage.src = imgs[(index + imgs.length) % imgs.length];
                }
                cardLightbox.classList.add('active');
                cardLightbox.setAttribute('aria-hidden', 'false');
                // set details link
                const detailHref = openBtn.getAttribute('href') || '#';
                if (cardOpenDetails) cardOpenDetails.setAttribute('href', detailHref);
                current = (index + imgs.length) % imgs.length || 0;
            }

            // handlers
            if (cardPrev) cardPrev.onclick = () => showCard(current - 1);
            if (cardNext) cardNext.onclick = () => showCard(current + 1);
            if (cardLightboxClose) cardLightboxClose.onclick = () => { cardLightbox.classList.remove('active'); cardLightbox.setAttribute('aria-hidden','true'); };
            if (cardLightbox) cardLightbox.addEventListener('click', (ev) => { if (ev.target === cardLightbox) { cardLightbox.classList.remove('active'); cardLightbox.setAttribute('aria-hidden','true'); } });
            document.addEventListener('keydown', (ev) => { if (!cardLightbox.classList.contains('active')) return; if (ev.key === 'Escape') { cardLightbox.classList.remove('active'); cardLightbox.setAttribute('aria-hidden','true'); } if (ev.key === 'ArrowRight') showCard(current + 1); if (ev.key === 'ArrowLeft') showCard(current - 1); });

            showCard(0);
        });
    });

    // Project detail page: banner gallery, thumbs, lightbox, and touch support
    const projectGallery = document.getElementById('projectGallery');
    if (projectGallery) {
        const slides = Array.from(projectGallery.querySelectorAll('.project-slide'));
        const prevBtn = projectGallery.querySelector('.gallery-prev');
        const nextBtn = projectGallery.querySelector('.gallery-next');
        const thumbs = Array.from(document.querySelectorAll('.gallery-thumb'));
        const lightbox = document.getElementById('lightboxBackdrop');
        const lightboxImage = document.getElementById('lightboxImage');
        const lightboxClose = document.getElementById('lightboxClose');
        let current = 0;

        const show = (index) => {
            if (!slides.length) return;
            current = (index + slides.length) % slides.length;
            slides.forEach((s, i) => s.style.display = i === current ? 'block' : 'none');
            thumbs.forEach((t, i) => t.classList.toggle('active', i === current));
        };

        show(0);

        if (prevBtn) prevBtn.addEventListener('click', () => show(current - 1));
        if (nextBtn) nextBtn.addEventListener('click', () => show(current + 1));

        thumbs.forEach(t => t.addEventListener('click', () => show(parseInt(t.dataset.index, 10) || 0)));

        // Lightbox open
        slides.forEach(s => s.addEventListener('click', () => {
            if (!lightbox || !lightboxImage) return;
            lightboxImage.src = s.src;
            lightbox.classList.add('active');
            lightbox.setAttribute('aria-hidden', 'false');
        }));

        if (lightboxClose) lightboxClose.addEventListener('click', () => {
            lightbox.classList.remove('active');
            lightbox.setAttribute('aria-hidden', 'true');
        });

        if (lightbox) {
            lightbox.addEventListener('click', (e) => { if (e.target === lightbox) { lightbox.classList.remove('active'); lightbox.setAttribute('aria-hidden', 'true'); } });
            document.addEventListener('keydown', (e) => {
                if (!lightbox.classList.contains('active')) return;
                if (e.key === 'Escape') { lightbox.classList.remove('active'); lightbox.setAttribute('aria-hidden', 'true'); }
                if (e.key === 'ArrowRight') show(current + 1);
                if (e.key === 'ArrowLeft') show(current - 1);
            });
        }

        // Touch swipe support for banner
        let touchStartX = 0;
        let touchEndX = 0;
        projectGallery.addEventListener('touchstart', (e) => { touchStartX = e.changedTouches[0].screenX; }, {passive: true});
        projectGallery.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            if (Math.abs(touchEndX - touchStartX) > 40) {
                if (touchEndX < touchStartX) show(current + 1); else show(current - 1);
            }
        });
    }

    // 5.5. Dark Mode Toggle persistent switch
    const themeToggle = document.getElementById('themeToggle');
    const currentTheme = localStorage.getItem('theme');
    
    if (currentTheme === 'dark' || (!currentTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.body.classList.add('dark-mode');
        if (themeToggle) {
            const icon = themeToggle.querySelector('i');
            if (icon) icon.className = 'fa-solid fa-sun';
        }
    }
    
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            const icon = themeToggle.querySelector('i');
            if (icon) {
                if (document.body.classList.contains('dark-mode')) {
                    localStorage.setItem('theme', 'dark');
                    icon.className = 'fa-solid fa-sun';
                } else {
                    localStorage.setItem('theme', 'light');
                    icon.className = 'fa-solid fa-moon';
                }
            }
        });
    }

    // 5.6. Scroll-to-Top show/hide and behavior
    const scrollTopBtn = document.getElementById('scrollTopBtn');
    if (scrollTopBtn) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 400) {
                scrollTopBtn.classList.add('active');
            } else {
                scrollTopBtn.classList.remove('active');
            }
        });
        
        scrollTopBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    // 6. Initialize AOS (Animate On Scroll)
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out-cubic',
            once: true,
            offset: 100,
            delay: 0
        });
    }
});

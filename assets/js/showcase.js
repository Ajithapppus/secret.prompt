/* ============================================================================
   SECRET.AI — Interactive Before & After Slider & Dynamic Showcase Logic
   ============================================================================ */

(function () {
    'use strict';

    // Toast notification helper
    const toastEl = document.getElementById('toast');
    let toastTimer = null;

    function showToast(message, isError = false) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.toggle('error', Boolean(isError));
        toastEl.classList.add('show');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toastEl.classList.remove('show');
        }, 2800);
    }

    // Copy to clipboard helper with legacy fallback
    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.top = '-9999px';
            area.style.left = '-9999px';
            document.body.appendChild(area);
            area.select();
            try {
                const ok = document.execCommand('copy');
                document.body.removeChild(area);
                if (ok) resolve(); else reject(new Error('Copy command failed'));
            } catch (err) {
                document.body.removeChild(area);
                reject(err);
            }
        });
    }

    // Header scroll shadow
    const header = document.getElementById('siteHeader');
    function updateHeader() {
        if (!header) return;
        header.classList.toggle('scrolled', window.scrollY > 30);
    }
    window.addEventListener('scroll', updateHeader, { passive: true });
    updateHeader();

    // Mobile nav toggle
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function () {
            const isOpen = mainNav.classList.toggle('open');
            navToggle.classList.toggle('active', isOpen);
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        mainNav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                mainNav.classList.remove('open');
                navToggle.classList.remove('active');
                navToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Active section highlight in nav
    const navLinks = document.querySelectorAll('.main-nav .nav-link');
    const sections = document.querySelectorAll('main section[id]');
    if (sections.length && 'IntersectionObserver' in window) {
        const navObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    const id = entry.target.getAttribute('id');
                    navLinks.forEach(function (lnk) {
                        lnk.classList.toggle('active', lnk.getAttribute('href') === '#' + id);
                    });
                }
            });
        }, { rootMargin: '-40% 0px -50% 0px' });
        sections.forEach(function (sec) { navObserver.observe(sec); });
    }

    // Scroll reveal animations
    const reveals = document.querySelectorAll('.reveal');
    if (reveals.length) {
        if ('IntersectionObserver' in window) {
            const revObs = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        revObs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });
            reveals.forEach(function (el) { revObs.observe(el); });
        } else {
            reveals.forEach(function (el) { el.classList.add('visible'); });
        }
    }

    // Subtle floating gold particles on canvas
    const canvas = document.getElementById('goldParticles');
    if (canvas && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const ctx = canvas.getContext('2d');
        let w = 0, h = 0;
        const particles = [];
        const count = window.innerWidth < 768 ? 22 : 42;

        function resizeCanvas() {
            w = canvas.width = window.innerWidth;
            h = canvas.height = window.innerHeight;
        }
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas, { passive: true });

        for (let i = 0; i < count; i++) {
            particles.push({
                x: Math.random() * w,
                y: Math.random() * h,
                r: Math.random() * 1.6 + 0.5,
                vx: (Math.random() - 0.5) * 0.18,
                vy: -Math.random() * 0.25 - 0.05,
                a: Math.random() * 0.45 + 0.12
            });
        }

        function tick() {
            ctx.clearRect(0, 0, w, h);
            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                if (p.y < -10) { p.y = h + 10; p.x = Math.random() * w; }
                if (p.x < -10) p.x = w + 10;
                if (p.x > w + 10) p.x = -10;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(212, 175, 55, ' + p.a + ')';
                ctx.fill();
            }
            requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }

    // Copy Instagram Profile Link button
    const copyIgBtn = document.getElementById('copyInstagramBtn');
    if (copyIgBtn) {
        copyIgBtn.addEventListener('click', function () {
            const igUrl = copyIgBtn.getAttribute('data-url') || '';
            if (!igUrl) return;
            copyText(igUrl)
                .then(function () { showToast('Instagram link copied to clipboard!'); })
                .catch(function () { showToast('Could not copy link. Please copy manually.', true); });
        });
    }

    // ========================================================================
    // Interactive Before & After Comparison Slider + Dynamic Number Navigation
    // ========================================================================
    const projects = Array.isArray(window.SECRET_AI_PROJECTS) ? window.SECRET_AI_PROJECTS : [];
    const slider = document.getElementById('comparisonSlider');
    if (!slider || projects.length === 0) return;

    const beforeLayer = document.getElementById('beforeLayer');
    const beforeImg = document.getElementById('beforeImage');
    const afterImg = document.getElementById('afterImage');
    const handle = document.getElementById('sliderHandle');
    const loader = document.getElementById('comparisonLoader');

    const activeNumEl = document.getElementById('activeProjectNumber');
    const activeTitleEl = document.getElementById('activeProjectTitle');
    const activeDescEl = document.getElementById('activeProjectDescription');
    const activePromptEl = document.getElementById('activeProjectPrompt');
    const promptProjectNameEl = document.getElementById('promptProjectName');
    const projectHeader = document.getElementById('projectHeader');

    const numberPills = Array.from(document.querySelectorAll('#numberNavList .number-pill'));
    const thumbCards = Array.from(document.querySelectorAll('#thumbnailsStrip .thumb-card'));
    const posButtons = Array.from(document.querySelectorAll('.pos-btn'));

    const prevBtn = document.getElementById('prevProjectBtn');
    const nextBtn = document.getElementById('nextProjectBtn');
    const prevInlineBtn = document.getElementById('prevInlineBtn');
    const nextInlineBtn = document.getElementById('nextInlineBtn');
    const copyPromptBtn = document.getElementById('copyPromptBtn');
    const copyPromptLabel = document.getElementById('copyPromptLabel');

    let currentIndex = 0;
    let currentPercent = 50;
    let isDragging = false;
    let switchRequestId = 0;

    function clamp(val, min, max) {
        return Math.min(Math.max(val, min), max);
    }

    function setSliderPosition(percent, updateQuickBtns) {
        currentPercent = clamp(percent, 0, 100);
        const rightInset = (100 - currentPercent).toFixed(3);
        beforeLayer.style.clipPath = 'inset(0 ' + rightInset + '% 0 0)';
        handle.style.left = currentPercent.toFixed(3) + '%';
        slider.setAttribute('aria-valuenow', String(Math.round(currentPercent)));

        if (updateQuickBtns !== false) {
            posButtons.forEach(function (btn) {
                const target = Number(btn.getAttribute('data-pos'));
                btn.classList.toggle('active', Math.abs(target - currentPercent) < 2);
            });
        }
    }

    function updatePositionFromClientX(clientX) {
        const rect = slider.getBoundingClientRect();
        if (rect.width <= 0) return;
        const pct = ((clientX - rect.left) / rect.width) * 100;
        setSliderPosition(pct);
    }

    function fitAspectRatio(imgEl) {
        if (!imgEl || !imgEl.naturalWidth || !imgEl.naturalHeight) return;
        const ratio = clamp(imgEl.naturalWidth / imgEl.naturalHeight, 1.0, 2.35);
        slider.style.aspectRatio = String(ratio.toFixed(4));
    }

    // Pointer Events (handles Mouse, Touch, and Pen uniformly and smoothly)
    slider.addEventListener('pointerdown', function (e) {
        if (e.button !== undefined && e.button !== 0) return;
        isDragging = true;
        slider.classList.add('is-dragging');
        if (slider.setPointerCapture) {
            try { slider.setPointerCapture(e.pointerId); } catch (_) {}
        }
        updatePositionFromClientX(e.clientX);
    });

    slider.addEventListener('pointermove', function (e) {
        if (!isDragging) return;
        updatePositionFromClientX(e.clientX);
    });

    function endDrag(e) {
        if (!isDragging) return;
        isDragging = false;
        slider.classList.remove('is-dragging');
        if (slider.releasePointerCapture && e && e.pointerId !== undefined) {
            try { slider.releasePointerCapture(e.pointerId); } catch (_) {}
        }
    }
    slider.addEventListener('pointerup', endDrag);
    slider.addEventListener('pointercancel', endDrag);

    // Keyboard accessibility for comparison slider
    slider.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            setSliderPosition(currentPercent - (e.shiftKey ? 10 : 3));
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            setSliderPosition(currentPercent + (e.shiftKey ? 10 : 3));
        } else if (e.key === 'Home') {
            e.preventDefault();
            setSliderPosition(0);
        } else if (e.key === 'End') {
            e.preventDefault();
            setSliderPosition(100);
        }
    });

    // Quick preset positions (After / 50/50 / Before)
    posButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = Number(btn.getAttribute('data-pos'));
            animateSliderTo(target);
        });
    });

    function animateSliderTo(targetPercent) {
        const start = currentPercent;
        const delta = clamp(targetPercent, 0, 100) - start;
        const duration = 320;
        const startTime = performance.now();

        function frame(now) {
            const t = clamp((now - startTime) / duration, 0, 1);
            const eased = 1 - Math.pow(1 - t, 3);
            setSliderPosition(start + delta * eased);
            if (t < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    function preloadImage(src) {
        return new Promise(function (resolve) {
            const img = new Image();
            img.onload = function () { resolve(img); };
            img.onerror = function () { resolve(img); };
            img.src = src;
        });
    }

    function selectProject(index, options) {
        const total = projects.length;
        if (total === 0) return;
        const wrapped = ((index % total) + total) % total;
        const proj = projects[wrapped];
        const reqId = ++switchRequestId;
        currentIndex = wrapped;

        // Highlight number buttons
        numberPills.forEach(function (pill, i) {
            const active = (i === wrapped);
            pill.classList.toggle('active', active);
            pill.setAttribute('aria-selected', active ? 'true' : 'false');
            if (active && pill.scrollIntoView) {
                pill.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        });

        // Highlight thumbnail strip cards
        thumbCards.forEach(function (card, i) {
            card.classList.toggle('active', i === wrapped);
        });

        // Update project metadata smoothly
        if (projectHeader) projectHeader.style.opacity = '0.45';
        loader.classList.add('visible');

        Promise.all([
            preloadImage(proj.before_image_url),
            preloadImage(proj.after_image_url)
        ]).then(function (loaded) {
            if (reqId !== switchRequestId) return;

            const afterPreload = loaded[1];
            afterImg.src = proj.after_image_url;
            afterImg.alt = 'After AI transformation — ' + proj.project_name;
            beforeImg.src = proj.before_image_url;
            beforeImg.alt = 'Before original — ' + proj.project_name;
            fitAspectRatio(afterPreload);

            activeNumEl.textContent = proj.display_label;
            activeTitleEl.textContent = proj.project_name;

            if (proj.description && proj.description.trim() !== '') {
                activeDescEl.textContent = proj.description;
                activeDescEl.classList.remove('is-hidden');
            } else {
                activeDescEl.textContent = '';
                activeDescEl.classList.add('is-hidden');
            }

            activePromptEl.textContent = proj.ai_prompt;
            promptProjectNameEl.textContent = 'Project ' + proj.display_label + ' — ' + proj.project_name;

            // Reset slider to crisp 50/50 split on project change
            setSliderPosition(50);

            if (projectHeader) projectHeader.style.opacity = '1';
            loader.classList.remove('visible');

            // Reset Copy Prompt button state
            if (copyPromptBtn && copyPromptLabel) {
                copyPromptBtn.classList.remove('copied');
                copyPromptLabel.textContent = 'Copy Prompt';
            }

            // Update URL hash so projects are shareable without page reload
            if (!options || options.updateHash !== false) {
                try {
                    history.replaceState(null, '', '#project-' + proj.display_label);
                } catch (_) {}
            }
        });
    }

    // Bind number pills
    numberPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            selectProject(Number(pill.getAttribute('data-index')));
        });
    });

    // Bind thumbnails
    thumbCards.forEach(function (card) {
        card.addEventListener('click', function () {
            const idx = Number(card.getAttribute('data-index'));
            selectProject(idx);
            const target = document.getElementById('projectHeader');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Bind previous & next buttons
    function goPrev() { selectProject(currentIndex - 1); }
    function goNext() { selectProject(currentIndex + 1); }
    if (prevBtn) prevBtn.addEventListener('click', goPrev);
    if (nextBtn) nextBtn.addEventListener('click', goNext);
    if (prevInlineBtn) prevInlineBtn.addEventListener('click', goPrev);
    if (nextInlineBtn) nextInlineBtn.addEventListener('click', goNext);

    // Copy Prompt button
    if (copyPromptBtn && copyPromptLabel) {
        let resetCopyTimer = null;
        copyPromptBtn.addEventListener('click', function () {
            const promptText = activePromptEl ? activePromptEl.textContent.trim() : '';
            if (!promptText) {
                showToast('No AI prompt available for this project.', true);
                return;
            }
            copyText(promptText).then(function () {
                copyPromptBtn.classList.add('copied');
                copyPromptLabel.textContent = 'Copied!';
                showToast('AI Prompt copied to clipboard!');
                if (resetCopyTimer) clearTimeout(resetCopyTimer);
                resetCopyTimer = setTimeout(function () {
                    copyPromptBtn.classList.remove('copied');
                    copyPromptLabel.textContent = 'Copy Prompt';
                }, 2200);
            }).catch(function () {
                showToast('Could not copy prompt. Please select and copy it manually.', true);
            });
        });
    }

    // Fit aspect ratio of initially loaded image
    if (afterImg.complete) {
        fitAspectRatio(afterImg);
    } else {
        afterImg.addEventListener('load', function () { fitAspectRatio(afterImg); }, { once: true });
    }

    // Open direct project if URL has #project-03
    const hashMatch = window.location.hash.match(/^#project-(\d+)$/);
    if (hashMatch) {
        const requestedNum = parseInt(hashMatch[1], 10);
        const matchIdx = projects.findIndex(function (p) { return p.display_number === requestedNum; });
        if (matchIdx > 0) {
            selectProject(matchIdx, { updateHash: false });
        }
    }

    // Preload next image for instant switching
    if (projects.length > 1) {
        setTimeout(function () {
            preloadImage(projects[1].before_image_url);
            preloadImage(projects[1].after_image_url);
        }, 1200);
    }

    setSliderPosition(50);
})();

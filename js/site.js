/* ==========================================================================
   Om Sai Trade Concern - Site Interactivity, Navigation, Forms & Lightbox
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
    initHeaderNavigation();
    initContactAndEnquiryForms();
    initProductFilter();
    initCertificateModal();
});

/**
 * Mobile hamburger toggle, scroll elevation, and active nav link state.
 */
function initHeaderNavigation() {
    const header = document.querySelector('.modern-header');
    const nav = document.querySelector('.modern-nav');
    const toggleBtn = document.querySelector('.nav-toggle');

    if (header) {
        const updateHeaderScroll = () => {
            header.classList.toggle('scrolled', window.scrollY > 12);
        };
        updateHeaderScroll();
        window.addEventListener('scroll', updateHeaderScroll, { passive: true });
    }

    if (nav) {
        const currentFile = window.location.pathname.split('/').pop() || 'index.html';
        nav.querySelectorAll('a').forEach((link) => {
            const href = link.getAttribute('href') || '';
            if (href === currentFile || (currentFile === '' && href === 'index.html')) {
                link.classList.add('active');
                link.setAttribute('aria-current', 'page');
            }
        });
    }

    if (toggleBtn && nav) {
        toggleBtn.addEventListener('click', () => {
            const isOpen = nav.classList.toggle('open');
            toggleBtn.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('click', (event) => {
            if (!nav.classList.contains('open')) return;
            if (!nav.contains(event.target) && !toggleBtn.contains(event.target)) {
                nav.classList.remove('open');
                toggleBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }
}

/**
 * Enhanced AJAX submission for contact-us.html and enquiry.html forms,
 * with URL query pre-selection and graceful error handling.
 */
function initContactAndEnquiryForms() {
    const forms = document.querySelectorAll('form[action="send.php"]');
    if (!forms.length) return;

    // Pre-fill Subject or Message when navigated from product/service cards
    const params = new URLSearchParams(window.location.search);
    const presetSubject = params.get('subject');
    const presetItem = params.get('item');

    if (presetSubject) {
        const subjectEl = document.getElementById('Subject');
        if (subjectEl) {
            const match = Array.from(subjectEl.options).find(
                (opt) => opt.value.toLowerCase() === presetSubject.toLowerCase()
            );
            if (match) subjectEl.value = match.value;
        }
    }

    if (presetItem) {
        const messageEl = document.getElementById('Message');
        if (messageEl && !messageEl.value.trim()) {
            messageEl.value = `Hello, I would like to request more information and a quote regarding: ${presetItem}.`;
        }
    }

    forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            // Allow native HTML5 validation UI if invalid
            if (!form.checkValidity()) {
                return;
            }

            event.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            const successBox = document.getElementById('form-success');
            const errorBox = document.getElementById('form-error');

            if (successBox) successBox.style.display = 'none';
            if (errorBox) errorBox.style.display = 'none';

            if (window.location.protocol === 'file:') {
                showStaticPreviewNotice(form, errorBox);
                return;
            }

            const originalBtnText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Sending...';
            }

            try {
                const formData = new FormData(form);
                formData.set('ajax', '1');

                const response = await fetch(form.getAttribute('action') || 'send.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const rawText = await response.text();
                let payload = null;
                try {
                    payload = JSON.parse(rawText);
                } catch (_) {
                    payload = null;
                }

                // Detect static preview servers (Live Server 405 or raw PHP output)
                if (response.status === 405 || rawText.trim().startsWith('<?php')) {
                    showStaticPreviewNotice(form, errorBox);
                    return;
                }

                // If the PHP server returned HTML instead of JSON, fall back to normal POST submit
                if (!payload) {
                    HTMLFormElement.prototype.submit.call(form);
                    return;
                }

                if (response.ok && payload.ok) {
                    if (successBox) {
                        successBox.textContent = payload.message || 'Thank you! Your message has been sent successfully.';
                        successBox.style.display = 'block';
                        successBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    form.reset();
                } else {
                    const msg = payload.message || 'Unable to send your message right now. Please try again.';
                    if (errorBox) {
                        errorBox.textContent = msg;
                        errorBox.style.display = 'block';
                        errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            } catch (err) {
                if (errorBox) {
                    errorBox.textContent = err && err.message
                        ? err.message
                        : 'Network error while submitting the form. Please email info@omsai-trade.com directly.';
                    errorBox.style.display = 'block';
                    errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalBtnText;
                }
            }
        });
    });
}

/**
 * Show clear guidance and a pre-filled mailto link when previewed on a static server (e.g. VS Code Live Server) without PHP.
 */
function showStaticPreviewNotice(form, errorBox) {
    if (!errorBox) return;

    const name = (form.querySelector('[name="Name"]') || {}).value || '';
    const email = (form.querySelector('[name="Email"]') || {}).value || '';
    const phone = (form.querySelector('[name="Phone"]') || {}).value || '';
    const company = (form.querySelector('[name="Company"]') || {}).value || '';
    const subjectVal = (form.querySelector('[name="Subject"]') || {}).value || 'Website Enquiry';
    const message = (form.querySelector('[name="Message"]') || {}).value || '';

    const mailtoBody = [
        `Name: ${name}`,
        `Email: ${email}`,
        phone ? `Phone: ${phone}` : '',
        company ? `Company: ${company}` : '',
        '',
        message
    ].filter(Boolean).join('\n');

    const mailtoHref = `mailto:info@omsai-trade.com?subject=${encodeURIComponent(`[Om Sai Trade Concern] ${subjectVal}`)}&body=${encodeURIComponent(mailtoBody)}`;

    errorBox.innerHTML = '';
    const text = document.createTextNode(
        'This preview server does not run PHP (send.php requires cPanel or a local PHP server like XAMPP / php -S). '
    );
    const link = document.createElement('a');
    link.href = mailtoHref;
    link.textContent = 'Send via your Email App instead';
    link.style.fontWeight = '700';
    link.style.textDecoration = 'underline';
    errorBox.appendChild(text);
    errorBox.appendChild(link);
    errorBox.style.display = 'block';
    errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

/**
 * Live search filter for the complete product catalog on products.html.
 */
function initProductFilter() {
    const filterInput = document.getElementById('product-catalog-filter');
    const catalogList = document.getElementById('product-catalog-list');
    if (!filterInput || !catalogList) return;

    const items = Array.from(catalogList.querySelectorAll('li'));
    const emptyNotice = document.getElementById('product-filter-empty');

    filterInput.addEventListener('input', () => {
        const query = filterInput.value.trim().toLowerCase();
        let visibleCount = 0;

        items.forEach((item) => {
            const matches = item.textContent.toLowerCase().includes(query);
            item.style.display = matches ? '' : 'none';
            if (matches) visibleCount++;
        });

        if (emptyNotice) {
            emptyNotice.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    });
}

/**
 * Click-to-zoom lightbox for ISO 9001:2000 certificate links.
 */
function initCertificateModal() {
    const certLinks = document.querySelectorAll('.certification a[href$="ISO omsai-2.JPG"]');
    if (!certLinks.length) return;

    const modal = document.createElement('div');
    modal.className = 'cert-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'ISO 9001:2000 Certificate Preview');
    modal.innerHTML = `
        <div class="cert-modal-content">
            <button type="button" class="cert-modal-close" aria-label="Close certificate preview">&times;</button>
            <img src="" alt="Om Sai Trade Concern ISO 9001:2000 Certificate">
        </div>
    `;
    document.body.appendChild(modal);

    const modalImg = modal.querySelector('img');
    const closeBtn = modal.querySelector('.cert-modal-close');

    const closeModal = () => modal.classList.remove('open');

    certLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            modalImg.src = link.getAttribute('href');
            modal.classList.add('open');
        });
    });

    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('open')) {
            closeModal();
        }
    });
}


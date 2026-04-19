/* OnahJonah — main.js  (redesign)
   GSAP + ScrollTrigger — standard scroll, no pinning.
*/

document.addEventListener('DOMContentLoaded', () => {
  gsap.registerPlugin(ScrollTrigger);

  initNav();
  initMobileMenu();
  initHeroAnimation();
  initScrollAnimations();
  initCounters();
  initContactForm();
  initProjectModal();
  initGlowCards();
});

// ─── Navigation ───────────────────────────────────────────────────────────────

function initNav() {
  const nav = document.getElementById('main-nav');

  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 60);
  }, { passive: true });

  document.querySelectorAll('[data-nav]').forEach(el => {
    el.addEventListener('click', () => {
      const target = document.querySelector(el.dataset.nav);
      if (target) target.scrollIntoView({ behavior: 'smooth' });
      document.getElementById('mobile-menu')?.classList.remove('open');
    });
  });
}

// ─── Mobile Menu ──────────────────────────────────────────────────────────────

function initMobileMenu() {
  const menu    = document.getElementById('mobile-menu');
  const burger  = document.getElementById('burger-btn');
  const close   = document.getElementById('menu-close');

  burger?.addEventListener('click', () => menu.classList.add('open'));
  close?.addEventListener('click',  () => menu.classList.remove('open'));
}

// ─── Hero Entrance ────────────────────────────────────────────────────────────

function initHeroAnimation() {
  const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

  tl.from('.hero-available',   { opacity: 0, y: 24, duration: 0.6 })
    .from('.hero-eyebrow',     { opacity: 0, y: 20, duration: 0.5 }, '-=0.3')
    .from('.hero-name-line',   { opacity: 0, y: 60, stagger: 0.12, duration: 0.9 }, '-=0.3')
    .from('.hero-bio',         { opacity: 0, y: 24, duration: 0.6 }, '-=0.5')
    .from('.hero-actions',     { opacity: 0, y: 20, duration: 0.5 }, '-=0.35')
    .from('.hero-social',      { opacity: 0, y: 16, duration: 0.5 }, '-=0.3')
    .from('.hero-card',        { opacity: 0, x: 50, duration: 0.9, ease: 'power3.out' }, '-=0.9')
    .from('.hero-scroll-hint', { opacity: 0, duration: 0.5 }, '-=0.2');
}

// ─── Scroll Animations ────────────────────────────────────────────────────────

function initScrollAnimations() {
  // Individual fade elements
  gsap.utils.toArray('[data-fade]').forEach(el => {
    gsap.from(el, {
      opacity: 0,
      y: 36,
      duration: 0.8,
      ease: 'power2.out',
      scrollTrigger: { trigger: el, start: 'top 87%' },
    });
  });

  // Stagger groups — children animate with stagger
  gsap.utils.toArray('[data-stagger]').forEach(group => {
    const delay = parseFloat(group.dataset.stagger) || 0.1;
    gsap.from(group.children, {
      opacity: 0,
      y: 40,
      stagger: delay,
      duration: 0.75,
      ease: 'power2.out',
      scrollTrigger: { trigger: group, start: 'top 87%' },
    });
  });

  // Slide in from left
  gsap.utils.toArray('[data-slide-left]').forEach(el => {
    gsap.from(el, {
      opacity: 0,
      x: -50,
      duration: 0.9,
      ease: 'power2.out',
      scrollTrigger: { trigger: el, start: 'top 87%' },
    });
  });

  // Slide in from right
  gsap.utils.toArray('[data-slide-right]').forEach(el => {
    gsap.from(el, {
      opacity: 0,
      x: 50,
      duration: 0.9,
      ease: 'power2.out',
      scrollTrigger: { trigger: el, start: 'top 87%' },
    });
  });
}

// ─── Animated Counters ────────────────────────────────────────────────────────

function initCounters() {
  document.querySelectorAll('[data-counter]').forEach(el => {
    const target    = parseFloat(el.dataset.counter);
    const suffix    = el.dataset.suffix || '';
    const isDecimal = target % 1 !== 0;

    ScrollTrigger.create({
      trigger: el,
      start: 'top 85%',
      once: true,
      onEnter() {
        gsap.to({ val: 0 }, {
          val: target,
          duration: 1.8,
          ease: 'power2.out',
          onUpdate() {
            const v = this.targets()[0].val;
            el.textContent = (isDecimal ? v.toFixed(1) : Math.round(v)) + suffix;
          },
        });
      },
    });
  });
}

// ─── Contact Form ─────────────────────────────────────────────────────────────

function initContactForm() {
  const form = document.getElementById('contact-form');
  if (!form) return;

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = form.querySelector('[data-submit-btn]');
    btn.disabled = true;
    btn.textContent = 'Sending…';

    try {
      const resp = await fetch('', { method: 'POST', body: new FormData(form) });
      const json = await resp.json();
      if (json.success) {
        showToast("Message sent! I'll get back to you soon.");
        form.reset();
      } else {
        showToast(json.error || 'Something went wrong. Please try again.');
      }
    } catch {
      showToast('Network error. Please try again.');
    }

    btn.disabled = false;
    btn.textContent = 'Send Message';
  });
}

// ─── Toast ────────────────────────────────────────────────────────────────────

function showToast(msg) {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = msg;
  toast.style.display = 'block';
  toast.style.opacity = '1';
  setTimeout(() => {
    toast.style.opacity = '0';
    setTimeout(() => { toast.style.display = 'none'; toast.style.opacity = '1'; }, 400);
  }, 4000);
}

// ─── Project Modal ────────────────────────────────────────────────────────────

function initProjectModal() {
  const modal     = document.getElementById('project-modal');
  const closeBtn  = document.getElementById('modal-close');
  const dataEl    = document.getElementById('projects-data');
  if (!modal || !dataEl) return;

  const projects = JSON.parse(dataEl.textContent);

  document.querySelectorAll('[data-project-id]').forEach(row => {
    row.addEventListener('click', () => {
      const p = projects.find(x => x.id == row.dataset.projectId);
      if (!p) return;
      renderModal(p);
      modal.classList.add('active');
      document.body.style.overflow = 'hidden';
    });
  });

  closeBtn?.addEventListener('click', close);
  modal.addEventListener('click', e => { if (e.target === modal) close(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

  function close() {
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }

  function renderModal(p) {
    document.getElementById('modal-title').textContent   = p.name;
    document.getElementById('modal-tagline').textContent = p.tagline;
    document.getElementById('modal-desc').textContent    = p.description;
    document.getElementById('modal-role').textContent    = p.role;

    const list = document.getElementById('modal-features');
    list.innerHTML = p.features.map(f =>
      `<li class="modal-feature-item">
        <span class="modal-feature-dot"></span>${f}
      </li>`
    ).join('');

    // Stack tags
    const stackEl = document.getElementById('modal-stack');
    if (stackEl && p.stack) {
      stackEl.innerHTML = p.stack.map(t =>
        `<span class="project-stack-tag">${t}</span>`
      ).join('');
    }

    const link = document.getElementById('modal-link');
    if (p.link && p.link !== '#') {
      link.href = p.link;
      link.style.display = 'inline-flex';
    } else {
      link.style.display = 'none';
    }
  }
}

// ─── Card Glow Effect ─────────────────────────────────────────────────────────

function initGlowCards() {
  document.querySelectorAll('.glow-card').forEach(card => {
    card.addEventListener('mousemove', e => {
      const rect = card.getBoundingClientRect();
      card.style.setProperty('--glow-x', `${e.clientX - rect.left}px`);
      card.style.setProperty('--glow-y', `${e.clientY - rect.top}px`);
    });
  });
}

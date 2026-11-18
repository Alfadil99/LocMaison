(() => {
  const menuButton = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.main-nav');

  if (menuButton && nav) {
    menuButton.addEventListener('click', () => {
      const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
      menuButton.setAttribute('aria-expanded', String(!isOpen));
      menuButton.setAttribute('aria-label', isOpen ? 'Ouvrir le menu' : 'Fermer le menu');
      nav.classList.toggle('is-open', !isOpen);
    });
    nav.addEventListener('click', (event) => {
      if (event.target.closest('a')) {
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'Ouvrir le menu');
        nav.classList.remove('is-open');
      }
    });
  }

  document.querySelectorAll('[data-year]').forEach((node) => {
    node.textContent = new Date().getFullYear();
  });

  const motionReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const revealItems = document.querySelectorAll('.hero-copy, .hero-visual, .intro, .section-heading, .service-card, .service-detail, .contact-form');
  if ('IntersectionObserver' in window && !motionReduced) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });
    revealItems.forEach((item) => {
      item.classList.add('reveal');
      revealObserver.observe(item);
    });
  }

  document.querySelectorAll('.service-card').forEach((card) => {
    card.classList.add('interactive-glow');
    card.addEventListener('pointermove', (event) => {
      const bounds = card.getBoundingClientRect();
      card.style.setProperty('--pointer-x', `${event.clientX - bounds.left}px`);
      card.style.setProperty('--pointer-y', `${event.clientY - bounds.top}px`);
    });
  });

  const form = document.querySelector('#contact-form');
  if (!form) return;

  const feedback = document.querySelector('#form-feedback');
  const fields = ['name', 'email', 'message'];
  const messages = {
    name: 'Veuillez saisir votre nom (2 caractères minimum).',
    email: 'Veuillez saisir une adresse e-mail valide.',
    message: 'Votre message doit contenir au moins 10 caractères.',
  };

  function validateField(field) {
    const error = form.querySelector(`[data-error="${field.name}"]`);
    const value = field.value.trim();
    let valid = value.length > 0;
    if (field.name === 'name') valid = value.length >= 2 && value.length <= 120;
    if (field.name === 'email') valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) && value.length <= 255;
    if (field.name === 'message') valid = value.length >= 10 && value.length <= 5000;
    field.setAttribute('aria-invalid', String(!valid));
    error.textContent = valid ? '' : messages[field.name];
    return valid;
  }

  fields.forEach((name) => {
    const field = form.elements.namedItem(name);
    field.addEventListener('blur', () => validateField(field));
    field.addEventListener('input', () => {
      if (field.hasAttribute('aria-invalid')) validateField(field);
    });
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    feedback.textContent = '';
    feedback.className = 'form-feedback';
    const valid = fields.map((name) => validateField(form.elements.namedItem(name))).every(Boolean);
    if (!valid) {
      form.querySelector('[aria-invalid="true"]')?.focus();
      feedback.textContent = 'Vérifiez les champs signalés avant l’envoi.';
      feedback.classList.add('error');
      return;
    }

    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    button.innerHTML = 'Envoi en cours…';
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(Object.fromEntries(new FormData(form).entries())),
      });
      const result = await response.json();
      if (!response.ok) {
        const firstError = Object.values(result.errors || {}).flat()[0];
        throw new Error(firstError || result.message || 'Une erreur est survenue.');
      }
      feedback.textContent = result.message;
      feedback.classList.add('success');
      form.reset();
      fields.forEach((name) => form.elements.namedItem(name).removeAttribute('aria-invalid'));
    } catch (error) {
      feedback.textContent = error.message || 'Impossible d’envoyer votre message. Réessayez dans un instant.';
      feedback.classList.add('error');
    } finally {
      button.disabled = false;
      button.innerHTML = 'Envoyer mon message <span>→</span>';
    }
  });
})();

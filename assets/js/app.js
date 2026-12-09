/* Origen de la visita para la "Atribución del pedido" de WooCommerce (el checkout de este sitio no pasa por el
   de WordPress, así que su script no la registra). Mismo criterio que WooCommerce: UTM > buscador > sitio que
   enlaza > directo; una visita directa no borra el último origen conocido. checkout.js lo envía con el pedido. */
window.gmxOrigin = (() => {
  const SESSION_MS = 30 * 60 * 1000;
  const read = (store, key) => { try { return JSON.parse(store.getItem(key)) || null; } catch { return null; } };
  const write = (store, key, value) => { try { store.setItem(key, JSON.stringify(value)); } catch {} };
  const now = Date.now();
  const params = new URLSearchParams(location.search);
  const utm = (k) => (params.get('utm_' + k) || '').slice(0, 200);

  let session = read(sessionStorage, 'gmx_session');
  if (!session || now - session.last > SESSION_MS) {
    session = { entry: location.href.slice(0, 500), start: new Date().toISOString().slice(0, 19).replace('T', ' '), pages: 0, count: (read(localStorage, 'gmx_sessions') || 0) + 1 };
    write(localStorage, 'gmx_sessions', session.count);

    let ref = '';
    try { ref = document.referrer ? new URL(document.referrer).hostname : ''; } catch {}
    const external = ref && ref !== location.hostname && !/(^|\.)(mercadopago|mercadolibre|vnforapps|niubiz)\./.test(ref);
    let source = null;
    if (utm('source')) {
      source = { type: 'utm', source: utm('source'), medium: utm('medium'), campaign: utm('campaign'), content: utm('content'), term: utm('term'), id: utm('id') };
    } else if (params.get('gclid')) {
      source = { type: 'utm', source: 'google', medium: 'cpc' };
    } else if (external) {
      const engine = (ref.match(/(?:^|\.)(google|bing|yahoo|duckduckgo|yandex|ecosia)\./) || [])[1];
      source = engine ? { type: 'organic', source: engine, medium: 'organic' } : { type: 'referral', source: ref.replace(/^www\./, ''), medium: 'referral' };
    }
    if (source) {
      write(localStorage, 'gmx_origin', { ...source, referrer: external ? document.referrer.slice(0, 500) : '' });
    } else if (!read(localStorage, 'gmx_origin')) {
      write(localStorage, 'gmx_origin', { type: 'typein', source: '(direct)', medium: '(none)', referrer: '' });
    }
  }
  session.pages += 1;
  session.last = now;
  write(sessionStorage, 'gmx_session', session);

  return () => {
    const ua = navigator.userAgent;
    const device = /iPad|Tablet|(Android(?!.*Mobile))/i.test(ua) ? 'Tablet' : /Mobi|iPhone|Android/i.test(ua) ? 'Mobile' : 'Desktop';
    // Visitante y sesión de GA4 (cookies de Google): el servidor envía la compra a GA4 dentro de esta misma visita.
    const cookie = (name) => (document.cookie.match('(?:^|; )' + name + '=([^;]*)') || [])[1] || '';
    const ga = {
      cid: (cookie('_ga').match(/^GA\d\.\d\.(\d+\.\d+)$/) || [])[1] || '',
      sid: (cookie('_ga_VGZNPKHT7N').match(/^GS\d\.\d\.s?(\d+)/) || [])[1] || '',
    };
    return { ...(read(localStorage, 'gmx_origin') || { type: 'typein', source: '(direct)' }), entry: session.entry, start: session.start, pages: session.pages, count: session.count, device, ua: ua.slice(0, 300), ga };
  };
})();

// Selector de entradas: cantidad y total.
document.querySelectorAll('[data-tickets]').forEach((form) => {
  const qty = form.querySelector('[name="cantidad"]');
  const total = form.querySelector('[data-total]');
  const money = (n) => 'S/ ' + n.toLocaleString('es-PE', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });

  const update = () => {
    const ticket = form.querySelector('[name="entrada"]:checked');
    const max = ticket ? Number(ticket.dataset.max) : 1;
    const value = Math.min(Math.max(1, parseInt(qty.value, 10) || 1), max);
    qty.max = max;
    qty.value = value;
    total.textContent = ticket ? money(Number(ticket.dataset.precio) * value) : '—';
  };

  form.querySelectorAll('[data-qty]').forEach((button) => {
    button.addEventListener('click', () => {
      qty.value = (parseInt(qty.value, 10) || 1) + Number(button.dataset.qty);
      update();
    });
  });
  form.addEventListener('change', update);
  update();
});

// Biografía de cada expositor: la tarjeta abre su ficha; se cierra con la ×, Esc o tocando fuera.
document.addEventListener('click', (e) => {
  const open = e.target.closest('[data-bio-open]');
  if (open) {
    document.getElementById(open.dataset.bioOpen)?.showModal();
    return;
  }
  const dialog = e.target.closest('.ev-bio');
  if (!dialog) return;
  const r = dialog.getBoundingClientRect();
  const outside = e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom; // clic en el fondo oscuro
  if (outside || e.target.closest('[data-bio-close]')) dialog.close();
});

// Video de YouTube: se carga solo al hacer clic.
document.querySelectorAll('[data-youtube]').forEach((el) => {
  el.addEventListener('click', () => {
    const iframe = document.createElement('iframe');
    iframe.src = `https://www.youtube-nocookie.com/embed/${el.dataset.youtube}?autoplay=1`;
    iframe.title = el.dataset.title || 'Video';
    iframe.allow = 'autoplay; encrypted-media; picture-in-picture';
    iframe.allowFullscreen = true;
    el.replaceChildren(iframe);
  }, { once: true });
});



// Carrusel del home: se desliza con el dedo (scroll-snap nativo), flechas y puntos.
// Avanza solo cada 6 s; se detiene mientras la persona interactúa, si la pestaña no está visible
// o si pidió reducir movimiento.
document.querySelectorAll('[data-carousel]').forEach((carousel) => {
  const track = carousel.querySelector('[data-carousel-track]');
  const slides = [...track.children];
  const dots = [...carousel.querySelectorAll('[data-carousel-dot]')];
  if (slides.length < 2) return;

  const current = () => Math.round(track.scrollLeft / track.clientWidth);
  const go = (i) => track.scrollTo({ left: ((i + slides.length) % slides.length) * track.clientWidth });

  carousel.querySelector('[data-carousel-prev]')?.addEventListener('click', () => go(current() - 1));
  carousel.querySelector('[data-carousel-next]')?.addEventListener('click', () => go(current() + 1));
  dots.forEach((dot, i) => dot.addEventListener('click', () => go(i)));

  // Los puntos se actualizan como mucho una vez por cuadro (el scroll dispara muchos eventos por cuadro)
  // y solo cuando cambia la diapositiva.
  let shown = 0;
  let frame = 0;
  track.addEventListener('scroll', () => {
    if (frame) return;
    frame = requestAnimationFrame(() => {
      frame = 0;
      const i = current();
      if (i === shown) return;
      shown = i;
      dots.forEach((dot, k) => dot.setAttribute('aria-current', String(k === i)));
    });
  }, { passive: true });

  // Teclado: flechas cuando el foco está dentro del carrusel.
  carousel.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); go(current() + 1); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(current() - 1); }
  });

  // Galerías (data-carousel-manual): solo se mueven cuando la persona lo pide.
  if (carousel.hasAttribute('data-carousel-manual')) return;

  const pauseButton = carousel.querySelector('[data-carousel-pause]');
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
    pauseButton?.remove(); // no avanza solo: no hay nada que pausar
    return;
  }
  // Dos razones para no avanzar: la persona lo pausó (manda siempre) o está interactuando ahora.
  let stopped = false;
  let paused = false;
  const pause = () => { paused = true; };
  const resume = () => { paused = stopped; };
  pauseButton?.addEventListener('click', () => {
    stopped = !stopped;
    paused = stopped;
    pauseButton.setAttribute('aria-pressed', String(stopped));
    pauseButton.setAttribute('aria-label', stopped ? 'Reanudar el carrusel' : 'Pausar el carrusel');
  });
  // Solo el mouse pausa al pasar por encima (en táctil no hay "salir" y quedaría pausado).
  carousel.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') pause(); });
  carousel.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse') resume(); });
  carousel.addEventListener('focusin', pause);
  carousel.addEventListener('focusout', resume);
  track.addEventListener('touchstart', pause, { passive: true });
  track.addEventListener('touchend', () => setTimeout(resume, 4000), { passive: true });
  // Tampoco avanza cuando no está en pantalla (la persona bajó a ver los eventos): no hay nada que mover ni repintar.
  let onScreen = true;
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => { onScreen = entry.isIntersecting; }, { threshold: 0.3 }).observe(carousel);
  }
  setInterval(() => {
    if (!paused && onScreen && document.visibilityState === 'visible') go(current() + 1);
  }, 6000);
});

// Próximos eventos (home): los selectores de tipo y ciudad filtran las tarjetas al instante, sin recargar.
// Sin JavaScript son un formulario normal; aquí se evita el envío, se actualiza la dirección (para
// compartirla) y se muestran solo las tarjetas que coinciden.
document.querySelectorAll('[data-agenda]').forEach((agenda) => {
  const form = agenda.querySelector('[data-filter-form]');
  if (!form) return;
  const selects = [...form.querySelectorAll('[data-filter]')];
  const items = [...agenda.querySelectorAll('.agenda__item')];
  const status = agenda.querySelector('[data-filter-status]');
  const count = agenda.querySelector('[data-filter-count]');
  const empty = agenda.querySelector('[data-filter-empty]');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const lower = (s) => s.trim().toLowerCase();

  function apply() {
    let shown = 0;
    items.forEach((item) => {
      const show = selects.every((s) => !s.value || item.dataset[s.dataset.filter] === lower(s.value));
      // Las que entran aparecen con un fundido corto (solo opacidad si se pidió reducir movimiento).
      if (show && item.hidden) {
        item.animate(reduced ? { opacity: [0, 1] } : { opacity: [0, 1], transform: ['translateY(8px)', 'none'] },
          { duration: 220, easing: 'cubic-bezier(.2, .8, .2, 1)' });
      }
      item.hidden = !show;
      if (show) shown += 1;
    });
    const filtered = selects.some((s) => s.value);
    selects.forEach((s) => s.classList.toggle('is-set', Boolean(s.value)));
    status.hidden = !filtered;
    count.textContent = `${shown} de ${items.length} eventos`;
    empty.hidden = shown > 0;
    const params = new URLSearchParams();
    selects.forEach((s) => { if (s.value) params.set(s.name, s.value); });
    history.replaceState(null, '', `${location.pathname}${params.toString() ? `?${params}` : ''}#eventos`);
  }

  form.addEventListener('change', apply);
  form.addEventListener('submit', (e) => { e.preventDefault(); apply(); });
  agenda.querySelectorAll('[data-filter-reset]').forEach((link) => link.addEventListener('click', (e) => {
    e.preventDefault();
    selects.forEach((s) => { s.value = ''; });
    apply();
    selects[0].focus({ preventScroll: true });
  }));
});

// Programa largo (más de 4 puntos): se muestran los primeros y el botón al final de la lista abre el resto en su lugar.
// Sin JavaScript se ve completo.
document.querySelectorAll('.ev-timeline[data-collapsible]').forEach((list) => {
  const button = document.querySelector(`[aria-controls="${list.id}"]`);
  if (!button) return;
  const more = button.textContent;
  list.setAttribute('data-collapsed', '');
  button.addEventListener('click', () => {
    const open = list.hasAttribute('data-collapsed');
    list.toggleAttribute('data-collapsed', !open);
    button.setAttribute('aria-expanded', String(open));
    button.textContent = open ? 'Ver menos' : more;
    // Los puntos que aparecen entran con un fundido corto, en su lugar dentro de la misma lista.
    if (open) {
      list.querySelectorAll('.is-extra').forEach((li) => li.animate({ opacity: [0, 1] }, { duration: 240, easing: 'ease-out' }));
    }
  });
});

// Suscripción del footer: se envía sin recargar y el resultado aparece debajo del botón.
document.querySelectorAll('[data-subscribe]').forEach((form) => {
  const input = form.querySelector('[name="correo"]');
  const status = form.querySelector('.subscribe__status');
  const button = form.querySelector('button');
  const say = (text, kind) => { status.textContent = text; status.className = `subscribe__status is-${kind}`; };
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!input.checkValidity()) { say('Escribe un correo válido.', 'error'); input.focus(); return; }
    button.disabled = true;
    try {
      const response = await fetch('/cms/wp-json/gmx/v1/suscribir', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ correo: input.value.trim(), web: form.elements.web.value }),
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(data.message || 'No pudimos registrar tu correo. Inténtalo de nuevo.');
      form.reset();
      say('¡Listo! Te avisaremos de los próximos eventos.', 'ok');
      window.fbq?.('track', 'Lead', { content_name: 'Suscripción a próximos eventos' }); // Meta: dejó su correo
    } catch (error) {
      say(error.message, 'error');
    } finally {
      button.disabled = false;
    }
  });
});

// Analítica (GA4 vía Tag Manager): pasos del embudo que ocurren con un clic.
const track = (event, ecommerce) => {
  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push({ ecommerce: null });
  window.dataLayer.push({ event, ecommerce: { currency: 'PEN', ...ecommerce } });
};
// Elige un evento en la lista del home (o en "Otros eventos").
document.addEventListener('click', (e) => {
  const card = e.target.closest('a')?.closest('[data-ga-item]');
  if (!card) return;
  const item = JSON.parse(card.dataset.gaItem);
  track('select_item', { item_list_id: 'proximos_eventos', item_list_name: 'Próximos eventos', items: [item] });
});
// Píxel de Meta: cada botón envía el evento estándar de lo que hace (Meta no adivina con sus "clics detectados").
const meta = (event, data = {}) => window.fbq?.('track', event, data);

// Agregar al carrito (GA4 add_to_cart + Meta AddToCart): la entrada y la cantidad que van al checkout.
const addToCart = (item, quantity) => {
  track('add_to_cart', { value: item.price * quantity, items: [{ ...item, quantity }] });
  meta('AddToCart', {
    content_type: 'product',
    content_ids: [item.item_id],
    content_name: item.item_name,
    contents: [{ id: item.item_id, quantity, item_price: item.price }],
    num_items: quantity,
    value: item.price * quantity,
    currency: 'PEN',
  });
};
// "Continuar" en la compra del evento: entrada y cantidad elegidas.
document.querySelectorAll('[data-ga-items]').forEach((form) => {
  form.addEventListener('submit', () => {
    const ticket = form.querySelector('[name="entrada"]:checked') || form.querySelector('[name="entrada"]');
    const items = JSON.parse(form.dataset.gaItems);
    const item = ticket && items[ticket.value];
    if (!item) return;
    addToCart(item, Math.max(1, parseInt(form.querySelector('[name="cantidad"]')?.value, 10) || 1));
  });
});
// "Comprar {zona}" en las zonas del evento: una entrada de esa zona.
document.addEventListener('click', (e) => {
  const link = e.target.closest('[data-cart-item]');
  if (link) addToCart(JSON.parse(link.dataset.cartItem), 1);
});
// Cualquier enlace a WhatsApp (botón flotante, footer, preguntas, pedido): Meta "Contact".
document.addEventListener('click', (e) => {
  if (e.target.closest('a[href*="wa.me/"]')) meta('Contact');
});

/* Franja de promoción: cuenta regresiva hasta el cierre de la etapa de precio; al llegar a cero se oculta. */
const promo = document.querySelector('[data-promo-end]');
if (promo) {
  const end = Date.parse(promo.dataset.promoEnd);
  const units = Object.fromEntries([...promo.querySelectorAll('[data-unit]')].map((el) => [el.dataset.unit, el]));
  const pad = (n) => String(n).padStart(2, '0');
  const tick = () => {
    const left = Math.max(0, Math.floor((end - Date.now()) / 1000));
    if (!left) {
      promo.hidden = true;
      return;
    }
    const values = { d: Math.floor(left / 86400), h: Math.floor((left % 86400) / 3600), m: Math.floor((left % 3600) / 60), s: left % 60 };
    for (const [unit, el] of Object.entries(units)) {
      el.firstElementChild.textContent = pad(values[unit]);
    }
    units.d.hidden = values.d === 0;
    setTimeout(tick, 1000 - (Date.now() % 1000)); // al cambio de cada segundo
  };
  tick();
  promo.addEventListener('click', () => {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ ecommerce: null });
    window.dataLayer.push({ event: 'select_promotion', ecommerce: { promotion_id: promo.dataset.promoId, promotion_name: promo.dataset.promoName, creative_slot: 'franja_superior' } });
  });
}

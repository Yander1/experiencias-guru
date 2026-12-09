// Checkout en 3 pasos: entrada → asistentes → datos y pago.
(() => {
  const form = document.querySelector('[data-checkout]');
  if (!form) return;

  const config = JSON.parse(document.getElementById('checkout-config').textContent);
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const money = (n) => 'S/ ' + n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const listEs = (items) => (Intl.ListFormat ? new Intl.ListFormat('es', { type: 'conjunction' }).format(items) : items.join(', '));
  const storeKey = 'gmx-checkout-' + config.evento;
  // Espera a que la persona deje de escribir antes de hacer el trabajo (cada llamada reinicia la espera).
  const debounce = (fn, ms) => {
    let timer;
    return (...args) => { clearTimeout(timer); timer = setTimeout(() => fn(...args), ms); };
  };
  // Con "reducir movimiento" activado, los desplazamientos son directos.
  const motion = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

  const saved = (() => {
    try { return JSON.parse(sessionStorage.getItem(storeKey)) || {}; } catch { return {}; }
  })();

  const state = {
    step: 1,
    entrada: config.entrada,
    cantidad: config.cantidad,
    asistentes: Array.isArray(saved.asistentes) ? saved.asistentes : [],
    pagador: 'pagador' in saved ? saved.pagador : 0,
    abierto: 0,
    cupon: null,
  };

  const ticket = () => config.entradas.find((t) => t.id === state.entrada) || config.entradas[0];
  const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;

  /* ---------------- Validación ---------------- */

  const rules = {
    required: (v) => v.trim() !== '',
    email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()),
    phone: (v) => {
      const d = v.replace(/[\s()-]/g, '');
      return /^(\+?51)?9\d{8}$/.test(d) || /^\+\d{8,15}$/.test(d);
    },
    dni: (v) => /^\d{8}$/.test(v.trim()),
    ruc: (v) => /^(10|15|16|17|20)\d{9}$/.test(v.trim()),
  };
  const messages = {
    required: 'Completa este campo.',
    email: 'Ingresa un correo válido.',
    phone: 'Ingresa un celular válido de 9 dígitos.',
    dni: 'El DNI tiene 8 dígitos.',
    ruc: 'El RUC tiene 11 dígitos y empieza con 10 o 20.',
    consent: 'Debes aceptar los términos para continuar.',
  };

  function validateInput(input) {
    let ok;
    let message;
    if (input.type === 'checkbox') {
      ok = input.checked;
      message = messages.consent;
    } else {
      const rule = input.dataset.rule || 'required';
      const filled = rules.required(input.value);
      ok = filled && rules[rule](input.value);
      message = filled ? messages[rule] : messages.required;
    }
    input.setAttribute('aria-invalid', String(!ok));
    const error = input.closest('.field')?.querySelector('.field__error');
    if (error) error.textContent = ok ? '' : message;
    return ok;
  }

  function validateIn(root) {
    const invalid = $$('input[required]', root).filter((i) => !i.closest('[hidden]')).filter((i) => !validateInput(i));
    if (invalid.length) {
      invalid[0].scrollIntoView({ behavior: motion, block: 'center' });
      invalid[0].focus({ preventScroll: true });
    }
    return invalid.length === 0;
  }

  // Datos de un asistente que faltan o están mal (sin marcar errores): la barra los cuenta para guiar.
  const attendeeMissing = (a = {}) => ['nombre', 'apellido', 'ocupacion'].filter((k) => !rules.required(a[k] || '')).length
    + (rules.email(a.correo || '') ? 0 : 1) + (rules.phone(a.telefono || '') ? 0 : 1);
  const attendeeComplete = (a) => Boolean(a) && attendeeMissing(a) === 0;

  // Sugerencia para correos mal escritos (gmial.com → gmail.com).
  const DOMAINS = ['gmail.com', 'hotmail.com', 'outlook.com', 'yahoo.com', 'icloud.com', 'live.com', 'hotmail.es', 'yahoo.es', 'outlook.es'];
  function distance(a, b) {
    const d = Array.from({ length: a.length + 1 }, (_, i) => [i, ...Array(b.length).fill(0)]);
    for (let j = 1; j <= b.length; j++) d[0][j] = j;
    for (let i = 1; i <= a.length; i++) {
      for (let j = 1; j <= b.length; j++) {
        d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
      }
    }
    return d[a.length][b.length];
  }
  function suggestEmail(value) {
    const match = value.trim().toLowerCase().match(/^([^@\s]+)@([^@\s]+)$/);
    if (!match || DOMAINS.includes(match[2])) return null;
    let best = null;
    let bestDistance = 3;
    DOMAINS.forEach((domain) => {
      const dist = distance(match[2], domain);
      if (dist < bestDistance) { best = domain; bestDistance = dist; }
    });
    return best ? `${match[1]}@${best}` : null;
  }
  function showEmailSuggestion(input) {
    const field = input.closest('.field');
    $('.field__suggest', field)?.remove();
    const suggestion = suggestEmail(input.value);
    if (!suggestion) return;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'field__suggest';
    button.innerHTML = '¿Quisiste decir <strong></strong>?';
    $('strong', button).textContent = suggestion;
    button.addEventListener('click', () => {
      input.value = suggestion;
      input.dispatchEvent(new Event('input', { bubbles: true }));
      validateInput(input);
      button.remove();
    });
    field.append(button);
  }

  form.addEventListener('focusout', (e) => {
    const input = e.target;
    if (input.matches('input[required]') && input.value !== '') validateInput(input);
    if (input.type === 'email') showEmailSuggestion(input);
    if (input.closest('.attendee')) {
      collectAttendees();
      refreshAttendees();
    }
  });
  // Un campo con error se revalida al dejar de escribir, no en cada tecla (el mensaje no parpadea mientras se corrige).
  const revalidate = debounce((input) => { if (input.getAttribute('aria-invalid') === 'true') validateInput(input); }, 250);
  form.addEventListener('input', (e) => {
    const input = e.target;
    if (input.getAttribute('aria-invalid') === 'true') revalidate(input);
    if (input.dataset.buyer) delete input.dataset.auto;
    if (input.matches('#c-dni, #c-ruc')) input.value = input.value.replace(/\D/g, '');
    if (state.step === 2) updateBar(); // la barra cuenta los datos que faltan
    save();
  });

  /* ---------------- Paso 1: entrada y cantidad ---------------- */

  const qty = $('#cantidad');

  function setQuantity(value) {
    const max = ticket().max;
    state.cantidad = Math.min(Math.max(1, parseInt(value, 10) || 1), max);
    qty.value = state.cantidad;
    qty.max = max;
    $('[data-qty="-1"]').disabled = state.cantidad <= 1;
    $('[data-qty="1"]').disabled = state.cantidad >= max;
    $('[data-qty-hint]').textContent = state.cantidad >= max ? `Máximo ${max} por compra.` : '';
    updateSummary();
    requote();
  }

  $$('[data-qty]').forEach((button) => {
    button.addEventListener('click', () => setQuantity(state.cantidad + Number(button.dataset.qty)));
  });
  qty.addEventListener('change', () => setQuantity(qty.value));
  $$('input[name="entrada"][type="radio"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      state.entrada = Number(radio.value);
      setQuantity(state.cantidad);
    });
  });

  /* ---------------- Paso 2: asistentes (acordeón) ---------------- */

  const attendeeFields = [
    { name: 'nombre', label: 'Nombre', type: 'text', auto: 'given-name' },
    { name: 'apellido', label: 'Apellido', type: 'text', auto: 'family-name' },
    { name: 'correo', label: 'Correo', type: 'email', auto: 'email', rule: 'email', full: true, placeholder: 'nombre@correo.com' },
    { name: 'telefono', label: 'Teléfono', type: 'tel', auto: 'tel', rule: 'phone', placeholder: '987 654 321' },
    { name: 'ocupacion', label: 'Ocupación / Profesión', type: 'text', auto: 'organization-title' },
  ];
  const attendeesBox = $('[data-attendees]');

  function collectAttendees() {
    $$('.attendee', attendeesBox).forEach((card) => {
      const data = {};
      attendeeFields.forEach((f) => { data[f.name] = $(`[name="${f.name}"]`, card).value.trim(); });
      state.asistentes[Number(card.dataset.index)] = data;
    });
  }

  function attendeeCard(i) {
    const single = state.cantidad === 1;
    const last = i === state.cantidad - 1;
    const card = document.createElement('fieldset');
    card.className = 'attendee' + (single ? ' attendee--single' : '');
    card.dataset.index = i;
    card.innerHTML = `
      <legend class="visually-hidden">Participante ${i + 1}</legend>
      <div class="attendee__head">
        <button class="attendee__toggle" type="button" data-attendee-toggle aria-expanded="false" aria-controls="attendee-${i}" ${single ? 'disabled' : ''}>
          <span class="attendee__num" aria-hidden="true">${i + 1}</span>
          <span class="attendee__title">
            <strong>Participante ${i + 1}</strong>
            <small data-attendee-status></small>
          </span>
        </button>
        ${i === 0 ? `<label class="switch switch--sm">
          <input type="checkbox" data-payer>
          <span class="switch__track" aria-hidden="true"></span>
          Soy quien paga
        </label>` : ''}
      </div>
      <div class="attendee__body" id="attendee-${i}">
        <div class="fields">
          ${attendeeFields.map((f) => `
            <div class="field${f.full ? ' field--full' : ''}">
              <label for="a${i}-${f.name}">${f.label} <abbr title="obligatorio">*</abbr></label>
              <input id="a${i}-${f.name}" name="${f.name}" type="${f.type}" autocomplete="${i === 0 ? f.auto : 'off'}" enterkeyhint="next"
                     ${f.type === 'tel' ? 'inputmode="tel"' : ''} ${f.rule ? `data-rule="${f.rule}"` : ''}
                     ${f.placeholder ? `placeholder="${f.placeholder}"` : ''} required>
              <small class="field__error"></small>
            </div>`).join('')}
        </div>
        ${last ? '' : '<button class="btn btn--dark btn--sm attendee__next" type="button" data-attendee-next>Siguiente participante <span aria-hidden="true">→</span></button>'}
      </div>`;
    const data = state.asistentes[i] || {};
    attendeeFields.forEach((f) => { $(`[name="${f.name}"]`, card).value = data[f.name] || ''; });
    if (i === 0) $('[data-payer]', card).checked = state.pagador === 0;
    return card;
  }

  function renderAttendees() {
    collectAttendees();
    // "Soy quien paga" solo existe en el primer participante.
    if (state.pagador !== null && state.pagador !== 0) state.pagador = 0;
    const firstIncomplete = Array.from({ length: state.cantidad }, (_, i) => i).find((i) => !attendeeComplete(state.asistentes[i]));
    state.abierto = firstIncomplete ?? 0;
    attendeesBox.replaceChildren(...Array.from({ length: state.cantidad }, (_, i) => attendeeCard(i)));
    refreshAttendees();
  }

  function refreshAttendees() {
    let complete = 0;
    $$('.attendee', attendeesBox).forEach((card) => {
      const i = Number(card.dataset.index);
      const data = state.asistentes[i];
      const done = attendeeComplete(data);
      const open = i === state.abierto || state.cantidad === 1;
      if (done) complete++;
      card.classList.toggle('is-complete', done);
      card.classList.toggle('is-open', open);
      $('.attendee__body', card).hidden = !open;
      $('[data-attendee-toggle]', card).setAttribute('aria-expanded', String(open));
      $('[data-attendee-status]', card).textContent = open ? '' : (done ? `${data.nombre} ${data.apellido} · ${data.correo}` : 'Pendiente');
    });
    $('[data-attendee-progress]').textContent = state.cantidad > 1 ? `${complete}/${state.cantidad} listos` : '';
  }

  function openAttendee(i, { focus = true } = {}) {
    collectAttendees();
    state.abierto = i;
    refreshAttendees();
    const card = $(`.attendee[data-index="${i}"]`, attendeesBox);
    if (!focus || !card) return;
    card.scrollIntoView({ behavior: motion, block: 'start' });
    const empty = $$('input[required]', card).find((input) => input.value === '') || $('input[name="nombre"]', card);
    empty.focus({ preventScroll: true });
  }

  attendeesBox.addEventListener('click', (e) => {
    const card = e.target.closest('.attendee');
    if (!card) return;
    const i = Number(card.dataset.index);
    if (e.target.closest('[data-attendee-toggle]')) {
      openAttendee(state.abierto === i ? -1 : i, { focus: state.abierto !== i });
    }
    if (e.target.closest('[data-attendee-next]')) {
      if (!validateIn(card)) return;
      collectAttendees();
      const next = Array.from({ length: state.cantidad }, (_, k) => k).find((k) => k > i && !attendeeComplete(state.asistentes[k]));
      openAttendee(next ?? i + 1);
    }
  });

  attendeesBox.addEventListener('change', (e) => {
    if (!e.target.matches('[data-payer]')) return;
    state.pagador = e.target.checked ? 0 : null;
    save();
  });

  /* ---------------- Paso 3: comprador, factura, cupón y términos ---------------- */

  const buyerFields = $('[data-buyer-fields]');
  const payerCard = $('[data-payer-card]');

  function prefillBuyer() {
    const payer = state.pagador !== null ? state.asistentes[state.pagador] : null;
    $$('[data-buyer]').forEach((input) => {
      if (payer && (input.value === '' || input.dataset.auto === '1')) {
        input.value = payer[input.dataset.buyer] || '';
        input.dataset.auto = '1';
      } else if (!payer && input.dataset.auto === '1') {
        input.value = '';
        delete input.dataset.auto;
      }
    });
    // Si quien paga es un asistente, no repetimos sus datos: solo se muestra una tarjeta.
    const autofilled = payer && $$('[data-buyer]').every((input) => input.dataset.auto === '1');
    payerCard.hidden = !autofilled;
    buyerFields.hidden = Boolean(autofilled);
    if (autofilled) {
      $('[data-payer-initial]').textContent = payer.nombre.charAt(0).toUpperCase();
      $('[data-payer-name]').textContent = `${payer.nombre} ${payer.apellido}`;
      $('[data-payer-contact]').textContent = `${payer.correo} · ${payer.telefono}`;
    }
  }

  $('[data-payer-edit]').addEventListener('click', () => {
    payerCard.hidden = true;
    buyerFields.hidden = false;
    $('#c-nombres').focus();
  });

  // RUC → razón social y domicilio fiscal desde SUNAT (consulta en nuestro servidor; quedan editables).
  const rucInput = $('#c-ruc');
  const rucStatus = $('[data-ruc-status]');
  const rucTargets = { razon_social: $('#c-razon'), domicilio: $('#c-domicilio') };
  let rucLookup = '';
  function setRucStatus(text, kind = '') {
    rucStatus.textContent = text;
    rucStatus.className = 'field__status' + (kind ? ` is-${kind}` : '');
  }
  // RUC: se consulta a SUNAT cuando el número quedó quieto, no en cada estado intermedio de 11 dígitos.
  const lookupRucSoon = debounce(() => lookupRuc(), 400);
  async function lookupRuc() {
    const ruc = rucInput.value.trim();
    if (!rules.ruc(ruc) || ruc === rucLookup) return;
    rucLookup = ruc;
    setRucStatus('Buscando en SUNAT…');
    try {
      const response = await fetch(`${config.api}/ruc/${ruc}`, { headers: { Accept: 'application/json' } });
      const data = await response.json().catch(() => ({}));
      if (rucInput.value.trim() !== ruc) return; // lo cambiaron mientras buscábamos
      if (!response.ok) {
        // Sin servicio: se llenan a mano sin alarmar. RUC inexistente: se avisa.
        setRucStatus(response.status === 404 ? data.message : '', response.status === 404 ? 'error' : '');
        return;
      }
      Object.entries(rucTargets).forEach(([key, input]) => {
        if (input.value === '' || input.dataset.auto === '1') {
          input.value = data[key] || '';
          input.dataset.auto = '1';
          if (input.value) validateInput(input);
        }
      });
      const active = !data.estado || data.estado === 'ACTIVO';
      setRucStatus(active ? 'Datos de SUNAT ✓ Revísalos antes de confirmar.' : `Este RUC figura como ${data.estado.toLowerCase()} en SUNAT.`, active ? 'ok' : 'error');
    } catch {
      setRucStatus('');
    }
  }
  rucInput.addEventListener('input', () => {
    rucInput.value = rucInput.value.replace(/\D/g, ''); // también al pegar "20611 810360"
    if (rucInput.value.length === 11) lookupRucSoon();
    else if (rucLookup) {
      // RUC distinto: se limpian solo los datos que llenó la consulta, no lo que escribieron.
      rucLookup = '';
      setRucStatus('');
      Object.values(rucTargets).forEach((input) => {
        if (input.dataset.auto === '1') { input.value = ''; delete input.dataset.auto; }
      });
    }
  });
  Object.values(rucTargets).forEach((input) => input.addEventListener('input', () => { delete input.dataset.auto; }));

  const invoiceToggle = $('[data-factura]');
  invoiceToggle.addEventListener('change', () => {
    $('[data-factura-fields]').hidden = !invoiceToggle.checked;
    if (invoiceToggle.checked) $('#c-ruc').focus();
  });

  const consent = $('input[data-rule="consent"]');
  const couponInput = $('#c-cupon');
  const couponButton = $('[data-coupon]');
  const couponMsg = $('[data-coupon-msg]');


  function setCouponMessage(text, kind) {
    couponMsg.textContent = text;
    couponMsg.className = 'coupon__msg' + (kind ? ` is-${kind}` : '');
  }

  // Cupón en porcentaje: "−10%"; de monto fijo: "−S/ 29.90".
  const couponLabel = (c) => (c.porcentaje ? `−${Number(c.porcentaje).toLocaleString('es-PE')}%` : `−${money(c.descuento)}`);

  async function applyCoupon(code) {
    couponButton.disabled = true;
    try {
      const quote = await api('/cotizar', {
        entrada: state.entrada, cantidad: state.cantidad, cupon: code, correo: $('#c-correo').value,
      });
      state.cupon = { code: quote.cupon, descuento: quote.descuento, porcentaje: quote.porcentaje };
      couponInput.value = quote.cupon;
      couponInput.readOnly = true;
      couponButton.textContent = 'Quitar';
      setCouponMessage(`Cupón aplicado: ${couponLabel(state.cupon)}`, 'ok');
    } catch (error) {
      state.cupon = null;
      couponInput.readOnly = false;
      couponButton.textContent = 'Aplicar';
      setCouponMessage(error.message, 'error');
    } finally {
      couponButton.disabled = false;
      updateSummary();
    }
  }

  function removeCoupon() {
    state.cupon = null;
    couponInput.readOnly = false;
    couponInput.value = '';
    couponButton.textContent = 'Aplicar';
    setCouponMessage('');
    updateSummary();
  }

  couponButton.addEventListener('click', () => {
    if (state.cupon) return removeCoupon();
    const code = couponInput.value.trim();
    if (!code) return setCouponMessage('Escribe el código de tu cupón.', 'error');
    applyCoupon(code);
  });
  couponInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { e.preventDefault(); couponButton.click(); }
  });

  // Si cambia la entrada o la cantidad, el descuento se recalcula.
  let requoteTimer;
  function requote() {
    if (!state.cupon) return;
    clearTimeout(requoteTimer);
    requoteTimer = setTimeout(() => applyCoupon(state.cupon.code), 300);
  }

  /* ---------------- Resumen y barra fija ---------------- */

  const barAction = $('[data-bar-action]');

  function total() {
    const subtotal = ticket().precio * state.cantidad;
    return Math.max(0, subtotal - (state.cupon ? state.cupon.descuento : 0));
  }

  function updateSummary() {
    const t = ticket();
    const subtotal = t.precio * state.cantidad;
    const saving = t.oferta ? (t.regular - t.precio) * state.cantidad : 0;

    $('[data-total-btn]').textContent = money(total());
    $('[data-next-total]').textContent = money(total());

    // Tarjeta del paso 1 (visible al cerrarlo): qué zona, cuántas y cuánto, con etiquetas.
    const zone = $('[data-pick-zone]');
    if (zone) zone.textContent = t.nombre;
    // Con una entrada el total ya es el precio; con varias se muestra el precio de cada una.
    $('[data-pick-qty]').textContent = state.cantidad > 1
      ? `${plural(state.cantidad, 'entrada', 'entradas')} × ${money(t.precio)}`
      : '1 entrada';
    // Precio tachado = lo que costaría sin oferta ni cupón; el total ya incluye ambos.
    $('[data-pick-regular]').textContent = saving > 0 || state.cupon ? money(subtotal + saving) : '';
    $('[data-pick-coupon]').textContent = state.cupon ? `Cupón ${state.cupon.code} ${couponLabel(state.cupon)}` : '';
    $('[data-pick-total]').textContent = money(total());
    updateBar();
  }

  function updateBar() {
    $('[data-bar-total]').textContent = money(total());
    // Orientación en la barra fija del celular: en qué paso está y, en asistentes, cuántos datos faltan.
    $('[data-bar-detail]').textContent = `· Paso ${state.step} de 3 · ${plural(state.cantidad, 'entrada', 'entradas')}`;
    let missing = 0;
    if (state.step === 2) {
      collectAttendees();
      for (let i = 0; i < state.cantidad; i++) missing += attendeeMissing(state.asistentes[i]);
    }
    barAction.textContent = missing
      ? `Completa ${missing} ${missing === 1 ? 'dato' : 'datos'}`
      : ['Continuar', 'Continuar al pago', submitLabel()][state.step - 1];
    $('[data-submit-label]').textContent = submitLabel();
    if (card.bin) loadInstallments(); // el total cambió: las cuotas se recalculan
  }

  barAction.addEventListener('click', () => {
    if (state.step === 3) form.requestSubmit();
    else $(`[data-next="${state.step}"]`).click();
  });

  function updateStepSummaries() {
    const t = ticket();
    $('[data-step="1"] h2').textContent = state.step > 1 || !config.variable ? 'Tu entrada' : 'Elige tu entrada';
    const names = state.asistentes.slice(0, state.cantidad)
      .filter(attendeeComplete)
      .map((a) => `${a.nombre} ${a.apellido}`);
    $('[data-summary="2"]').textContent = listEs(names);
  }

  /* ---------------- Navegación entre pasos ---------------- */

  // Analítica (GA4 vía Tag Manager): la entrada y cantidad actuales en formato de ecommerce.
  function track(event, extra = {}) {
    const base = config.ga && config.ga[state.entrada];
    if (!base) return;
    const item = { ...base, quantity: state.cantidad };
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ ecommerce: null });
    window.dataLayer.push({ event, ...extra.top, ecommerce: { currency: 'PEN', value: Math.round(total() * 100) / 100, items: [item], ...extra.ecommerce } });
    // Píxel de Meta: elegir cómo pagar es su "AddPaymentInfo".
    if (event === 'add_payment_info' && window.fbq) {
      window.fbq('track', 'AddPaymentInfo', { content_type: 'product', content_ids: [item.item_id], value: Math.round(total() * 100) / 100, currency: 'PEN' });
    }
  }
  // Cada paso es un evento propio para que el embudo de GA4 lo use directamente.
  const stepEvents = { 2: 'checkout_asistentes', 3: 'checkout_datos_pago' };
  let furthest = 1;

  function goTo(step, { scroll = true } = {}) {
    // Avanzar a un paso nuevo se registra una vez (volver atrás y regresar no lo duplica).
    if (step > furthest) {
      furthest = step;
      if (stepEvents[step]) track(stepEvents[step]);
    }
    state.step = step;
    $$('[data-step]').forEach((section) => {
      const n = Number(section.dataset.step);
      section.classList.toggle('is-active', n === step);
      section.classList.toggle('is-done', n < step);
      section.classList.toggle('is-locked', n > step);
      $('.step__body', section).hidden = n !== step;
      const edit = $('.step__edit', section);
      if (edit) edit.hidden = n >= step;
    });
    $$('[data-step-dot]').forEach((dot) => {
      const n = Number(dot.dataset.stepDot);
      dot.classList.toggle('is-active', n === step);
      dot.classList.toggle('is-done', n < step);
      $('button', dot).disabled = n >= step;
    });
    updateStepSummaries();
    updateBar();
    if (scroll) {
      const section = $(`[data-step="${step}"]`);
      section.scrollIntoView({ behavior: motion, block: 'start' });
      $('h2', section).focus({ preventScroll: true });
    }
  }

  function backTo(step) {
    collectAttendees();
    goTo(step);
  }

  $('[data-next="1"]').addEventListener('click', () => {
    renderAttendees();
    goTo(2);
  });
  $('[data-next="2"]').addEventListener('click', () => {
    collectAttendees();
    refreshAttendees(); // el contador "x/N listos" refleja lo último que se escribió
    save();
    const pending = Array.from({ length: state.cantidad }, (_, i) => i).find((i) => !attendeeComplete(state.asistentes[i]));
    if (pending !== undefined) {
      openAttendee(pending, { focus: false });
      validateIn($(`.attendee[data-index="${pending}"]`, attendeesBox));
      return;
    }
    prefillBuyer();
    goTo(3);
    // Si "Soy quien paga" ya completó sus datos, solo falta el DNI: el cursor va directo ahí.
    // Se enfoca al terminar el desplazamiento: enfocar antes lo cancela.
    if (!payerCard.hidden && !$('#c-dni').value) {
      // Si no hubo nada que desplazar, "scrollend" no llega: el tiempo de respaldo lo cubre.
      let done = false;
      const focusDni = () => {
        if (done) return;
        done = true;
        window.removeEventListener('scrollend', focusDni);
        $('#c-dni').focus({ preventScroll: true });
      };
      if (motion === 'smooth') {
        window.addEventListener('scrollend', focusDni, { once: true });
        setTimeout(focusDni, 900);
      } else {
        focusDni();
      }
    }
  });
  $('[data-edit-card]').addEventListener('click', () => backTo(1));
  $$('[data-edit]').forEach((button) => button.addEventListener('click', () => backTo(Number(button.dataset.edit))));
  $$('[data-goto]').forEach((button) => button.addEventListener('click', () => backTo(Number(button.dataset.goto))));

  /* ---------------- Mercado Pago: tarjeta y Yape dentro del checkout ----------------
     El HTML y los estilos son los del plugin de Mercado Pago para WooCommerce. Aquí se montan los campos
     seguros de Mercado Pago (iframes: los datos de la tarjeta no pasan por nuestro servidor) y se crea el
     token de un solo uso con el que el servidor cobra. */

  const mpMethods = Object.fromEntries((config.pagos || []).filter((p) => p.mp).map((p) => [p.id, p.mp]));
  const mpKey = Object.values(mpMethods)[0]?.llave;
  const mp = mpKey && window.MercadoPago ? new window.MercadoPago(mpKey, { locale: 'es-PE' }) : null;
  const card = { fields: null, bin: '', method: null, issuer: '' };
  const selectedPay = () => form.querySelector('input[name="pago"]:checked')?.value || '';
  const selectedMp = () => mpMethods[selectedPay()] || null;
  function submitLabel() {
    return selectedMp() || selectedPay() === 'niubiz' ? 'Pagar' : 'Confirmar pedido';
  }

  // Mensajes de error con los componentes del plugin (<input-helper>).
  function mpHelper(id, message) {
    const helper = document.getElementById(id);
    if (!helper) return;
    if (message) {
      const text = helper.querySelector('.mp-helper-message');
      if (text) text.textContent = message;
    }
    helper.style.display = message ? 'flex' : 'none';
    helper.closest('.mp-checkout-custom-card-row, .mp-checkout-custom-card-column')
      ?.querySelector('.mp-checkout-custom-card-input, .mp-checkout-custom-security-code-input')
      ?.classList.toggle('mp-error', Boolean(message));
  }

  function mountCard() {
    if (!mp || card.fields || !document.getElementById('form-checkout__cardNumber-container')) return;
    const style = {
      fontSize: '16px',
      fontFamily: '"Proxima Nova", -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
      color: 'rgba(0, 0, 0, 0.9)',
      placeholderColor: 'rgba(0, 0, 0, 0.45)',
    };
    card.fields = {
      number: mp.fields.create('cardNumber', { placeholder: '1234 1234 1234 1234', style }).mount('form-checkout__cardNumber-container'),
      expiration: mp.fields.create('expirationDate', { placeholder: 'MM/AA', style }).mount('form-checkout__expirationDate-container'),
      cvv: mp.fields.create('securityCode', { placeholder: 'Ej.: 123', style }).mount('form-checkout__securityCode-container'),
    };
    // Como el plugin: el formulario aparece cuando los campos seguros están listos.
    const reveal = () => {
      $('.mp-checkout-custom-load')?.classList.add('mp-display-none');
      $('#mp-checkout-custom-root')?.classList.remove('mp-hidden', 'mp-display-none');
    };
    card.fields.number.on('ready', reveal);
    setTimeout(reveal, 4000); // por si el aviso de "listo" no llega
    const helpers = { number: 'mp-card-number-helper', expiration: 'mp-expiration-date-helper', cvv: 'mp-security-code-helper' };
    Object.entries(card.fields).forEach(([name, field]) => {
      field.on('validityChange', ({ errorMessages }) => mpHelper(helpers[name], errorMessages?.length ? 'Revisa este dato.' : ''));
    });
    card.fields.number.on('binChange', async ({ bin }) => {
      card.bin = bin || '';
      card.method = null;
      card.issuer = '';
      const container = document.getElementById('form-checkout__cardNumber-container');
      container.classList.remove('mp-card-icon-detected');
      if (card.bin) {
        try {
          const { results } = await mp.getPaymentMethods({ bin: card.bin });
          card.method = results[0] || null;
          card.issuer = card.method?.issuer?.id || '';
          const settings = card.method?.settings?.[0];
          if (settings) {
            card.fields.number.update({ settings: settings.card_number });
            card.fields.cvv.update({ settings: settings.security_code }); // Amex usa 4 dígitos
          }
          if (card.method?.secure_thumbnail) {
            container.style.setProperty('--card-brand-icon', `url("${card.method.secure_thumbnail}")`, 'important');
            container.classList.add('mp-card-icon-detected');
            $('#mp-detected-card-announcement').textContent = card.method.name || '';
          }
        } catch {}
      }
      loadInstallments();
    });
  }

  // Cuotas: solo con tarjeta de crédito, con los textos que devuelve Mercado Pago.
  let installmentsRequest = 0;
  async function loadInstallments() {
    const box = document.getElementById('mp-checkout-custom-installments-card');
    if (!box || !mp) return;
    const select = document.getElementById('form-checkout__installments');
    const request = ++installmentsRequest;
    if (!card.method || card.method.payment_type_id !== 'credit_card') {
      box.style.display = 'none';
      select.replaceChildren();
      return;
    }
    try {
      const [result] = await mp.getInstallments({ amount: String(total()), bin: card.bin, paymentTypeId: 'credit_card' });
      if (request !== installmentsRequest) return;
      const costs = result?.payer_costs || [];
      card.issuer = result?.issuer?.id || card.issuer;
      select.replaceChildren(...costs.map((c) => new Option(c.recommended_message, c.installments)));
      box.style.display = costs.length > 1 ? 'block' : 'none';
    } catch {
      box.style.display = 'none';
    }
  }

  function showPayPanel() {
    const id = selectedPay();
    $$('[data-mp-panel]').forEach((panel) => { panel.hidden = panel.dataset.mpPanel !== id; });
    if (mpMethods[id]?.tipo === 'tarjeta') mountCard();
    updateBar();
  }
  form.addEventListener('change', (e) => { if (e.target.name === 'pago') showPayPanel(); });

  /** Token de Mercado Pago para el método elegido; null si se paga por otro medio. */
  async function mpPayment() {
    const method = selectedMp();
    if (!method) return null;
    if (!mp) throw new Error('No pudimos cargar Mercado Pago. Recarga la página e inténtalo de nuevo.');
    const session_id = window.MP_DEVICE_SESSION_ID || '';
    if (method.tipo === 'yape') {
      const phone = ($('#checkout__yapePhoneNumber')?.value || '').replace(/\D/g, '');
      const codeInputs = $$('.mp-yape-code-input');
      const otp = codeInputs.map((i) => i.value).join('');
      if (!/^9\d{8}$/.test(phone) || !/^\d{6}$/.test(otp)) {
        throw new Error('Ingresa el celular de tu Yape y el código de aprobación de 6 dígitos.');
      }
      try {
        const yape = await mp.yape({ otp, phoneNumber: phone }).create();
        return { token: yape.id, session_id };
      } catch {
        codeInputs.forEach((i) => { i.value = ''; });
        throw new Error('Yape no aceptó el celular o el código. Genera un código nuevo en tu app e inténtalo otra vez.');
      }
    }
    const holder = $('#form-checkout__cardholderName');
    mpHelper('mp-card-holder-name-helper', holder.value.trim() ? '' : 'Complétalo como aparece en la tarjeta.');
    if (!card.method) mpHelper('mp-card-number-helper', 'Revisa el número de tarjeta.');
    if (!holder.value.trim() || !card.method) {
      $('#mp-checkout-custom-root').scrollIntoView({ behavior: motion, block: 'center' });
      throw new Error('Completa los datos de tu tarjeta.');
    }
    let token;
    try {
      token = await mp.fields.createCardToken({
        cardholderName: holder.value.trim(),
        identificationType: 'DNI',
        identificationNumber: value('#c-dni'),
      });
    } catch {
      throw new Error('Revisa los datos de la tarjeta: número, vencimiento y código de seguridad.');
    }
    return {
      token: token.id,
      payment_method_id: card.method.id,
      payment_type_id: card.method.payment_type_id,
      issuer: card.issuer,
      installments: Number(document.getElementById('form-checkout__installments')?.value) || 1,
      session_id,
    };
  }

  /* ---------------- Envío ---------------- */

  async function api(path, body) {
    let response;
    try {
      response = await fetch(config.api + path, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
      });
    } catch {
      throw new Error('No pudimos conectar. Revisa tu internet e inténtalo de nuevo.');
    }
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || 'Algo salió mal. Inténtalo de nuevo.');
    return data;
  }

  const value = (selector) => $(selector).value.trim();

  function payload() {
    return {
      evento: config.evento,
      entrada: state.entrada,
      cantidad: state.cantidad,
      cupon: state.cupon ? state.cupon.code : '',
      asistentes: state.asistentes.slice(0, state.cantidad),
      pagador: state.pagador,
      comprador: {
        dni: value('#c-dni'),
        nombres: value('#c-nombres'),
        apellidos: value('#c-apellidos'),
        correo: value('#c-correo'),
        celular: value('#c-celular'),
      },
      factura: invoiceToggle.checked,
      ruc: value('#c-ruc'),
      razon_social: value('#c-razon'),
      domicilio_fiscal: value('#c-domicilio'),
      pago: selectedPay(),
      acepta: consent.checked,
      website: form.elements.website.value,
    };
  }

  /* ---------------- Niubiz: su ventana de pago se abre en el mismo checkout ----------------
     El servidor crea el pedido y la sesión de Niubiz; aquí se abre la ventana oficial (VisanetCheckout) y,
     al pagar, la autorización va a la API del plugin de Niubiz, que marca el pedido como pagado. */

  let niubizOrder = null; // pedido ya creado: si la persona cierra la ventana y vuelve a pagar, se reutiliza

  function loadScript(src) {
    return new Promise((resolve, reject) => {
      if (window.VisanetCheckout) return resolve();
      const script = document.createElement('script');
      script.src = src;
      script.onload = resolve;
      script.onerror = () => reject(new Error('No pudimos cargar Niubiz. Revisa tu conexión e inténtalo de nuevo.'));
      document.head.append(script);
    });
  }

  async function payWithNiubiz(n) {
    await loadScript(n.js);
    return new Promise((resolve, reject) => {
      window.VisanetCheckout.configure({
        sessiontoken: n.sessiontoken,
        channel: 'web',
        merchantid: n.merchantid,
        purchasenumber: n.purchasenumber,
        amount: n.amount,
        merchantlogo: n.merchantlogo,
        merchantname: '',
        formbuttoncolor: n.formbuttoncolor,
        showamount: n.showamount,
        timeouturl: n.timeouturl,
        action: n.action,
      });
      window.VisanetCheckout.configuration.complete = async (params) => {
        try {
          const response = await fetch(n.api, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...params, id: n.purchasenumber, callback: n.action }),
          });
          const data = await response.json();
          if (data.error) throw new Error(data.message || 'Niubiz no aprobó el pago.');
          try { sessionStorage.removeItem(storeKey); } catch {}
          window.location.assign(data.callback); // página del pedido con sus entradas
          resolve();
        } catch (error) {
          reject(new Error(error.message || 'No pudimos confirmar el pago. Escríbenos por WhatsApp antes de volver a intentarlo.'));
        }
      };
      window.VisanetCheckout.configuration.cancel = () => {
        reject(new Error('Cerraste la ventana de pago. Tu pedido sigue reservado: toca "Pagar" para intentarlo de nuevo.'));
      };
      window.VisanetCheckout.open();
    });
  }

  let sending = false;
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (state.step < 3) {
      $(`[data-next="${state.step}"]`).click();
      return;
    }
    if (sending || !validateIn($('[data-step="3"]'))) return;

    const buttons = [$('[data-submit]'), barAction];
    const formError = $('[data-form-error]');
    formError.hidden = true;
    sending = true;
    buttons.forEach((b) => { b.disabled = true; b.classList.add('is-loading'); });
    try {
      const data = payload();
      track('add_payment_info', { ecommerce: { payment_type: data.pago, ...(data.cupon ? { coupon: data.cupon } : {}) } });
      const snapshot = JSON.stringify(data);
      let result;
      if (data.pago === 'niubiz' && niubizOrder?.snapshot === snapshot) {
        // Mismo pedido, nueva sesión de Niubiz (la anterior pudo vencer al cerrar la ventana).
        result = { ...(await api(`/pedido/${niubizOrder.id}/niubiz`, { clave: niubizOrder.clave })), url: niubizOrder.url };
      } else {
        result = await api('/pedido', { ...data, mp: await mpPayment(), origen: window.gmxOrigin ? window.gmxOrigin() : null });
      }
      if (result.niubiz) {
        niubizOrder = { snapshot, id: result.niubiz.purchasenumber, clave: result.niubiz.clave, url: result.url };
        await payWithNiubiz(result.niubiz);
        return;
      }
      try { sessionStorage.removeItem(storeKey); } catch {}
      window.location.assign(result.url); // Página del pedido (o Mercado Pago, si se paga con su billetera).
    } catch (error) {
      formError.textContent = error.message;
      formError.hidden = false;
      formError.scrollIntoView({ behavior: motion, block: 'center' });
      sending = false;
      buttons.forEach((b) => { b.disabled = false; b.classList.remove('is-loading'); });
    }
  });

  /* ---------------- Guardado en la pestaña ---------------- */

  let saveTimer;
  function save() {
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
      collectAttendees();
      try {
        sessionStorage.setItem(storeKey, JSON.stringify({ asistentes: state.asistentes, pagador: state.pagador }));
      } catch {}
    }, 200);
  }

  /* ---------------- Inicio ---------------- */

  showPayPanel();
  setQuantity(state.cantidad);
  if (config.variable && !config.elegida) {
    goTo(1, { scroll: false }); // Con varias zonas y ninguna elegida, primero se elige la entrada.
  } else {
    // Con una sola entrada, o con la zona ya elegida en la página del evento, no hay nada que elegir: el paso 1
    // queda listo y se empieza por los asistentes. Su resumen sigue a la vista para cambiar la zona o la cantidad.
    renderAttendees();
    goTo(2, { scroll: false });
  }
})();

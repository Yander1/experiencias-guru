/* Registro de ventas del equipo comercial (/ventas): ingreso, formulario de la venta ya cobrada y lista de ventas.
   Todo va a /cms/wp-json/gmx/v1/ventas con el token de la sesión (vence en 12 horas). */
(() => {
  const API = '/cms/wp-json/gmx/v1/ventas';
  const KEY = 'gmx_ventas_sesion';
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const money = (n) => 'S/ ' + Number(n || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);

  let session = null;
  try { session = JSON.parse(localStorage.getItem(KEY)); } catch {}
  let tickets = [];

  async function api(path, { method = 'GET', body } = {}) {
    let response;
    try {
      response = await fetch(API + path, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-GMX-Token': session?.token || '' },
        body: body ? JSON.stringify(body) : undefined,
      });
    } catch {
      throw new Error('No pudimos conectar. Revisa tu internet e inténtalo de nuevo.');
    }
    const data = await response.json().catch(() => ({}));
    if (response.status === 401 && path !== '/login') {
      logout('Tu sesión venció. Vuelve a ingresar.');
      throw new Error('Tu sesión venció. Vuelve a ingresar.');
    }
    if (!response.ok) throw new Error(data.message || 'Algo salió mal. Inténtalo de nuevo.');
    return data;
  }

  /* ---------------- Ingreso ---------------- */

  const login = $('[data-login]');
  const app = $('[data-app]');
  const loginForm = $('[data-login-form]');
  const loginError = $('[data-login-error]');

  function logout(message = '') {
    session = null;
    try { localStorage.removeItem(KEY); } catch {}
    app.hidden = true;
    login.hidden = false;
    loginError.textContent = message;
    loginError.hidden = !message;
  }

  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const button = $('[type=submit]', loginForm);
    loginError.hidden = true;
    button.disabled = true;
    try {
      session = await api('/login', { method: 'POST', body: { usuario: loginForm.usuario.value, clave: loginForm.clave.value } });
      try { localStorage.setItem(KEY, JSON.stringify(session)); } catch {}
      loginForm.clave.value = '';
      await start();
    } catch (error) {
      loginError.textContent = error.message;
      loginError.hidden = false;
    } finally {
      button.disabled = false;
    }
  });
  $('[data-logout]').addEventListener('click', () => logout());

  async function start() {
    const data = await api('/catalogo');
    session = { ...session, ...data.vendedor };
    $('[data-user-name]').textContent = session.nombre;
    $('[data-list-label]').textContent = session.equipo ? 'Ventas del equipo' : 'Mis ventas';
    tickets = data.entradas;
    fillTickets();
    fillMedios(data.medios);
    login.hidden = true;
    app.hidden = false;
  }

  /* ---------------- Pestañas ---------------- */

  $$('[data-tab]').forEach((tab) => tab.addEventListener('click', () => {
    $$('[data-tab]').forEach((t) => { t.classList.toggle('is-active', t === tab); t.setAttribute('aria-selected', String(t === tab)); });
    $$('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== tab.dataset.tab; });
    if (tab.dataset.tab === 'lista') loadList();
  }));

  /* ---------------- Registrar venta ---------------- */

  const form = $('[data-sale]');
  const select = $('[data-ticket-select]');
  const qty = form.cantidad;
  const amount = form.monto;
  const attendees = $('[data-attendees]');
  const copy = $('[data-copy]');
  const formError = $('[data-form-error]');
  let touched = false;

  const fields = [['nombre', 'Nombre', 'text', true], ['apellido', 'Apellido', 'text', true], ['correo', 'Correo', 'email', true], ['telefono', 'Teléfono', 'tel', false], ['ocupacion', 'Ocupación', 'text', false]];
  const ticket = () => tickets.find((t) => String(t.id) === select.value);

  function fillTickets() {
    // El nombre del evento va en cada opción: con la lista cerrada se sigue viendo qué evento es.
    select.innerHTML = '<option value="">Elige el evento y la entrada…</option>' + tickets.map((t) => {
      const stock = t.stock === null ? '' : t.stock > 0 ? ` · quedan ${t.stock}` : ' · agotada';
      return `<option value="${t.id}"${t.stock === 0 ? ' disabled' : ''}>${esc(t.evento)}${t.entrada ? ' — ' + esc(t.entrada) : ''} · ${money(t.precio)}${stock}</option>`;
    }).join('');
    update();
  }

  function fillMedios(medios) {
    $('[data-medios]').insertAdjacentHTML('beforeend', Object.entries(medios).map(([value, label]) =>
      `<label class="option option--pay"><input type="radio" name="medio" value="${esc(value)}" required><span class="option__info"><span class="option__name">${esc(label)}</span></span></label>`).join(''));
  }

  function count() { return Math.max(1, Math.min(50, parseInt(qty.value, 10) || 1)); }

  function update() {
    const t = ticket();
    const n = count();
    const max = t && t.stock !== null ? Math.max(1, t.stock) : 50;
    if (n > max) qty.value = max;
    const list = t ? t.precio * count() : 0;
    $('[data-stock]').textContent = t && t.stock !== null ? `Quedan ${t.stock} de esta entrada` : '';
    $('[data-list-price]').textContent = t ? `Precio de lista: ${money(list)}. Escribe lo que realmente cobraste.` : '';
    if (!touched && t) amount.value = list.toFixed(2);
    $('[data-total-btn]').textContent = money(parseFloat(String(amount.value).replace(',', '.')) || 0);
    renderAttendees();
  }

  function renderAttendees() {
    const n = count();
    const current = $$('.attendee', attendees);
    if (current.length === n) return;
    // Conserva lo escrito al cambiar la cantidad.
    const values = current.map((el) => Object.fromEntries(fields.map(([k]) => [k, $(`[data-f="${k}"]`, el).value])));
    attendees.innerHTML = Array.from({ length: n }, (_, i) => {
      const a = values[i] || {};
      return `<div class="attendee"><p class="attendee__title">Participante ${i + 1}</p><div class="fields">${fields.map(([k, label, type, required]) =>
        `<div class="field"><label for="a${i}-${k}">${label}${required ? ' <abbr title="obligatorio">*</abbr>' : ' (opcional)'}</label><input id="a${i}-${k}" data-f="${k}" type="${type}" value="${esc(a[k])}"${required ? ' required' : ''}${type === 'email' ? ' autocapitalize="off"' : ''}></div>`).join('')}</div></div>`;
    }).join('');
    syncCopy();
  }

  function syncCopy() {
    const first = $('.attendee', attendees);
    if (!copy.checked || !first) return;
    const map = { nombre: 'comprador.nombres', apellido: 'comprador.apellidos', correo: 'comprador.correo', telefono: 'comprador.celular' };
    Object.entries(map).forEach(([k, name]) => { $(`[data-f="${k}"]`, first).value = form.elements[name].value; });
  }

  $$('[data-qty]', form).forEach((b) => b.addEventListener('click', () => { qty.value = count() + Number(b.dataset.qty); update(); }));
  qty.addEventListener('input', update);
  select.addEventListener('change', update);
  amount.addEventListener('input', () => { touched = true; update(); });
  copy.addEventListener('change', syncCopy);
  form.addEventListener('input', (e) => { if (e.target.name?.startsWith('comprador.')) syncCopy(); });
  $('[data-factura]').addEventListener('change', (e) => { $('[data-factura-fields]').hidden = !e.target.checked; });

  function payload() {
    const v = (name) => form.elements[name]?.value.trim() || '';
    return {
      entrada: Number(select.value),
      cantidad: count(),
      monto: v('monto'),
      medio: form.querySelector('[name="medio"]:checked')?.value || '',
      operacion: v('operacion'),
      comprador: { nombres: v('comprador.nombres'), apellidos: v('comprador.apellidos'), correo: v('comprador.correo'), celular: v('comprador.celular'), dni: v('comprador.dni') },
      comprobante: $('[data-factura]').checked ? 'factura' : 'boleta',
      ruc: v('ruc'), razon_social: v('razon_social'), domicilio_fiscal: v('domicilio_fiscal'),
      asistentes: $$('.attendee', attendees).map((el) => Object.fromEntries(fields.map(([k]) => [k, $(`[data-f="${k}"]`, el).value.trim()]))),
      nota: v('nota'),
    };
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    formError.hidden = true;
    const invalid = $$('input[required], select[required]', form).find((el) => !el.checkValidity());
    if (invalid) {
      formError.textContent = 'Completa los campos obligatorios (*) y revisa los correos.';
      formError.hidden = false;
      invalid.focus();
      return;
    }
    const button = $('[data-submit]');
    button.disabled = true;
    button.classList.add('is-loading');
    try {
      const result = await api('/venta', { method: 'POST', body: payload() });
      $('[data-done-title]').textContent = `Venta registrada · pedido #${result.pedido}`;
      $('[data-done-text]').textContent = `${result.cliente} · ${money(result.total)}. Ya se enviaron la confirmación de compra y los datos para los QR.`;
      form.reset();
      touched = false;
      attendees.innerHTML = '';
      $('[data-factura-fields]').hidden = true;
      form.hidden = true;
      $('[data-done]').hidden = false;
      $('[data-done-title]').focus();
      window.scrollTo({ top: 0 });
      start().catch(() => {}); // stock actualizado
    } catch (error) {
      formError.textContent = error.message;
      formError.hidden = false;
      formError.scrollIntoView({ block: 'center' });
    } finally {
      button.disabled = false;
      button.classList.remove('is-loading');
    }
  });

  $('[data-again]').addEventListener('click', () => {
    $('[data-done]').hidden = true;
    form.hidden = false;
    update();
    select.focus();
  });

  /* ---------------- Ventas ---------------- */

  const filters = $('[data-filters]');
  filters.addEventListener('submit', (e) => { e.preventDefault(); loadList(); });

  async function loadList() {
    const table = $('[data-table]');
    table.innerHTML = '<p class="step__hint">Cargando…</p>';
    try {
      const params = new URLSearchParams({ desde: filters.desde.value, hasta: filters.hasta.value, vendedor: filters.vendedor.value });
      const data = await api('/lista?' + params);
      filters.desde.value = data.desde;
      filters.hasta.value = data.hasta;
      const sellerFilter = $('[data-seller-filter]');
      sellerFilter.hidden = !data.equipo;
      if (data.equipo && filters.vendedor.options.length === 1) {
        filters.vendedor.insertAdjacentHTML('beforeend', data.vendedores.map((s) => `<option value="${s.id}">${esc(s.nombre)}</option>`).join(''));
      }
      const valid = data.ventas.filter((s) => !s.anulado);
      $('[data-stats]').innerHTML = `<div><span>Ventas</span><strong>${valid.length}</strong></div><div><span>Entradas</span><strong>${valid.reduce((a, s) => a + s.entradas, 0)}</strong></div><div><span>Cobrado</span><strong>${money(valid.reduce((a, s) => a + s.total, 0))}</strong></div>`;
      table.innerHTML = data.ventas.length ? data.ventas.map((s) => `
        <article class="sale${s.anulado ? ' is-void' : ''}">
          <div class="sale__main"><strong>${esc(s.cliente)}</strong><span>${esc(s.evento)} · ${s.entradas} ${s.entradas === 1 ? 'entrada' : 'entradas'}</span>
            <small>#${esc(s.pedido)} · ${esc(s.fecha)} · ${esc(s.pago)}${data.equipo ? ' · ' + esc(s.vendedor) : ''}</small></div>
          <div class="sale__total"><strong>${money(s.total)}</strong><small>${esc(s.estado)}</small></div>
        </article>`).join('') : '<p class="step__hint">No hay ventas registradas en estas fechas.</p>';
    } catch (error) {
      table.innerHTML = `<div class="form-error">${esc(error.message)}</div>`;
    }
  }

  /* ---------------- Inicio ---------------- */

  if (session?.token) {
    start().catch(() => { if (session) logout(); });
  } else {
    logout();
  }
})();

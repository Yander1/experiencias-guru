<?php
/**
 * Registro de ventas del equipo comercial (ventas ya cobradas). Mismo diseño que el checkout.
 * La página es estática: el login, las entradas y el registro van por la API de WordPress (assets/js/ventas.js).
 */
?>
<section class="checkout ventas">
  <div class="wrap checkout__layout">
    <div class="checkout__main">

      <!-- Ingreso -->
      <div data-login hidden>
        <h1 class="checkout__title">Registro de ventas</h1>
        <form class="step is-active ventas__login" data-login-form novalidate>
          <header class="step__head"><span class="step__num">🔒</span><h2>Ingresa con tu usuario</h2></header>
          <div class="step__body">
            <div class="fields">
              <div class="field field--full">
                <label for="v-usuario">Correo o usuario</label>
                <input id="v-usuario" name="usuario" type="text" autocomplete="username" autocapitalize="off" required>
              </div>
              <div class="field field--full">
                <label for="v-clave">Contraseña</label>
                <input id="v-clave" name="clave" type="password" autocomplete="current-password" required>
              </div>
            </div>
            <div class="form-error" data-login-error role="alert" hidden></div>
            <button class="btn btn--block step__cta ventas__gap" type="submit">Ingresar</button>
            <p class="checkout__note"><a href="/cms/wp-login.php?action=lostpassword">¿Olvidaste tu contraseña o es tu primer ingreso?</a></p>
          </div>
        </form>
      </div>

      <!-- Registro -->
      <div data-app hidden>
        <div class="ventas__top">
          <h1 class="checkout__title">Registro de ventas</h1>
          <p class="ventas__user">Hola, <strong data-user-name></strong> · <button type="button" class="step__edit" data-logout>Salir</button></p>
        </div>
        <div class="ventas__tabs" role="tablist">
          <button type="button" role="tab" class="is-active" data-tab="venta" aria-selected="true">Registrar venta</button>
          <button type="button" role="tab" data-tab="lista" aria-selected="false"><span data-list-label>Mis ventas</span></button>
        </div>

        <div data-panel="venta">
          <div class="step is-active ventas__done" data-done hidden>
            <header class="step__head"><span class="step__num">✓</span><h2 tabindex="-1" data-done-title>Venta registrada</h2></header>
            <div class="step__body">
              <p class="step__hint" data-done-text></p>
              <button type="button" class="btn btn--block" data-again>Registrar otra venta</button>
            </div>
          </div>

          <form class="checkout__form" data-sale novalidate>
            <section class="step is-active">
              <header class="step__head"><span class="step__num">1</span><h2>Entrada</h2></header>
              <div class="step__body">
                <div class="fields">
                  <div class="field field--full">
                    <label for="v-entrada">Evento y entrada <abbr title="obligatorio">*</abbr></label>
                    <select id="v-entrada" class="input" name="entrada" required data-ticket-select><option value="">Cargando…</option></select>
                  </div>
                </div>
                <div class="step__row">
                  <div class="qty qty--light">
                    <label for="v-cantidad">Cantidad de entradas</label>
                    <div class="qty__control">
                      <button type="button" data-qty="-1" aria-label="Quitar una entrada">−</button>
                      <input id="v-cantidad" name="cantidad" type="number" min="1" max="50" value="1" inputmode="numeric">
                      <button type="button" data-qty="1" aria-label="Agregar una entrada">+</button>
                    </div>
                  </div>
                  <p class="step__hint" data-stock aria-live="polite"></p>
                </div>
                <div class="fields">
                  <div class="field">
                    <label for="v-monto">Monto cobrado (S/) <abbr title="obligatorio">*</abbr></label>
                    <input id="v-monto" name="monto" type="text" inputmode="decimal" autocomplete="off" required>
                    <small class="field__status" data-list-price></small>
                  </div>
                </div>
              </div>
            </section>

            <section class="step is-active">
              <header class="step__head"><span class="step__num">2</span><h2>Pago recibido</h2></header>
              <div class="step__body">
                <fieldset class="pay-methods ventas__medios" data-medios><legend class="visually-hidden">Cómo pagó</legend></fieldset>
                <div class="fields">
                  <div class="field">
                    <label for="v-operacion">N.° de operación (opcional)</label>
                    <input id="v-operacion" name="operacion" type="text" autocomplete="off">
                  </div>
                </div>
              </div>
            </section>

            <section class="step is-active">
              <header class="step__head"><span class="step__num">3</span><h2>Comprador</h2></header>
              <div class="step__body">
                <div class="fields">
                  <div class="field"><label for="v-nombres">Nombres <abbr title="obligatorio">*</abbr></label><input id="v-nombres" name="comprador.nombres" type="text" required></div>
                  <div class="field"><label for="v-apellidos">Apellidos <abbr title="obligatorio">*</abbr></label><input id="v-apellidos" name="comprador.apellidos" type="text" required></div>
                  <div class="field"><label for="v-correo">Correo <abbr title="obligatorio">*</abbr></label><input id="v-correo" name="comprador.correo" type="email" autocapitalize="off" required><small class="field__status">Aquí le llega la confirmación de compra.</small></div>
                  <div class="field"><label for="v-celular">Celular <abbr title="obligatorio">*</abbr></label><input id="v-celular" name="comprador.celular" type="tel" required></div>
                  <div class="field"><label for="v-dni">DNI (opcional)</label><input id="v-dni" name="comprador.dni" type="text" inputmode="numeric" maxlength="8"></div>
                </div>
                <label class="switch switch--block ventas__gap">
                  <input type="checkbox" name="factura" data-factura>
                  <span class="switch__track" aria-hidden="true"></span>
                  <span>Necesita factura</span>
                </label>
                <div class="fields ventas__gap" data-factura-fields hidden>
                  <div class="field"><label for="v-ruc">RUC</label><input id="v-ruc" name="ruc" type="text" inputmode="numeric" maxlength="11"></div>
                  <div class="field"><label for="v-razon">Razón social</label><input id="v-razon" name="razon_social" type="text"></div>
                  <div class="field field--full"><label for="v-domicilio">Domicilio fiscal</label><input id="v-domicilio" name="domicilio_fiscal" type="text"></div>
                </div>
              </div>
            </section>

            <section class="step is-active">
              <header class="step__head"><span class="step__num">4</span><h2>Participantes</h2></header>
              <div class="step__body">
                <p class="step__hint">A cada participante le llega su QR de ingreso a su correo.</p>
                <label class="switch switch--block">
                  <input type="checkbox" data-copy>
                  <span class="switch__track" aria-hidden="true"></span>
                  <span>El comprador es el participante 1</span>
                </label>
                <div data-attendees></div>
                <div class="field ventas__gap">
                  <label for="v-nota">Nota interna (opcional)</label>
                  <textarea id="v-nota" name="nota" class="input ventas__nota" rows="2"></textarea>
                </div>
              </div>
            </section>

            <div class="form-error" data-form-error role="alert" hidden></div>
            <button class="btn btn--block btn--lg step__cta" type="submit" data-submit>Registrar venta · <span data-total-btn>S/ 0</span></button>
            <p class="checkout__note">Al registrarla, el cliente recibe la confirmación y los participantes sus QR. Revisa los correos antes de enviar.</p>
          </form>
        </div>

        <div data-panel="lista" hidden>
          <form class="ventas__filters" data-filters>
            <div class="field" data-seller-filter hidden><label for="v-vendedor">Vendedor</label><select id="v-vendedor" class="input" name="vendedor"><option value="0">Todos</option></select></div>
            <div class="field"><label for="v-desde">Desde</label><input id="v-desde" name="desde" type="date"></div>
            <div class="field"><label for="v-hasta">Hasta</label><input id="v-hasta" name="hasta" type="date"></div>
            <button class="btn btn--dark" type="submit">Ver</button>
          </form>
          <div class="ventas__stats" data-stats></div>
          <div class="ventas__table" data-table></div>
        </div>
      </div>

      <noscript><p class="notice">Para registrar ventas necesitas activar JavaScript en tu navegador.</p></noscript>
    </div>
  </div>
</section>
<script src="<?= e(asset('js/ventas.js')) ?>" defer></script>

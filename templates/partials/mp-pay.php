<?php
/**
 * Formularios de Mercado Pago (tarjeta y Yape) con el mismo HTML y estilos que muestra el plugin de
 * WooCommerce en su checkout: así la gente reconoce el formulario de Mercado Pago.
 * Los componentes (<test-mode>, <input-label>…) y el CSS vienen del propio plugin; checkout.js monta los
 * campos seguros, crea el token y el servidor cobra con el plugin.
 *
 * @var array $method  ['id', 'mp' => ['tipo' => 'tarjeta'|'yape', 'prueba' => bool]]
 */
$base = '/cms/wp-content/plugins/woocommerce-mercadopago/assets/images';
$test = !empty($method['mp']['prueba']);
$terms = 'https://www.mercadopago.com.pe/ayuda/terminos-y-politicas_194';
?>
<?php if ($method['mp']['tipo'] === 'tarjeta'): ?>
<div class="mp-panel payment_box payment_method_woo-mercado-pago-custom" data-mp-panel="<?= e($method['id']) ?>" hidden>
  <div class="mp-checkout-custom-load"><svg class="spinner-card-form" viewBox="0 0 50 50"><circle class="spinner-path" cx="25" cy="25" r="20" fill="none" stroke-width="3"></circle></svg></div>
  <div id="mp-checkout-custom-root" class="mp-checkout-container mp-hidden mp-display-none">
    <div class="mp-checkout-custom-container">
      <div class="mp-checkout-custom-card-flags" role="group" aria-labelledby="mp-accepted-cards-label">
        <span id="mp-accepted-cards-label" class="mp-sr-only">Puedes pagar con tarjeta</span>
        <ul class="mp-checkout-custom-card-flags-list">
          <li><img src="<?= $base ?>/checkouts/custom/card-flags/visa.png" alt="Visa"></li>
          <li><img src="<?= $base ?>/checkouts/custom/card-flags/master.png" alt="Mastercard"></li>
          <li><img src="<?= $base ?>/checkouts/custom/card-flags/amex.png" alt="American Express"></li>
          <li><img src="<?= $base ?>/checkouts/custom/card-flags/diners.png" alt="Diners Club"></li>
        </ul>
      </div>
      <span id="mp-detected-card-announcement" class="mp-sr-only" aria-live="polite"></span>
<?php if ($test): ?>
      <test-mode title="Tarjeta de crédito en Modo Test" description="Utiliza los medios de Mercado Pago sin cobros reales. "
        link-text="Consulte las reglas para el modo test." link-src="https://www.mercadopago.com.pe/developers/es/docs/checkout-api/integration-test/test-cards"></test-mode>
<?php endif ?>
      <div id="mp-custom-checkout-form-container">
        <div class="mp-checkout-custom-card-form">
          <div class="mp-checkout-custom-card-row">
            <input-label isOptinal=false message="Número de tarjeta" id="mp-card-number-label"></input-label>
            <div class="mp-checkout-custom-card-input" id="form-checkout__cardNumber-container" aria-labelledby="mp-card-number-label"></div>
            <input-helper isVisible=false type="error" message="Completa este campo." input-id="mp-card-number-helper"></input-helper>
          </div>
          <div class="mp-checkout-custom-card-row" id="mp-card-holder-div">
            <input-label message="Nombre del titular" isOptinal=false for="form-checkout__cardholderName"></input-label>
            <input class="mp-checkout-custom-card-input mp-card-holder-name" placeholder="Ej.: María López" id="form-checkout__cardholderName"
              name="mp-card-holder-name" autocomplete="cc-name" aria-describedby="mp-card-holder-name-helper-info" aria-required="true">
            <input-helper isVisible=true type="info" message="Como aparece en la tarjeta." input-id="mp-card-holder-name-helper-info"></input-helper>
            <input-helper isVisible=false type="error" message="Complétalo como aparece en la tarjeta." input-id="mp-card-holder-name-helper"></input-helper>
          </div>
          <div class="mp-checkout-custom-card-row mp-checkout-custom-dual-column-row">
            <div class="mp-checkout-custom-card-column">
              <input-label message="Vencimiento" isOptinal=false id="mp-expiration-date-label"></input-label>
              <div id="form-checkout__expirationDate-container" class="mp-checkout-custom-card-input mp-checkout-custom-left-card-input" aria-labelledby="mp-expiration-date-label"></div>
              <input-helper isVisible=false type="error" message="Completa este campo." input-id="mp-expiration-date-helper"></input-helper>
            </div>
            <div class="mp-checkout-custom-card-column">
              <input-label message="Código de seguridad" isOptinal=false id="mp-security-code-label"></input-label>
              <div class="mp-checkout-custom-security-code-container">
                <div id="form-checkout__securityCode-container" class="mp-checkout-custom-security-code-input" aria-labelledby="mp-security-code-label"></div>
                <span id="mp-security-code-info" tabindex="0" role="tooltip" class="mp-checkout-custom-security-code-tooltip"
                  aria-label="Es un número de 3 dígitos. Lo encuentras al dorso de tu tarjeta o en la app de tu banco o billetera."
                  data-tooltip="Es un número de 3 dígitos. Lo encuentras al dorso de tu tarjeta o en la app de tu banco o billetera.">?</span>
              </div>
              <input-helper isVisible=false type="error" message="Completa este campo." input-id="mp-security-code-helper"></input-helper>
            </div>
          </div>
        </div>
        <div id="mp-checkout-custom-installments-card" class="mp-checkout-custom-installments-display-none">
          <div class="mp-checkout-custom-installments-select-container">
            <label for="form-checkout__installments" class="mp-input-label"><span>Cuotas<b style="color:red;">*</b></span></label>
            <select name="installments" id="form-checkout__installments" class="mp-custom-checkout-select-input" aria-required="true"></select>
            <p class="mp-installments-note">*Si hay intereses, los aplicará y cobrará tu banco.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php else: ?>
<div class="mp-panel payment_box payment_method_woo-mercado-pago-yape" data-mp-panel="<?= e($method['id']) ?>" hidden>
  <div class="mp-checkout-container">
    <div id="mp-checkout-yape-root" class="mp-checkout-yape-container">
      <div class="mp-checkout-yape-content">
<?php if ($test): ?>
        <div class="mp-checkout-yape-test-mode">
          <test-mode title="Yape en Modo de Prueba" description="Es posible probar el flujo para generar una factura, pero no es posible finalizar el pago."
            link-text="Términos y condiciones" link-src="<?= e($terms) ?>"></test-mode>
        </div>
<?php endif ?>
        <div class="mp-checkout-yape-title-container">
          <p class="mp-checkout-yape-title">Paga con Yape en pocos segundos</p>
          <p class="mp-checkout-yape-subtitle">Completa los siguientes datos y confirma tu compra.</p>
        </div>
        <div class="mp-checkout-yape-inputs">
          <input-field label-message="Celular asociado a Yape" empty-error-message="Completa este campo." invalid-error-message="Ingresa el número completo."></input-field>
          <input-code label="Código de aprobación" src="<?= $base ?>/checkouts/yape/yape-tooltip-icon.svg"
            empty-error-message="Completa este campo." invalid-error-message="Ingresa el número completo."
            tooltip-text="Encuéntralo en el menú de la app de Yape."></input-code>
        </div>
        <checkout-notice message="Recuerda tener activada la opción “Compras por internet” en Yape y verificar tu límite diario."
          src="<?= $base ?>/checkouts/yape/checkout-notice-icon.png" icon="<?= $base ?>/checkouts/yape/mp-transparent-icon.svg"
          footer-text="Procesado por Mercado Pago"></checkout-notice>
      </div>
      <div class="mp-checkout-yape-terms-and-conditions">
        <terms-and-conditions description="Al continuar, aceptas nuestros" link-text="Términos y condiciones" link-src="<?= e($terms) ?>"></terms-and-conditions>
      </div>
    </div>
  </div>
</div>
<?php endif ?>

<section class="checkout-wrapper">
  <div class="checkout-card">
    <div class="checkout-header">
      <div>
        <h2>Resumen de Reservación</h2>
        <p class="checkout-subtitle">Cabañas El Capitán · Precios en Lempiras (cobro en USD vía PayPal)</p>
      </div>
      <span class="checkout-badge checkout-badge--sandbox">Tasa: 1 USD = L. {{exchangeRate}}</span>
    </div>

    {{if hasError}}
    <div class="checkout-alert checkout-alert--error">
      <strong>No se pudo iniciar el pago:</strong> {{errorMsg}}
    </div>
    {{endif hasError}}

    {{if hasItems}}
    <div class="checkout-table-wrap">
      <table class="checkout-table">
        <thead>
          <tr>
            <th>Código</th>
            <th>Cabaña / Servicio</th>
            <th class="text-right">Precio Unit.</th>
            <th class="text-right">ISV (15%)</th>
            <th class="text-center">Cant.</th>
            <th class="text-right">Total (L.)</th>
            <th class="text-right">Equiv. USD</th>
          </tr>
        </thead>
        <tbody>
          {{foreach items}}
          <tr>
            <td>{{skuHtml}}</td>
            <td>
              <strong>{{nameHtml}}</strong>
              <span class="checkout-item-desc">{{descriptionHtml}}</span>
            </td>
            <td class="text-right">{{~currencyHnl}} {{unitPriceHnlFormatted}}</td>
            <td class="text-right">{{~currencyHnl}} {{unitTaxHnlFormatted}}</td>
            <td class="text-center">{{quantity}}</td>
            <td class="text-right"><strong>{{~currencyHnl}} {{lineTotalHnlFormatted}}</strong></td>
            <td class="text-right">$ {{lineTotalUsdFormatted}}</td>
          </tr>
          {{endfor items}}
        </tbody>
      </table>
    </div>

    <div class="checkout-totals">
      <div class="checkout-total-row">
        <span>Subtotal (sin ISV)</span>
        <span>{{currencyHnl}} {{subtotalHnl}}</span>
      </div>
      <div class="checkout-total-row">
        <span>ISV (15% incluido)</span>
        <span>{{currencyHnl}} {{taxHnl}}</span>
      </div>
      <div class="checkout-total-row">
        <span><strong>Total en Lempiras</strong></span>
        <span><strong>{{currencyHnl}} {{totalHnl}}</strong></span>
      </div>
      <div class="checkout-total-row">
        <span>Tasa aplicada</span>
        <span>1 USD = {{currencyHnl}} {{exchangeRate}}</span>
      </div>
      <div class="checkout-total-row checkout-total-row--grand">
        <span>A cobrar en PayPal</span>
        <span>$ {{totalUsd}} {{currencyUsd}}</span>
      </div>
    </div>

    <div class="checkout-alert checkout-alert--info">
      PayPal procesa el cobro en Dólares (<strong>USD</strong>). El 15% de ISV ya está incluido en el precio de cada cabaña.
    </div>

    <form action="index.php?page=Checkout_Checkout" method="post" class="checkout-actions">
      <input type="hidden" name="token" value="{{token}}" />
      <a href="index.php?page=Cart-CartList" class="btn-secondary-link">Volver al Carrito</a>
      <button type="submit" class="btn-paypal">
        <i class="fab fa-paypal"></i>
        <span>Pagar $ {{totalUsd}} {{currencyUsd}} con PayPal</span>
      </button>
    </form>
    {{endif hasItems}}

    {{ifnot hasItems}}
    <div class="checkout-alert checkout-alert--info">
      No hay reservaciones pendientes en tu carretilla para procesar el pago.
    </div>
    <div class="checkout-actions">
      <a href="index.php?page=Cart-Catalog" class="btn-secondary-link">Explorar Cabañas</a>
    </div>
    {{endifnot hasItems}}
  </div>
</section>

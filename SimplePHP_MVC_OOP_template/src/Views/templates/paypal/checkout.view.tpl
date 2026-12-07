<section class="checkout-wrapper">
  <div class="checkout-card">
    <div class="checkout-header">
      <div>
        <h2>Resumen de Reservación</h2>
        <p class="checkout-subtitle">Cabañas El Capitán · Pago seguro con PayPal</p>
      </div>
      <span class="checkout-badge checkout-badge--sandbox">PayPal Checkout</span>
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
            <th class="text-right">Impuesto</th>
            <th class="text-center">Cant.</th>
            <th class="text-right">Total</th>
          </tr>
        </thead>
        <tbody>
          {{foreach items}}
          <tr>
            <td>{{sku}}</td>
            <td>
              <strong>{{name}}</strong>
              <span class="checkout-item-desc">{{description}}</span>
            </td>
            <td class="text-right">{{unitPriceFormatted}} {{~currency}}</td>
            <td class="text-right">{{unitTaxFormatted}} {{~currency}}</td>
            <td class="text-center">{{quantity}}</td>
            <td class="text-right"><strong>{{lineTotalFormatted}} {{~currency}}</strong></td>
          </tr>
          {{endfor items}}
        </tbody>
      </table>
    </div>

    <div class="checkout-totals">
      <div class="checkout-total-row">
        <span>Subtotal</span>
        <span>{{subtotal}} {{currency}}</span>
      </div>
      <div class="checkout-total-row">
        <span>Impuestos</span>
        <span>{{tax}} {{currency}}</span>
      </div>
      <div class="checkout-total-row checkout-total-row--grand">
        <span>Total a Pagar</span>
        <span>{{total}} {{currency}}</span>
      </div>
    </div>

    <form action="index.php?page=Checkout_Checkout" method="post" class="checkout-actions">
      <button type="submit" class="btn-paypal">
        <i class="fab fa-paypal"></i>
        <span>Pagar con PayPal</span>
      </button>
    </form>
    {{endif hasItems}}

    {{ifnot hasItems}}
    <div class="checkout-alert checkout-alert--info">
      No hay reservaciones pendientes en tu carretilla para procesar el pago.
    </div>
    {{endifnot hasItems}}
  </div>
</section>

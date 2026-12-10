<section class="checkout-wrapper">
  <div class="checkout-card">
    {{if notFound}}
    <div class="checkout-header">
      <div>
        <h2>Transacción no encontrada</h2>
        <p class="checkout-subtitle">Cabañas El Capitán · Detalle de Pago</p>
      </div>
      <span class="checkout-badge checkout-badge--error">No disponible</span>
    </div>
    <div class="checkout-alert checkout-alert--error">
      No se encontró el comprobante solicitado o no tienes permiso para verlo.
    </div>
    <div class="checkout-actions">
      <a href="{{backUrl}}" class="btn-secondary-link">Volver al historial</a>
    </div>
    {{endif notFound}}

    {{if found}}
    <div class="checkout-header">
      <div>
        <h2>Comprobante de Pago #{{transactionId}}</h2>
        <p class="checkout-subtitle">Cabañas El Capitán · {{createdAtFormatted}}</p>
      </div>
      <span class="checkout-badge checkout-badge--success">{{status}}</span>
    </div>

    <div class="receipt-grid">
      <div class="receipt-item">
        <span class="receipt-label">Referencia</span>
        <span class="receipt-value">{{referenceId}}</span>
      </div>
      <div class="receipt-item">
        <span class="receipt-label">Orden PayPal</span>
        <span class="receipt-value">{{paypalOrderId}}</span>
      </div>
      <div class="receipt-item">
        <span class="receipt-label">ID Captura</span>
        <span class="receipt-value">{{paypalCaptureId}}</span>
      </div>
      <div class="receipt-item">
        <span class="receipt-label">Pagador PayPal</span>
        <span class="receipt-value">{{payerName}} ({{payerEmail}})</span>
      </div>
    </div>

    {{if hasItems}}
    <div class="checkout-table-wrap">
      <table class="checkout-table">
        <thead>
          <tr>
            <th>Código</th>
            <th>Cabaña / Servicio</th>
            <th class="text-right">Precio Unit.</th>
            <th class="text-right">ISV (15%)</th>
            <th class="text-center">Noches / Cant.</th>
            <th class="text-right">Total</th>
          </tr>
        </thead>
        <tbody>
          {{foreach items}}
          <tr>
            <td>{{itemSku}}</td>
            <td>
              <strong>{{itemName}}</strong>
              <span class="checkout-item-desc">{{itemDescription}}</span>
            </td>
            <td class="text-right">$ {{unitPrice}} {{~currency}}</td>
            <td class="text-right">$ {{unitTax}} {{~currency}}</td>
            <td class="text-center">{{quantity}}</td>
            <td class="text-right"><strong>$ {{lineTotal}} {{~currency}}</strong></td>
          </tr>
          {{endfor items}}
        </tbody>
      </table>
    </div>
    {{endif hasItems}}

    <div class="checkout-totals">
      <div class="checkout-total-row">
        <span>Subtotal (sin ISV)</span>
        <span>$ {{subtotal}} {{currency}}</span>
      </div>
      <div class="checkout-total-row">
        <span>ISV (15% incluido)</span>
        <span>$ {{taxTotal}} {{currency}}</span>
      </div>
      <div class="checkout-total-row checkout-total-row--grand">
        <span>Total Pagado</span>
        <span>$ {{totalAmount}} {{currency}}</span>
      </div>
    </div>

    <div class="checkout-actions">
      <a href="{{backUrl}}" class="btn-secondary-link">Volver al historial</a>
      <button type="button" onclick="window.print()" class="btn-paypal">Imprimir Comprobante</button>
    </div>
    {{endif found}}
  </div>
</section>

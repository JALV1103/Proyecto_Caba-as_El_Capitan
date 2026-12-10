<section class="checkout-wrapper">
  <div class="checkout-card">
    {{if isCompleted}}
    <div class="checkout-header">
      <div>
        <h2>Pago Confirmado</h2>
        <p class="checkout-subtitle">Cabañas El Capitán · Comprobante de Transacción</p>
      </div>
      <span class="checkout-badge checkout-badge--success">{{status}}</span>
    </div>

    <p>Tu reservación fue pagada y confirmada correctamente a través de PayPal.</p>

    <div class="receipt-grid">
      <div class="receipt-item">
        <span class="receipt-label">Referencia Interna</span>
        <span class="receipt-value">{{referenceId}}</span>
      </div>
      <div class="receipt-item">
        <span class="receipt-label">Orden PayPal</span>
        <span class="receipt-value">{{orderId}}</span>
      </div>
      <div class="receipt-item">
        <span class="receipt-label">ID Transacción</span>
        <span class="receipt-value">{{transactionId}}</span>
      </div>
      <div class="receipt-item">
        <span class="receipt-label">Monto Cobrado (PayPal)</span>
        <span class="receipt-value">$ {{amountValue}} {{currencyCode}}</span>
      </div>
      {{if hasHnlSummary}}
      <div class="receipt-item">
        <span class="receipt-label">Equivalente en Lempiras</span>
        <span class="receipt-value">L. {{totalHnl}} (Tasa: {{exchangeRate}})</span>
      </div>
      {{endif hasHnlSummary}}
      <div class="receipt-item">
        <span class="receipt-label">Cliente</span>
        <span class="receipt-value">{{payerName}}</span>
      </div>
      <div class="receipt-item">
        <span class="receipt-label">Correo PayPal</span>
        <span class="receipt-value">{{payerEmail}}</span>
      </div>
      <div class="receipt-item">
        <span class="receipt-label">Fecha de Captura</span>
        <span class="receipt-value">{{captureTime}}</span>
      </div>
    </div>
    {{endif isCompleted}}

    {{if hasError}}
    <div class="checkout-header">
      <div>
        <h2>No se pudo confirmar el pago</h2>
        <p class="checkout-subtitle">Cabañas El Capitán · Verificación PayPal</p>
      </div>
      <span class="checkout-badge checkout-badge--error">Error</span>
    </div>
    <div class="checkout-alert checkout-alert--error">
      {{errorMsg}}
    </div>
    {{endif hasError}}

    <div class="checkout-actions">
      <a href="index.php?page=Cart-MisReservas" class="btn-secondary-link">Ver Mis Reservas</a>
      <a href="index.php?page=Checkout_TransactionList" class="btn-secondary-link">Ver Mis Pagos</a>
    </div>

    {{if DEVELOPMENT}}
    <details class="checkout-details">
      <summary>Detalle técnico de la respuesta (JSON)</summary>
      <pre>{{orderjson}}</pre>
    </details>
    {{endif DEVELOPMENT}}
  </div>
</section>

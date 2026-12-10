<section class="checkout-wrapper">
  <div class="checkout-card">
    <div class="checkout-header">
      <div>
        <h2>Pago Cancelado o Denegado</h2>
        <p class="checkout-subtitle">Cabañas El Capitán · PayPal Checkout</p>
      </div>
      <span class="checkout-badge checkout-badge--error">Cancelado</span>
    </div>

    <div class="checkout-alert checkout-alert--error">
      {{errorMsg}}
    </div>

    {{if hasToken}}
    <div class="receipt-grid">
      <div class="receipt-item">
        <span class="receipt-label">Token de Referencia</span>
        <span class="receipt-value">{{token}}</span>
      </div>
    </div>
    {{endif hasToken}}

    <div class="checkout-actions">
      <a href="index.php?page=Checkout_Checkout" class="btn-secondary-link">Intentar nuevamente el pago</a>
    </div>
  </div>
</section>

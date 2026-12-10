<script src="{{BASE_DIR}}/public/js/cart.js" defer></script>
<section class="carrito">
<div class="ec-container">
<div class="carrito-head">
<h1>Mi carrito</h1>
<p>Revisa tus fechas y huéspedes antes de confirmar. Nada se reserva hasta que confirmes.</p>
</div>
{{if flash}}
<p class="carrito-aviso {{flashClase}}" role="status">{{flash}}</p>
{{endif flash}}
{{if vacio}}
<div class="carrito-vacio ec-card">
<h2>Tu carrito está vacío</h2>
<p>Elige una cabaña del catálogo para empezar tu reserva.</p>
<a class="ec-btn ec-btn-primary" href="index.php?page=Cart-Catalog">Ver cabañas</a>
<a class="ec-btn carrito-btn-linea" href="index.php?page=Cart-MisReservas">Ver mis reservas</a>
</div>
{{endif vacio}}
{{if hayItems}}
<div class="carrito-grid">
<div class="carrito-items">
{{foreach items}}
<article class="carrito-item">
<img src="{{~BASE_DIR}}/public/imgs/cabanas/{{imagen}}" alt="{{nombre}}" />
<div class="carrito-item-info">
<h3>{{nombre}}</h3>
<p class="carrito-fechas">{{entrada}} al {{salida}} · {{noches}}</p>
<p class="carrito-huespedes">{{huespedes}}</p>
{{if noDisponible}}
<p class="carrito-alerta">Esta cabaña está en mantenimiento. Quítala para poder confirmar.</p>
{{endif noDisponible}}
<div class="carrito-acciones">
<a href="index.php?page=Cart-CartForm&mode=DSP&id_item={{id_item}}">Ver</a>
<a href="index.php?page=Cart-CartForm&mode=UPD&id_item={{id_item}}">Editar</a>
<a class="carrito-quitar" href="index.php?page=Cart-CartForm&mode=DEL&id_item={{id_item}}">Quitar</a>
</div>
</div>
<strong class="carrito-item-total">{{subtotal}}</strong>
</article>
{{endfor items}}
</div>
<aside class="carrito-resumen ec-card">
<h2>Resumen</h2>
<dl>
<div><dt>Reservas</dt><dd>{{cantidad}}</dd></div>
<div><dt>Subtotal (sin ISV)</dt><dd>{{subtotal}}</dd></div>
<div><dt>ISV (15% incluido)</dt><dd>{{impuesto}}</dd></div>
<div class="carrito-resumen-total"><dt>Total</dt><dd>{{total}}</dd></div>
</dl>
<a class="ec-btn ec-btn-primary carrito-ancho" href="index.php?page=Checkout_Checkout">Pagar con PayPal</a>
<a class="ec-btn carrito-btn-linea carrito-ancho" href="index.php?page=Cart-Catalog">Agregar otra cabaña</a>
<form method="post" action="index.php?page=Cart-CartList" data-confirm="¿Quieres quitar todas las reservas del carrito?">
<input type="hidden" name="token" value="{{token}}" />
<input type="hidden" name="accion" value="vaciar" />
<button class="carrito-vaciar" type="submit">Vaciar carrito</button>
</form>
</aside>
</div>
{{endif hayItems}}
</div>
</section>

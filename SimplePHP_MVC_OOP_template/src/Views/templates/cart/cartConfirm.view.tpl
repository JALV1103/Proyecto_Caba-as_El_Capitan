<section class="carrito">
<div class="ec-container">
<div class="carrito-head">
<h1>¡Reservas registradas!</h1>
<p>Guardamos {{cantidad}} a tu nombre con estado Pendiente. Anota los números para cualquier consulta.</p>
</div>
<div class="carrito-items carrito-confirmadas">
{{foreach reservas}}
<article class="carrito-item carrito-item-simple">
<div class="carrito-item-info">
<h3>{{nombre}}</h3>
<p class="carrito-fechas">{{entrada}} al {{salida}} · {{noches}}</p>
<p class="carrito-huespedes">{{huespedes}} · Reserva n.º {{id_reserva}}</p>
</div>
<strong class="carrito-item-total">{{total}}</strong>
</article>
{{endfor reservas}}
</div>
<p class="carrito-total-final">Total: <strong>{{total}}</strong></p>
<div class="carrito-botones">
<a class="ec-btn ec-btn-primary" href="index.php?page=Cart-MisReservas">Ver mis reservas</a>
<a class="ec-btn ec-btn-primary" href="index.php?page=Cart-Catalog">Seguir explorando cabañas</a>
</div>
</div>
</section>

<section class="carrito">
<div class="ec-container">
<div class="carrito-head carrito-head-row">
<div>
<h1>Mis reservas</h1>
<p>Historial de las reservas que has confirmado.</p>
</div>
<a class="ec-btn ec-btn-green" href="index.php?page=Cart-Catalog">Reservar otra cabaña</a>
</div>
{{if vacio}}
<div class="carrito-vacio ec-card">
<h2>Aún no tienes reservas</h2>
<p>Cuando confirmes tu carrito, tus reservas aparecerán aquí.</p>
<a class="ec-btn ec-btn-primary" href="index.php?page=Cart-Catalog">Ver cabañas</a>
</div>
{{endif vacio}}
{{if hayReservas}}
<div class="carrito-items">
{{foreach reservas}}
<article class="carrito-item carrito-item-simple">
<div class="carrito-item-info">
<h3>{{nombre}}</h3>
<p class="carrito-fechas">{{entrada}} al {{salida}} · {{noches}}</p>
<p class="carrito-huespedes">{{huespedes}} · Reserva n.º {{id_reserva}} · {{estado}}</p>
<p class="carrito-huespedes">Registrada el {{registrada}}</p>
</div>
<strong class="carrito-item-total">{{total}}</strong>
</article>
{{endfor reservas}}
</div>
<p class="carrito-total-final">{{cantidad}} · Total sin canceladas: <strong>{{totalGeneral}}</strong></p>
{{endif hayReservas}}
</div>
</section>

<section class="carrito">
<div class="ec-container">
<div class="carrito-head carrito-head-row">
<div>
<h1>Reserva tu cabaña</h1>
<p>Elige la cabaña, indica tus fechas y cuántas personas viajan. Puedes juntar varias reservas en un mismo carrito.</p>
</div>
<a class="ec-btn ec-btn-green" href="index.php?page=Cart-CartList">Ver mi carrito ({{enCarritoTexto}})</a>
</div>
{{if flash}}
<p class="carrito-aviso {{flashClase}}" role="status">{{flash}}</p>
{{endif flash}}
{{if sinCabanas}}
<div class="carrito-vacio ec-card">
<h2>No hay cabañas disponibles por ahora</h2>
<p>Vuelve a revisar más tarde o contáctanos al +504 3284-9397.</p>
</div>
{{endif sinCabanas}}
{{if hayCabanas}}
<div class="carrito-catalogo">
{{foreach cabanas}}
<article class="ec-cabin-card carrito-cabana">
<img src="{{~BASE_DIR}}/public/imgs/cabanas/{{imagen}}" alt="{{nombre}}" />
<div class="ec-cabin-body">
<span class="ec-cabin-tag">N.º {{numero}}</span>
<h3>{{nombre}}</h3>
<p>{{descripcion}}</p>
<ul class="carrito-datos">
<li>Hasta {{capacidad}} ({{detalleCapacidad}})</li>
<li>{{precioAdulto}} por adulto, por noche</li>
<li>{{precioNino}} por niño, por noche</li>
</ul>
<a class="ec-btn ec-btn-primary" href="index.php?page=Cart-CartForm&mode=INS&id_cabana={{id_cabana}}">Agregar al carrito</a>
</div>
</article>
{{endfor cabanas}}
</div>
{{endif hayCabanas}}
</div>
</section>

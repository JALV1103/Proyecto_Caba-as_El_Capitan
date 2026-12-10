<script src="{{BASE_DIR}}/public/js/cart.js" defer></script>
<section class="carrito">
<div class="ec-container">
<div class="carrito-head">
<h1>{{titulo}}</h1>
</div>
<div class="carrito-form-grid">
<article class="ec-cabin-card carrito-resumen-cabana">
<img src="{{BASE_DIR}}/public/imgs/cabanas/{{imagen}}" alt="{{nombre}}" />
<div class="ec-cabin-body">
<span class="ec-cabin-tag">N.º {{numero}}</span>
<h3>{{nombre}}</h3>
<p>{{descripcion}}</p>
<ul class="carrito-datos">
<li>Hasta {{capacidad}}</li>
<li>{{precioAdulto}} por adulto, por noche</li>
<li>{{precioNino}} por niño, por noche</li>
</ul>
</div>
</article>
<form class="ec-card carrito-form" id="cartForm" method="post" action="{{action}}" data-precio-adulto="{{precioAdultoNum}}" data-precio-nino="{{precioNinoNum}}" data-moneda="L ">
<input type="hidden" name="token" value="{{token}}" />
{{if hayErrores}}
<div class="carrito-aviso error" role="alert">
{{foreach errores}}
<p>{{error}}</p>
{{endfor errores}}
</div>
{{endif hayErrores}}
<div class="carrito-campos">
<div>
<label for="fecha_entrada">Fecha de entrada</label>
<input id="fecha_entrada" name="fecha_entrada" type="date" value="{{fecha_entrada}}" min="{{minEntrada}}" required {{readonly}} />
</div>
<div>
<label for="fecha_salida">Fecha de salida</label>
<input id="fecha_salida" name="fecha_salida" type="date" value="{{fecha_salida}}" min="{{minEntrada}}" required {{readonly}} />
</div>
<div>
<label for="adultos">Adultos (máx. {{maxAdultos}})</label>
<input id="adultos" name="adultos" type="number" value="{{adultos}}" min="1" max="{{maxAdultos}}" required {{readonly}} />
</div>
<div>
<label for="ninos">Niños (máx. {{maxNinos}})</label>
<input id="ninos" name="ninos" type="number" value="{{ninos}}" min="0" max="{{maxNinos}}" {{readonly}} />
</div>
</div>
<dl class="carrito-calculo">
<div><dt>Noches</dt><dd id="resNoches">{{nochesTexto}}</dd></div>
<div class="carrito-resumen-total"><dt>Total estimado (ISV 15% incl.)</dt><dd id="resTotal">{{totalTexto}}</dd></div>
</dl>
<div class="carrito-botones">
{{if showGuardar}}
<button class="ec-btn {{botonClase}}" type="submit">{{boton}}</button>
{{endif showGuardar}}
<a class="carrito-volver" href="{{volver}}">{{volverTexto}}</a>
</div>
</form>
</div>
</div>
</section>

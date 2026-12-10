<section class="carrito">
<div class="ec-container">
<div class="carrito-head carrito-head-row">
<div>
<h1>Mis reservas</h1>
<p>Historial de tus reservas en Cabañas El Capitán.</p>
</div>
<a class="ec-btn ec-btn-green" href="index.php?page=Cart-Catalog">Reservar otra cabaña</a>
</div>

<form method="get" action="index.php" class="ec-card" style="margin-bottom:1.25rem; display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:0.85rem; align-items:end;">
<input type="hidden" name="page" value="Cart-MisReservas" />
<div>
<label for="q" style="display:block; margin-bottom:0.3rem; font-weight:600; font-size:0.88rem;">Buscar</label>
<input id="q" name="q" type="text" value="{{q}}" placeholder="Buscar" style="width:100%; padding:0.55rem 0.75rem;" />
</div>
<div>
<label for="estado" style="display:block; margin-bottom:0.3rem; font-weight:600; font-size:0.88rem;">Estado</label>
<select id="estado" name="estado" style="width:100%; padding:0.55rem 0.75rem;">
<option value="">Todos</option>
<option value="CONFIRMADA" {{selConfirmada}}>Confirmada</option>
<option value="FINALIZADA" {{selFinalizada}}>Finalizada</option>
<option value="CANCELADA" {{selCancelada}}>Cancelada</option>
</select>
</div>
<div>
<label for="desde" style="display:block; margin-bottom:0.3rem; font-weight:600; font-size:0.88rem;">Entrada desde</label>
<input id="desde" name="desde" type="date" value="{{desde}}" style="width:100%; padding:0.55rem 0.75rem;" />
</div>
<div>
<label for="hasta" style="display:block; margin-bottom:0.3rem; font-weight:600; font-size:0.88rem;">Salida hasta</label>
<input id="hasta" name="hasta" type="date" value="{{hasta}}" style="width:100%; padding:0.55rem 0.75rem;" />
</div>
<div style="display:flex; gap:0.5rem;">
<button class="ec-btn ec-btn-primary" type="submit">Filtrar</button>
<a class="ec-btn carrito-btn-linea" href="index.php?page=Cart-MisReservas">Limpiar</a>
</div>
</form>

{{if vacio}}
<div class="carrito-vacio ec-card">
<h2>No hay reservas que coincidan</h2>
<p>Cuando confirmes tu carrito o ajustes los filtros, tus reservas aparecerán aquí.</p>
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

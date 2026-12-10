<section class="ec-section cabanas">
  <div class="ec-container">
    <span class="ec-kicker ec-kicker--green">Administración</span>
    <h2 class="ec-section-title">Todas las Reservas de Clientes</h2>
    <p class="ec-section-desc">Total mostradas: <strong>{{totalCount}}</strong> · Total reservas activas: <strong>{{totalActivas}}</strong></p>

    <form method="get" action="index.php" class="ec-card" style="margin-bottom:1.25rem; display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:0.85rem; align-items:end;">
      <input type="hidden" name="page" value="Mnt-Cabanas-ReservasList" />
      <div>
        <label for="q">Buscar</label>
        <input id="q" name="q" type="text" value="{{q}}" placeholder="Buscar" />
      </div>
      <div>
        <label for="estado">Estado</label>
        <select id="estado" name="estado">
          <option value="">Todos</option>
          <option value="CONFIRMADA" {{selConfirmada}}>Confirmada</option>
          <option value="FINALIZADA" {{selFinalizada}}>Finalizada</option>
          <option value="CANCELADA" {{selCancelada}}>Cancelada</option>
        </select>
      </div>
      <div>
        <label for="desde">Entrada desde</label>
        <input id="desde" name="desde" type="date" value="{{desde}}" />
      </div>
      <div>
        <label for="hasta">Salida hasta</label>
        <input id="hasta" name="hasta" type="date" value="{{hasta}}" />
      </div>
      <div style="display:flex; gap:0.5rem;">
        <button type="submit">Filtrar</button>
        <a class="ec-btn carrito-btn-linea" href="index.php?page=Mnt-Cabanas-ReservasList" style="border:1px solid #d8cdb7; border-radius:8px; padding:0.7rem 1rem; text-decoration:none;">Limpiar</a>
      </div>
    </form>

    {{if noReservas}}
    <div class="ec-card">
      <p>No se encontraron reservas con esos filtros.</p>
    </div>
    {{endif noReservas}}

    {{if hasReservas}}
    <div class="ec-card WWList" style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Cliente</th>
            <th>Cabaña</th>
            <th>Estancia</th>
            <th>Huéspedes</th>
            <th>Total</th>
            <th>Estado</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          {{foreach reservas}}
          <tr>
            <td><strong>#{{id_reserva}}</strong><br /><small>{{registrada}}</small></td>
            <td>
              <strong>{{clienteNombre}}</strong><br />
              <small>{{clienteCorreo}}</small><br />
              <small>{{clienteTelefono}}</small>
            </td>
            <td>N.º {{numeroCabana}} · {{cabanaNombre}}</td>
            <td>{{entrada}} al {{salida}}<br /><small>{{noches}}</small></td>
            <td>{{huespedes}}</td>
            <td><strong>{{total}}</strong></td>
            <td><span class="ec-cabin-tag">{{estado}}</span></td>
            <td>
              <form method="post" action="index.php?page=Mnt-Cabanas-ReservasList" style="display:flex; gap:0.35rem; align-items:center;">
                <input type="hidden" name="token" value="{{token}}" />
                <input type="hidden" name="id_reserva" value="{{id_reserva}}" />
                <select name="estado" style="padding:0.3rem 0.5rem; font-size:0.8rem; width:auto;">
                  <option value="CONFIRMADA" {{selRowConfirmada}}>Confirmada</option>
                  <option value="FINALIZADA" {{selRowFinalizada}}>Finalizada</option>
                  <option value="CANCELADA" {{selRowCancelada}}>Cancelada</option>
                </select>
                <button type="submit" style="padding:0.35rem 0.7rem; font-size:0.8rem;">Actualizar</button>
              </form>
            </td>
          </tr>
          {{endfor reservas}}
        </tbody>
      </table>
    </div>
    {{endif hasReservas}}
  </div>
</section>

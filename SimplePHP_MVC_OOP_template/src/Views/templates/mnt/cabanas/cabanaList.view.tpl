<section class="ec-section cabanas">
  <div class="ec-container">
    <span class="ec-kicker ec-kicker--green">Administración</span>
    <h2 class="ec-section-title">Gestión de Cabañas</h2>
    <p class="ec-section-desc">Administra capacidad, precios en Lempiras, estado e imagen de cada cabaña.</p>
    <div class="ec-card WWList" style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Foto</th>
            <th>N.º</th>
            <th>Cabaña</th>
            <th>Adultos</th>
            <th>Niños</th>
            <th>Total</th>
            <th>Precio adulto</th>
            <th>Precio niño</th>
            <th>Estado</th>
            <th>{{if create}}<a class="ec-btn ec-btn-sand" href="index.php?page=Mnt-Cabanas-CabanaForm&mode=INS">+ Nueva</a>{{endif create}}</th>
          </tr>
        </thead>
        <tbody>
          {{foreach cabanas}}
          <tr>
            <td><img class="cabanas-thumb" src="{{~BASE_DIR}}/public/imgs/cabanas/{{imagen}}" alt="{{nombre}}" /></td>
            <td>{{numero_cabana}}</td>
            <td>{{nombre}}</td>
            <td>{{capacidad_adultos}}</td>
            <td>{{capacidad_ninos}}</td>
            <td>{{capacidad_total}}</td>
            <td>L. {{precio_adulto}}</td>
            <td>L. {{precio_nino}}</td>
            <td>{{estado}}</td>
            <td>
              {{if ~read}}<a href="index.php?page=Mnt-Cabanas-CabanaForm&mode=DSP&id_cabana={{id_cabana}}">Ver</a><br/>{{endif ~read}}
              {{if ~update}}<a href="index.php?page=Mnt-Cabanas-CabanaForm&mode=UPD&id_cabana={{id_cabana}}">Editar</a><br/>{{endif ~update}}
              {{if ~delete}}<a href="index.php?page=Mnt-Cabanas-CabanaForm&mode=DEL&id_cabana={{id_cabana}}">Eliminar</a>{{endif ~delete}}
            </td>
          </tr>
          {{endfor cabanas}}
        </tbody>
      </table>
    </div>
  </div>
</section>

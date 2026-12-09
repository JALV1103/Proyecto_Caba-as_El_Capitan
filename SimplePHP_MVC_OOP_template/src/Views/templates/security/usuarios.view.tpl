<h1>Trabajar con Usuarios</h1>
<section class="grid">
  <div class="row">
    <form class="col-12 col-m-8" action="index.php" method="get">
      <div class="flex align-center">
        <div class="col-8 row">
          <input type="hidden" name="page" value="Sec_Usuarios">
          <label class="col-3" for="partialName">Nombre</label>
          <input class="col-9" type="text" name="partialName" id="partialName" value="{{partialName}}" />
          <label class="col-3" for="status">Estado</label>
          <select class="col-9" name="status" id="status">
              <option value="EMP" {{status_EMP}}>Todos</option>
              <option value="ACT" {{status_ACT}}>Activo</option>
              <option value="INA" {{status_INA}}>Inactivo</option>
              <option value="BLQ" {{status_BLQ}}>Bloqueado</option>
              <option value="SUS" {{status_SUS}}>Suspendido</option>
          </select>
        </div>
        <div class="col-4 align-end">
          <button type="submit">Filtrar</button>
        </div>
      </div>
    </form>
  </div>
</section>
<section class="WWList">
  <table>
    <thead>
      <tr>
        <th>
          {{ifnot OrderByUsercod}}
          <a href="index.php?page=Sec_Usuarios&orderBy=usercod&orderDescending=0">Id <i class="fas fa-sort"></i></a>
          {{endifnot OrderByUsercod}}
          {{if OrderUsercodDesc}}
          <a href="index.php?page=Sec_Usuarios&orderBy=clear&orderDescending=0">Id <i class="fas fa-sort-down"></i></a>
          {{endif OrderUsercodDesc}}
          {{if OrderUsercod}}
          <a href="index.php?page=Sec_Usuarios&orderBy=usercod&orderDescending=1">Id <i class="fas fa-sort-up"></i></a>
          {{endif OrderUsercod}}
        </th>
        <th class="left">
          {{ifnot OrderByUseremail}}
          <a href="index.php?page=Sec_Usuarios&orderBy=useremail&orderDescending=0">Correo <i class="fas fa-sort"></i></a>
          {{endifnot OrderByUseremail}}
          {{if OrderUseremailDesc}}
          <a href="index.php?page=Sec_Usuarios&orderBy=clear&orderDescending=0">Correo <i class="fas fa-sort-down"></i></a>
          {{endif OrderUseremailDesc}}
          {{if OrderUseremail}}
          <a href="index.php?page=Sec_Usuarios&orderBy=useremail&orderDescending=1">Correo <i class="fas fa-sort-up"></i></a>
          {{endif OrderUseremail}}
        </th>
        <th class="left">
          {{ifnot OrderByUsername}}
          <a href="index.php?page=Sec_Usuarios&orderBy=username&orderDescending=0">Nombre <i class="fas fa-sort"></i></a>
          {{endifnot OrderByUsername}}
          {{if OrderUsernameDesc}}
          <a href="index.php?page=Sec_Usuarios&orderBy=clear&orderDescending=0">Nombre <i class="fas fa-sort-down"></i></a>
          {{endif OrderUsernameDesc}}
          {{if OrderUsername}}
          <a href="index.php?page=Sec_Usuarios&orderBy=username&orderDescending=1">Nombre <i class="fas fa-sort-up"></i></a>
          {{endif OrderUsername}}
        </th>
        <th>Tipo</th>
        <th>Rol</th>
        <th>Estado</th>
        <th>{{if canIns}}<a href="index.php?page=Sec_Usuario&mode=INS">Nuevo</a>{{endif canIns}}</th>
      </tr>
    </thead>
    <tbody>
      {{foreach usuarios}}
      <tr>
        <td>{{usercod}}</td>
        <td><a class="link" href="index.php?page=Sec_Usuario&mode=DSP&usercod={{usercod}}">{{useremail}}</a></td>
        <td>{{username}}</td>
        <td class="center">{{usertipoDsc}}</td>
        <td class="center">{{userroles}}</td>
        <td class="center">{{userestDsc}}</td>
        <td class="center">
          <a href="index.php?page=Sec_Usuario&mode=DSP&usercod={{usercod}}">Detalles</a>
          {{if ~canUpd}}
          &nbsp;
          <a href="index.php?page=Sec_Usuario&mode=UPD&usercod={{usercod}}">Editar</a>
          {{endif ~canUpd}}
          {{if ~canDel}}
          &nbsp;
          <a href="index.php?page=Sec_Usuario&mode=DEL&usercod={{usercod}}">Eliminar</a>
          {{endif ~canDel}}
        </td>
      </tr>
      {{endfor usuarios}}
    </tbody>
  </table>
  {{pagination}}
</section>

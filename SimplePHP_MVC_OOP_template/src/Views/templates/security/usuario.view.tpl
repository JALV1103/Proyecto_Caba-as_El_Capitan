<section class="container-m row px-4 py-4">
  <h1>{{FormTitle}}</h1>
</section>
<section class="container-m row px-4 py-4">
  {{with usuario}}
  <form action="index.php?page=Sec_Usuario&mode={{~mode}}&usercod={{usercod}}" method="POST" class="col-12 col-m-8 offset-m-2">
    <div class="row my-2 align-center">
      <label class="col-12 col-m-3" for="usercodD">Código</label>
      <input class="col-12 col-m-9" readonly disabled type="text" name="usercodD" id="usercodD" placeholder="Código" value="{{usercod}}" />
      <input type="hidden" name="mode" value="{{~mode}}" />
      <input type="hidden" name="usercod" value="{{usercod}}" />
      <input type="hidden" name="usuario_xss_token" value="{{~usuario_xss_token}}" />
    </div>
    <div class="row my-2 align-center">
      <label class="col-12 col-m-3" for="useremail">Correo</label>
      <input class="col-12 col-m-9" {{~readonly}} type="text" name="useremail" id="useremail" maxlength="80" placeholder="Correo del usuario" value="{{useremail}}" />
      {{if useremail_error}}
      <div class="col-12 col-m-9 offset-m-3 error">
        {{useremail_error}}
      </div>
      {{endif useremail_error}}
    </div>
    <div class="row my-2 align-center">
      <label class="col-12 col-m-3" for="username">Nombre</label>
      <input class="col-12 col-m-9" {{~readonly}} type="text" name="username" id="username" maxlength="80" placeholder="Nombre del usuario" value="{{username}}" />
      {{if username_error}}
      <div class="col-12 col-m-9 offset-m-3 error">
        {{username_error}}
      </div>
      {{endif username_error}}
    </div>
    {{if ~showPassword}}
    <div class="row my-2 align-center">
      <label class="col-12 col-m-3" for="userpswd">Contraseña</label>
      <input class="col-12 col-m-9"  type="password" autocomplete="new-password" name="userpswd" id="userpswd" maxlength="32" placeholder="{{~pswdHint}}" value="" />
      {{if userpswd_error}}
      <div class="col-12 col-m-9 offset-m-3 error">
        {{userpswd_error}}
      </div>
      {{endif userpswd_error}}
    </div>
    {{endif ~showPassword}}
    <div class="row my-2 align-center">
      <label class="col-12 col-m-3" for="usertipo">Tipo</label>
      <select name="usertipo" id="usertipo" class="col-12 col-m-9" {{if ~readonly}} readonly disabled {{endif ~readonly}}>
        <option value="ADM" {{usertipo_adm}}>Administrador</option>
        <option value="RES" {{usertipo_res}}>Encargado de reservaciones</option>
        <option value="PBL" {{usertipo_pbl}}>Cliente (público)</option>
      </select>
      {{if usertipo_error}}
      <div class="col-12 col-m-9 offset-m-3 error">
        {{usertipo_error}}
      </div>
      {{endif usertipo_error}}
    </div>
    <div class="row my-2 align-center">
      <label class="col-12 col-m-3" for="userest">Estado</label>
      <select name="userest" id="userest" class="col-12 col-m-9" {{if ~readonly}} readonly disabled {{endif ~readonly}}>
        <option value="ACT" {{userest_act}}>Activo</option>
        <option value="INA" {{userest_ina}}>Inactivo</option>
        <option value="BLQ" {{userest_blq}}>Bloqueado</option>
        <option value="SUS" {{userest_sus}}>Suspendido</option>
      </select>
      {{if userest_error}}
      <div class="col-12 col-m-9 offset-m-3 error">
        {{userest_error}}
      </div>
      {{endif userest_error}}
    </div>
    <div class="row my-2 align-center">
      <label class="col-12 col-m-3" for="rolescod">Rol</label>
      <select name="rolescod" id="rolescod" class="col-12 col-m-9" {{if ~readonly}} readonly disabled {{endif ~readonly}}>
        <option value="">Seleccione un rol</option>
        {{foreach ~rolesOptions}}
        <option value="{{rolescod}}" {{selected}}>{{rolesdsc}}</option>
        {{endfor ~rolesOptions}}
      </select>
      {{if rolescod_error}}
      <div class="col-12 col-m-9 offset-m-3 error">
        {{rolescod_error}}
      </div>
      {{endif rolescod_error}}
    </div>
    {{endwith usuario}}
    <div class="row my-4 align-center flex-end">
      {{if showCommitBtn}}
      <button class="primary col-12 col-m-2" type="submit" name="btnConfirmar">Confirmar</button>
      &nbsp;
      {{endif showCommitBtn}}
      <button class="col-12 col-m-2" type="button" id="btnCancelar">
        {{if showCommitBtn}}
        Cancelar
        {{endif showCommitBtn}}
        {{ifnot showCommitBtn}}
        Regresar
        {{endifnot showCommitBtn}}
      </button>
    </div>
  </form>
</section>

<script>
  document.addEventListener("DOMContentLoaded", ()=>{
    const btnCancelar = document.getElementById("btnCancelar");
    btnCancelar.addEventListener("click", (e)=>{
      e.preventDefault();
      e.stopPropagation();
      window.location.assign("index.php?page=Sec_Usuarios");
    });
  });
</script>

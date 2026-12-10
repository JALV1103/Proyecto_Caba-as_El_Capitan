<section class="ec-section cabanas">
  <div class="ec-container">
    <span class="ec-kicker ec-kicker--green">Administración</span>
    <h2 class="ec-section-title">Cuentas de Administrador</h2>
    <p class="ec-section-desc">Solo los usuarios con rol <strong>ADMIN</strong> pueden acceder a esta pantalla y crear nuevos administradores.</p>

    {{if successMsg}}
    <div class="ec-card" style="margin-bottom:1.25rem; border-left:4px solid #2b6e44; background:#f2fbf5; color:#1f4f32;">
      <strong>{{successMsg}}</strong>
    </div>
    {{endif successMsg}}

    {{if generalError}}
    <div class="error" style="margin-bottom:1.25rem;">{{generalError}}</div>
    {{endif generalError}}

    <form method="post" action="index.php?page=Mnt-Users-AdminUsers" class="ec-card" style="margin-bottom:1.5rem;">
      <input type="hidden" name="token" value="{{token}}" />
      <h3 style="margin-top:0;">Nuevo Administrador</h3>

      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
        <div>
          <label for="txtName">Nombre Completo</label>
          <input id="txtName" name="txtName" type="text" value="{{txtName}}" placeholder="Nombre completo" required />
          {{if errorName}}<div class="error">{{errorName}}</div>{{endif errorName}}
        </div>

        <div>
          <label for="txtEmail">Correo Electrónico</label>
          <input id="txtEmail" name="txtEmail" type="email" value="{{txtEmail}}" placeholder="Correo electrónico" required />
          {{if errorEmail}}<div class="error">{{errorEmail}}</div>{{endif errorEmail}}
        </div>

        <div>
          <label for="txtPhone">Teléfono (Opcional)</label>
          <input id="txtPhone" name="txtPhone" type="tel" value="{{txtPhone}}" placeholder="Teléfono" />
          {{if errorPhone}}<div class="error">{{errorPhone}}</div>{{endif errorPhone}}
        </div>

        <div>
          <label for="txtPswd">Contraseña</label>
          <input id="txtPswd" name="txtPswd" type="password" placeholder="Contraseña" required />
          {{if errorPswd}}<div class="error">{{errorPswd}}</div>{{endif errorPswd}}
        </div>

        <div>
          <label for="txtConfirmPswd">Confirmar Contraseña</label>
          <input id="txtConfirmPswd" name="txtConfirmPswd" type="password" placeholder="Confirmar contraseña" required />
          {{if errorConfirmPswd}}<div class="error">{{errorConfirmPswd}}</div>{{endif errorConfirmPswd}}
        </div>
      </div>

      <div style="margin-top:1rem;">
        <button type="submit">Crear Administrador</button>
      </div>
    </form>

    <div class="ec-card WWList" style="overflow-x:auto;">
      <h3 style="margin-top:0;">Usuarios Registrados ({{totalUsuarios}})</h3>
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Nombre</th>
            <th>Correo</th>
            <th>Teléfono</th>
            <th>Rol</th>
            <th>Estado</th>
            <th>Registro</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          {{foreach usuarios}}
          <tr>
            <td><strong>#{{usercod}}</strong></td>
            <td>{{username}}</td>
            <td>{{useremail}}</td>
            <td>{{userphone}}</td>
            <td><span class="ec-cabin-tag">{{roles}}</span></td>
            <td><strong style="color:{{estadoColor}};">{{estado}}</strong></td>
            <td>{{fecha}}</td>
            <td>
              {{if esMismoUsuario}}
              <small style="color:#6e5a4d;">Tu cuenta</small>
              {{endif esMismoUsuario}}
              {{if puedeCambiar}}
              <form method="post" action="index.php?page=Mnt-Users-AdminUsers" style="margin:0;">
                <input type="hidden" name="token" value="{{token}}" />
                <input type="hidden" name="action" value="toggle_estado" />
                <input type="hidden" name="usercod" value="{{usercod}}" />
                <input type="hidden" name="estado" value="{{nuevoEstado}}" />
                <button type="submit" style="{{accionStyle}}">{{accionLabel}}</button>
              </form>
              {{endif puedeCambiar}}
            </td>
          </tr>
          {{endfor usuarios}}
        </tbody>
      </table>
    </div>
  </div>
</section>

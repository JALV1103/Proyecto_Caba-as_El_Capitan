<section class="ec-section">
  <div class="ec-container">
    <form class="grid" method="post" action="index.php?page=sec_register">
      <input type="hidden" name="token" value="{{token}}" />
      <section class="depth-1 row col-12 col-m-8 offset-m-2 col-xl-6 offset-xl-3 py-4 px-4">
        <div class="col-12">
          <span class="ec-kicker ec-kicker--green">Cabañas El Capitán</span>
          <h1 style="margin: 0.25rem 0 0.5rem;">Crea tu cuenta</h1>
          <p style="margin: 0; color: #6e5a4d;">Regístrate para reservar cabañas, pagar en línea y ver tu historial.</p>
        </div>

        {{if generalError}}
          <div class="error col-12 py-2">{{generalError}}</div>
        {{endif generalError}}

        <div class="row col-12 py-2">
          <label class="col-12 col-m-4 flex align-center" for="txtName">Nombre Completo</label>
          <div class="col-12 col-m-8">
            <input class="width-full" type="text" id="txtName" name="txtName" value="{{txtName}}" placeholder="Nombre completo" required />
          </div>
          {{if errorName}}
            <div class="error col-12 py-2 col-m-8 offset-m-4">{{errorName}}</div>
          {{endif errorName}}
        </div>

        <div class="row col-12 py-2">
          <label class="col-12 col-m-4 flex align-center" for="txtEmail">Correo Electrónico</label>
          <div class="col-12 col-m-8">
            <input class="width-full" type="email" id="txtEmail" name="txtEmail" value="{{txtEmail}}" placeholder="Correo electrónico" required />
          </div>
          {{if errorEmail}}
            <div class="error col-12 py-2 col-m-8 offset-m-4">{{errorEmail}}</div>
          {{endif errorEmail}}
        </div>

        <div class="row col-12 py-2">
          <label class="col-12 col-m-4 flex align-center" for="txtPhone">Teléfono (Opcional)</label>
          <div class="col-12 col-m-8">
            <input class="width-full" type="tel" id="txtPhone" name="txtPhone" value="{{txtPhone}}" placeholder="Teléfono" />
          </div>
          {{if errorPhone}}
            <div class="error col-12 py-2 col-m-8 offset-m-4">{{errorPhone}}</div>
          {{endif errorPhone}}
        </div>

        <div class="row col-12 py-2">
          <label class="col-12 col-m-4 flex align-center" for="txtPswd">Contraseña</label>
          <div class="col-12 col-m-8">
            <input class="width-full" type="password" id="txtPswd" name="txtPswd" value="{{txtPswd}}" placeholder="Contraseña" required />
          </div>
          {{if errorPswd}}
            <div class="error col-12 py-2 col-m-8 offset-m-4">{{errorPswd}}</div>
          {{endif errorPswd}}
        </div>

        <div class="row col-12 py-2">
          <label class="col-12 col-m-4 flex align-center" for="txtConfirmPswd">Confirmar Contraseña</label>
          <div class="col-12 col-m-8">
            <input class="width-full" type="password" id="txtConfirmPswd" name="txtConfirmPswd" value="{{txtConfirmPswd}}" placeholder="Confirmar contraseña" required />
          </div>
          {{if errorConfirmPswd}}
            <div class="error col-12 py-2 col-m-8 offset-m-4">{{errorConfirmPswd}}</div>
          {{endif errorConfirmPswd}}
        </div>

        <div class="row col-12 flex-end align-center px-4 py-3" style="gap: 1rem;">
          <a href="index.php?page=sec_login" class="link">¿Ya tienes cuenta? Inicia sesión</a>
          <button class="primary" id="btnSignin" type="submit">Crear Cuenta</button>
        </div>
      </section>
    </form>
  </div>
</section>

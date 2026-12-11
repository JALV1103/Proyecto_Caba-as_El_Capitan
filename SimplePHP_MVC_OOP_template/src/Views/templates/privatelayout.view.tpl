<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cabañas El Capitán - {{SITE_TITLE}}</title>
  <link rel="icon" type="image/webp" href="{{BASE_DIR}}/public/imgs/logo_1.webp" />
  <link rel="preconnect" href="https://fonts.gstatic.com">
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{BASE_DIR}}/public/css/appstyle.css" />
  <link rel="stylesheet" href="{{BASE_DIR}}/public/css/elcapitan.css?v=2" />
  <script src="https://kit.fontawesome.com/{{FONT_AWESOME_KIT}}.js" crossorigin="anonymous"></script>
  {{foreach SiteLinks}}
    <link rel="stylesheet" href="{{~BASE_DIR}}/{{this}}" />
  {{endfor SiteLinks}}
  {{foreach BeginScripts}}
    <script src="{{~BASE_DIR}}/{{this}}"></script>
  {{endfor BeginScripts}}
</head>
<body class="ec-body">
  <header class="ec-header">
    <div class="ec-header-inner">
      <input type="checkbox" class="ec-nav-toggle" id="ec_nav_toggle" />
      <div class="ec-brand-row">
        <a href="index.php?page={{PRIVATE_DEFAULT_CONTROLLER}}" class="ec-brand">
          <img src="{{BASE_DIR}}/public/imgs/logo_1.webp" alt="Logo Cabañas El Capitán" />
          <span>
            <strong class="ec-brand-title">Cabañas El Capitán</strong>
            <small class="ec-brand-slogan">Descanso, paisaje y experiencias a medida</small>
          </span>
        </a>
        <label for="ec_nav_toggle" class="ec-nav-toggle-label" aria-label="Menú">
          <span></span>
          <span></span>
          <span></span>
        </label>
      </div>
      <nav class="ec-nav" id="menu">
        <ul>
          <li><a href="index.php?page={{PRIVATE_DEFAULT_CONTROLLER}}"><i class="fas fa-home"></i>&nbsp;Inicio</a></li>
          {{foreach NAVIGATION}}
            <li><a href="{{nav_url}}">{{nav_label}}</a></li>
          {{endfor NAVIGATION}}
          <li><a href="index.php?page=sec_logout"><i class="fas fa-sign-out-alt"></i>&nbsp;Salir</a></li>
        </ul>
      </nav>
      {{with login}}
        <span class="ec-user-pill">{{userName}}</span>
      {{endwith login}}
    </div>
  </header>
  <main class="ec-main">
    {{{page_content}}}
  </main>
  <footer class="ec-footer">
    <div class="ec-container">
      <div class="ec-footer-grid">
        <div>
          <h4>Cabañas El Capitán</h4>
          <p>Un refugio natural en la Isla del Tigre, Golfo de Fonseca, Honduras.</p>
        </div>
        <div>
          <h4>Explorar</h4>
          <ul>
            <li><a href="index.php?page={{PRIVATE_DEFAULT_CONTROLLER}}">Inicio</a></li>
            {{foreach NAVIGATION}}
              <li><a href="{{nav_url}}">{{nav_label}}</a></li>
            {{endfor NAVIGATION}}
          </ul>
        </div>
        <div>
          <h4>Contacto</h4>
          <p>Aldea San Pablo, frente al mirador</p>
          <p>Amapala, Valle, Honduras</p>
          <p>Tel: +504 3284-9397</p>
        </div>
      </div>
      <div class="ec-footer-bottom">
        Cabañas El Capitán · {{~CURRENT_YEAR}} &copy; Todos los derechos reservados.
      </div>
    </div>
  </footer>
  <script src="{{BASE_DIR}}/public/js/password-toggle.js?v=2" data-icon="{{BASE_DIR}}/public/imgs/ojito.png" defer></script>
  {{foreach EndScripts}}
    <script src="{{~BASE_DIR}}/{{this}}"></script>
  {{endfor EndScripts}}
</body>
</html>

<section class="ec-hero">
  <div class="ec-container ec-hero-grid">
    <div>
      <span class="ec-kicker">Isla del Tigre · Amapala, Honduras</span>
      <h1>Descanso, paisaje y experiencias a medida</h1>
      <p>
        Un refugio frente al Golfo de Fonseca con cabañas equipadas, vistas únicas y reservaciones en línea
        para disfrutar en familia o en pareja.
      </p>
      <div class="ec-btn-group">
        <a href="index.php?page=Cart-Catalog" class="ec-btn ec-btn-sand">Reservar Cabañas</a>
        <a href="index.php?page=Sec_Login" class="ec-btn ec-btn-outline-light">Iniciar Sesión</a>
      </div>
    </div>
    <div>
      <img src="{{BASE_DIR}}/public/imgs/cabanas/area_social_1.jpg" alt="Área Social Cabañas El Capitán" class="ec-hero-img" />
    </div>
  </div>
</section>

<section class="ec-section" id="cabanas">
  <div class="ec-container">
    <span class="ec-kicker ec-kicker--green">Nuestras Cabañas</span>
    <h2 class="ec-section-title">Alojamientos disponibles</h2>
    <p class="ec-section-desc">Conoce los espacios disponibles en Cabañas El Capitán.</p>

    {{if noCabanas}}
    <div class="ec-card">
      <p>Por el momento no hay cabañas disponibles para mostrar.</p>
    </div>
    {{endif noCabanas}}

    {{if hasCabanas}}
    <div class="ec-cabins-grid">
      {{foreach cabanas}}
      <article class="ec-cabin-card">
        <img src="{{~BASE_DIR}}/public/imgs/cabanas/{{imagen}}" alt="{{nombre}}" />
        <div class="ec-cabin-body">
          <span class="ec-cabin-tag">N.º {{numero}} · {{capacidad}}</span>
          <h3>{{nombre}}</h3>
          <p>{{descripcion}}</p>
          <a href="index.php?page=Cart-CartForm&mode=INS&id_cabana={{id_cabana}}" class="ec-btn ec-btn-primary">Desde {{precioAdulto}} / noche</a>
        </div>
      </article>
      {{endfor cabanas}}
    </div>
    {{endif hasCabanas}}
  </div>
</section>

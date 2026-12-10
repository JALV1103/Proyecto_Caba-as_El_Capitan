<section class="cabanas">
<form class="tarjeta" action="{{action}}" method="post" enctype="multipart/form-data">
<h2>{{titulo}}</h2>
<input type="hidden" name="token" value="{{token}}" />
<input type="hidden" name="imagen" value="{{imagen}}" />
{{foreach errores}}
<p class="error">{{error}}</p>
{{endfor errores}}
<div class="campos">
<div>
<label for="numero_cabana">Número de cabaña *</label>
<input id="numero_cabana" name="numero_cabana" type="number" value="{{numero_cabana}}" min="1" required {{readonly}} />
</div>
<div>
<label for="nombre">Nombre de la cabaña *</label>
<input id="nombre" name="nombre" type="text" value="{{nombre}}" maxlength="100" required {{readonly}} />
</div>
<div>
<label for="estado">Estado</label>
<select id="estado" name="estado" {{disabled}}>
<option value="DISPONIBLE" {{selDisponible}}>Disponible</option>
<option value="MANTENIMIENTO" {{selMantenimiento}}>Mantenimiento</option>
</select>
</div>
<div>
<label for="capacidad_adultos">Capacidad adultos *</label>
<input id="capacidad_adultos" name="capacidad_adultos" type="number" value="{{capacidad_adultos}}" min="1" required {{readonly}} />
</div>
<div>
<label for="capacidad_ninos">Capacidad niños *</label>
<input id="capacidad_ninos" name="capacidad_ninos" type="number" value="{{capacidad_ninos}}" min="0" required {{readonly}} />
</div>
<div>
<label for="capacidad_total">Capacidad total *</label>
<input id="capacidad_total" name="capacidad_total" type="number" value="{{capacidad_total}}" min="1" required {{readonly}} />
</div>
<div>
<label for="precio_adulto">Precio adulto (L.) *</label>
<input id="precio_adulto" name="precio_adulto" type="number" value="{{precio_adulto}}" min="0" step="0.01" required {{readonly}} />
</div>
<div>
<label for="precio_nino">Precio niño (L.) *</label>
<input id="precio_nino" name="precio_nino" type="number" value="{{precio_nino}}" min="0" step="0.01" required {{readonly}} />
</div>
<div class="ancho">
<label for="imagen_archivo">Imagen de la cabaña</label>
<div class="cabanas-preview">
<img id="cabanaPreviewImg" src="{{BASE_DIR}}/public/imgs/cabanas/{{imagen}}" alt="{{nombre}}" />
<span>Archivo: <strong id="cabanaPreviewName">{{imagen}}</strong></span>
</div>
{{if canUpload}}
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.85rem;">
<div>
<label for="imagen_existente" style="font-size:0.85rem;">Elegir de la carpeta</label>
<select id="imagen_existente" name="imagen_existente">
{{foreach imagenesDisponibles}}
<option value="{{archivo}}" {{selected}}>{{archivo}}</option>
{{endfor imagenesDisponibles}}
</select>
</div>
<div>
<label for="imagen_archivo" style="font-size:0.85rem;">O subir nueva imagen (JPG, PNG, WEBP)</label>
<input id="imagen_archivo" name="imagen_archivo" type="file" accept="image/jpeg,image/png,image/webp" />
</div>
</div>
{{endif canUpload}}
</div>
<div class="ancho">
<label for="descripcion">Descripción</label>
<textarea id="descripcion" name="descripcion" rows="4" {{readonly}}>{{descripcion}}</textarea>
</div>
</div>
<div class="acciones">
{{if showGuardar}}
<button type="submit">{{boton}}</button>
{{endif showGuardar}}
<a href="index.php?page=Mnt-Cabanas-CabanaList">Volver al listado</a>
</div>
</form>
</section>
{{if canUpload}}
<script>
(function(){
  var baseDir = "{{BASE_DIR}}";
  var imgEl = document.getElementById("cabanaPreviewImg");
  var nameEl = document.getElementById("cabanaPreviewName");
  var selectEl = document.getElementById("imagen_existente");
  var fileEl = document.getElementById("imagen_archivo");
  if (selectEl && imgEl && nameEl) {
    selectEl.addEventListener("change", function() {
      if (fileEl) { fileEl.value = ""; }
      imgEl.src = baseDir + "/public/imgs/cabanas/" + selectEl.value;
      nameEl.textContent = selectEl.value;
    });
  }
  if (fileEl && imgEl && nameEl) {
    fileEl.addEventListener("change", function() {
      var file = fileEl.files && fileEl.files[0];
      if (!file) { return; }
      imgEl.src = URL.createObjectURL(file);
      nameEl.textContent = file.name + " (nueva por guardar)";
    });
  }
})();
</script>
{{endif canUpload}}

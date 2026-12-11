document.addEventListener("DOMContentLoaded", function () {
  var scriptEl = document.querySelector('script[src*="password-toggle.js"]');
  var iconSrc = (scriptEl && scriptEl.getAttribute("data-icon")) || "public/imgs/ojito.png";

  var inputs = document.querySelectorAll('input[type="password"]');
  inputs.forEach(function (input) {
    if (!input.parentNode || input.parentNode.classList.contains("ec-password-wrap")) {
      return;
    }

    var wrap = document.createElement("div");
    wrap.className = "ec-password-wrap";

    Array.from(input.classList).forEach(function (cls) {
      if (/^(col-|offset-)/.test(cls)) {
        wrap.classList.add(cls);
        input.classList.remove(cls);
      }
    });

    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = "ec-password-toggle";
    btn.setAttribute("aria-label", "Mostrar contraseña");
    btn.setAttribute("title", "Mostrar contraseña");
    btn.setAttribute("aria-pressed", "false");

    var img = document.createElement("img");
    img.src = iconSrc;
    img.width = 18;
    img.height = 18;
    img.style.width = "18px";
    img.style.height = "18px";
    img.alt = "";
    img.setAttribute("aria-hidden", "true");
    btn.appendChild(img);

    btn.addEventListener("click", function () {
      var visible = input.type === "text";
      input.type = visible ? "password" : "text";
      btn.classList.toggle("is-visible", !visible);
      var label = visible ? "Mostrar contraseña" : "Ocultar contraseña";
      btn.setAttribute("aria-label", label);
      btn.setAttribute("title", label);
      btn.setAttribute("aria-pressed", visible ? "false" : "true");
    });

    wrap.appendChild(btn);
  });
});

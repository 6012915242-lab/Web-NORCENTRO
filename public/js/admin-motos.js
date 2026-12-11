document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector("[data-moto-gallery-form]");
  const container = form?.querySelector("[data-color-groups]");
  const addButton = form?.querySelector("[data-add-color]");

  if (!form || !container || !addButton) {
    return;
  }

  form.querySelectorAll("[data-replace-photo]").forEach((item) => {
    const input = item.querySelector("[data-photo-replacement]");
    const preview = item.querySelector("[data-photo-preview]");
    const original = preview.src;
    let objectUrl;
    input.addEventListener("change", () => {
      if (objectUrl) URL.revokeObjectURL(objectUrl);
      const file = input.files?.[0];
      if (file && (file.size > 5 * 1024 * 1024 || !["image/jpeg", "image/png", "image/webp"].includes(file.type))) {
        input.value = "";
        alert("Selecciona una imagen JPG, PNG o WEBP de máximo 5 MB.");
      }
      objectUrl = input.files?.[0] ? URL.createObjectURL(input.files[0]) : null;
      preview.src = objectUrl || original;
    });
  });

  const bindGroup = (group) => {
    const grid = group.querySelector("[data-new-photos]");
    const counter = group.querySelector("[data-file-count]");
    const addPhoto = group.querySelector("[data-add-photo]");
    const removeButton = group.querySelector("[data-remove-color]");
    const name = group.querySelector('input[name$="[nombre]"]');
    const refresh = () => {
      const slots = [...grid.children];
      const files = slots.filter(slot => slot.querySelector("input").files.length);
      slots.forEach((slot, i) => {
        slot.querySelector("strong").textContent = `Imagen ${i + 1}`;
        slot.querySelector("button").disabled = slots.length === 1;
        slot.querySelector("input").required = i === 0 && files.length === 0 && (name.required || name.value.trim() !== "");
      });
      addPhoto.disabled = slots.length >= 10;
      counter.textContent = `${files.length} de 10 fotografías seleccionadas.`;
    };
    const addSlot = () => {
      if (grid.children.length >= 10) return;
      const slot = document.createElement("div");
      slot.className = "nc-new-slot";
      slot.innerHTML = '<strong></strong><div class="nc-new-placeholder">Vista previa</div><img hidden alt="Vista previa"><label>Seleccionar imagen<input type="file" accept="image/jpeg,image/png,image/webp" name="imagenes_color[0][]"></label><button type="button" class="button subtle">Quitar</button>';
      const input = slot.querySelector("input");
      const preview = slot.querySelector("img");
      const placeholder = slot.querySelector(".nc-new-placeholder");
      input.name = `imagenes_color[${name.name.match(/\[(\d+)\]/)[1]}][]`;
      let url;
      input.addEventListener("change", () => {
        if (url) URL.revokeObjectURL(url);
        const file = input.files[0];
        if (file && (file.size > 5 * 1024 * 1024 || !["image/jpeg", "image/png", "image/webp"].includes(file.type))) {
          input.value = "";
          alert("Selecciona una imagen JPG, PNG o WEBP de máximo 5 MB.");
        }
        url = input.files[0] ? URL.createObjectURL(input.files[0]) : null;
        if (url) preview.src = url;
        else preview.removeAttribute("src");
        preview.hidden = !url;
        placeholder.hidden = !!url;
        refresh();
      });
      slot.querySelector("button").addEventListener("click", () => {
        if (url) URL.revokeObjectURL(url);
        slot.remove();
        refresh();
      });
      grid.appendChild(slot);
      refresh();
    };
    grid.replaceChildren();
    addPhoto.addEventListener("click", addSlot);
    name.addEventListener("input", refresh);
    for (let i = 0; i < 3; i++) addSlot();

    removeButton?.addEventListener("click", () => {
      group.remove();
      renumberGroups();
    });
  };

  const renumberGroups = () => {
    const groups = [...container.querySelectorAll("[data-color-group]")];

    groups.forEach((group, index) => {
      const legend = group.querySelector("legend");
      if (legend) {
        legend.textContent = `Color ${index + 1}`;
      }

      group.querySelectorAll("[name]").forEach((field) => {
        field.name = field.name.replace(/\[\d+\]/, `[${index}]`);
      });

      const removeButton = group.querySelector("[data-remove-color]");
      if (removeButton) {
        removeButton.hidden = groups.length === 1;
      }
    });

    addButton.disabled = groups.length >= 6;
  };

  addButton.addEventListener("click", () => {
    const groups = container.querySelectorAll("[data-color-group]");
    if (groups.length >= 6) {
      return;
    }

    const template = groups[0];
    const clone = template.cloneNode(true);

    clone.querySelector("[data-new-photos]").replaceChildren();
    clone.querySelectorAll("input").forEach((input) => {
      if (input.type === "color") {
        input.value = "#cccccc";
      } else {
        input.value = "";
      }

      if (input.name.includes("[nombre]") || input.type === "file") {
        input.required = true;
      }
    });

    const counter = clone.querySelector("[data-file-count]");
    if (counter) {
      counter.textContent = "Selecciona entre 1 y 10 fotografías.";
      counter.classList.remove("error-text");
    }

    container.appendChild(clone);
    bindGroup(clone);
    renumberGroups();
  });

  container.querySelectorAll("[data-color-group]").forEach(bindGroup);
  renumberGroups();
});

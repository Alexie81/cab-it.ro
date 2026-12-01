(function () {
  "use strict";

  var triggers = Array.prototype.slice.call(document.querySelectorAll("[data-case-gallery-item]"));
  if (!triggers.length) return;

  var items = [];
  var triggerIndexes = [];
  var itemIndexBySource = Object.create(null);
  triggers.forEach(function (trigger) {
    var image = trigger.querySelector("img");
    var src = trigger.getAttribute("data-gallery-src") || (image ? image.currentSrc || image.src : "");
    if (!src) {
      triggerIndexes.push(-1);
      return;
    }
    var absoluteSource;
    try {
      absoluteSource = new URL(src, document.baseURI).href;
    } catch (error) {
      absoluteSource = src;
    }
    var existingIndex = itemIndexBySource[absoluteSource];
    if (typeof existingIndex !== "number") {
      existingIndex = items.length;
      itemIndexBySource[absoluteSource] = existingIndex;
      items.push({
        src: src,
        alt: image ? image.alt : "Imagine din galeria proiectului",
        trigger: trigger
      });
    }
    triggerIndexes.push(existingIndex);
  });
  if (!items.length) return;

  var viewer = document.createElement("div");
  viewer.className = "case-gallery-viewer";
  viewer.hidden = true;
  viewer.setAttribute("aria-hidden", "true");
  viewer.innerHTML = [
    '<button class="case-gallery-viewer__backdrop" type="button" data-gallery-close tabindex="-1" aria-label="Închide galeria"></button>',
    '<div class="case-gallery-viewer__dialog" role="dialog" aria-modal="true" aria-label="Imagine mărită din galeria proiectului" tabindex="-1">',
      '<header class="case-gallery-viewer__topbar">',
        '<span class="case-gallery-viewer__count" data-gallery-count></span>',
        '<h2 class="case-gallery-viewer__title" data-gallery-title></h2>',
        '<div class="case-gallery-viewer__controls">',
          '<button class="case-gallery-viewer__button" type="button" data-gallery-zoom-out aria-label="Micșorează"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M8 11h6m2 5 5 5"/></svg></button>',
          '<button class="case-gallery-viewer__button" type="button" data-gallery-reset aria-label="Resetează zoomul"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 15v5h-5M5 5a9 9 0 0 1 14 3M19 19A9 9 0 0 1 5 16"/></svg></button>',
          '<button class="case-gallery-viewer__button" type="button" data-gallery-zoom-in aria-label="Mărește"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M8 11h6m-3-3v6m5 2 5 5"/></svg></button>',
          '<button class="case-gallery-viewer__button" type="button" data-gallery-close aria-label="Închide"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14M19 5 5 19"/></svg></button>',
        '</div>',
      '</header>',
      '<div class="case-gallery-viewer__stage" data-gallery-stage>',
        '<img class="case-gallery-viewer__image" data-gallery-image alt="" draggable="false">',
        '<button class="case-gallery-viewer__nav case-gallery-viewer__nav--prev" type="button" data-gallery-prev aria-label="Imaginea anterioară"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>',
        '<button class="case-gallery-viewer__nav case-gallery-viewer__nav--next" type="button" data-gallery-next aria-label="Imaginea următoare"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>',
      '</div>',
      '<footer class="case-gallery-viewer__footer"><span>Rotiță pentru zoom · trage imaginea · pinch pe telefon</span><span class="case-gallery-viewer__zoom-value" data-gallery-zoom-value>100%</span></footer>',
    '</div>'
  ].join("");
  document.body.appendChild(viewer);

  var dialog = viewer.querySelector(".case-gallery-viewer__dialog");
  var stage = viewer.querySelector("[data-gallery-stage]");
  var image = viewer.querySelector("[data-gallery-image]");
  var title = viewer.querySelector("[data-gallery-title]");
  var count = viewer.querySelector("[data-gallery-count]");
  var zoomValue = viewer.querySelector("[data-gallery-zoom-value]");
  var currentIndex = 0;
  var scale = 1;
  var offsetX = 0;
  var offsetY = 0;
  var returnFocus = null;
  var pointers = new Map();
  var gesture = null;
  var minScale = 1;
  var maxScale = 6;

  function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
  }

  function clampOffsets() {
    if (scale <= 1) {
      offsetX = 0;
      offsetY = 0;
      return;
    }
    var maxX = Math.max(0, (image.offsetWidth * scale - stage.clientWidth) / 2);
    var maxY = Math.max(0, (image.offsetHeight * scale - stage.clientHeight) / 2);
    offsetX = clamp(offsetX, -maxX, maxX);
    offsetY = clamp(offsetY, -maxY, maxY);
  }

  function paint() {
    clampOffsets();
    image.style.transform = "translate3d(" + offsetX + "px," + offsetY + "px,0) scale(" + scale + ")";
    stage.classList.toggle("is-zoomed", scale > 1.001);
    zoomValue.textContent = Math.round(scale * 100) + "%";
  }

  function resetZoom() {
    scale = 1;
    offsetX = 0;
    offsetY = 0;
    gesture = null;
    paint();
  }

  function setScale(nextScale, clientX, clientY) {
    var previousScale = scale;
    var next = clamp(nextScale, minScale, maxScale);
    if (Math.abs(next - previousScale) < 0.001) return;
    if (typeof clientX === "number" && typeof clientY === "number") {
      var rect = stage.getBoundingClientRect();
      var focusX = clientX - (rect.left + rect.width / 2);
      var focusY = clientY - (rect.top + rect.height / 2);
      var ratio = next / previousScale;
      offsetX = focusX - (focusX - offsetX) * ratio;
      offsetY = focusY - (focusY - offsetY) * ratio;
    }
    scale = next;
    paint();
  }

  function showItem(index) {
    currentIndex = (index + items.length) % items.length;
    var item = items[currentIndex];
    resetZoom();
    image.alt = item.alt;
    image.src = item.src;
    title.textContent = item.alt;
    count.textContent = (currentIndex + 1) + " / " + items.length;
  }

  function open(index, trigger) {
    returnFocus = trigger || document.activeElement;
    viewer.hidden = false;
    viewer.setAttribute("aria-hidden", "false");
    document.body.classList.add("case-gallery-open");
    showItem(index);
    window.requestAnimationFrame(function () { dialog.focus({ preventScroll: true }); });
  }

  function close() {
    if (viewer.hidden) return;
    viewer.hidden = true;
    viewer.setAttribute("aria-hidden", "true");
    document.body.classList.remove("case-gallery-open");
    pointers.clear();
    resetZoom();
    if (returnFocus && typeof returnFocus.focus === "function") returnFocus.focus({ preventScroll: true });
  }

  function change(direction) {
    showItem(currentIndex + direction);
  }

  triggers.forEach(function (trigger, index) {
    trigger.addEventListener("click", function () {
      if (triggerIndexes[index] >= 0) open(triggerIndexes[index], trigger);
    });
  });

  viewer.querySelectorAll("[data-gallery-close]").forEach(function (button) {
    button.addEventListener("click", close);
  });
  viewer.querySelector("[data-gallery-prev]").addEventListener("click", function () { change(-1); });
  viewer.querySelector("[data-gallery-next]").addEventListener("click", function () { change(1); });
  viewer.querySelector("[data-gallery-zoom-in]").addEventListener("click", function () { setScale(scale + .5); });
  viewer.querySelector("[data-gallery-zoom-out]").addEventListener("click", function () { setScale(scale - .5); });
  viewer.querySelector("[data-gallery-reset]").addEventListener("click", resetZoom);

  stage.addEventListener("wheel", function (event) {
    event.preventDefault();
    var factor = event.deltaY < 0 ? 1.14 : 1 / 1.14;
    setScale(scale * factor, event.clientX, event.clientY);
  }, { passive: false });

  stage.addEventListener("dblclick", function (event) {
    event.preventDefault();
    if (scale > 1.05) resetZoom();
    else setScale(2.5, event.clientX, event.clientY);
  });

  function distance(left, right) {
    return Math.hypot(right.x - left.x, right.y - left.y);
  }

  function midpoint(left, right) {
    return { x: (left.x + right.x) / 2, y: (left.y + right.y) / 2 };
  }

  function beginGesture() {
    var active = Array.from(pointers.values());
    if (active.length >= 2) {
      var center = midpoint(active[0], active[1]);
      gesture = {
        type: "pinch",
        distance: Math.max(1, distance(active[0], active[1])),
        scale: scale,
        x: offsetX,
        y: offsetY,
        midpoint: center
      };
    } else if (active.length === 1) {
      gesture = { type: "drag", startX: active[0].x, startY: active[0].y, x: offsetX, y: offsetY };
    } else {
      gesture = null;
    }
  }

  stage.addEventListener("pointerdown", function (event) {
    if (event.button !== undefined && event.button !== 0) return;
    if (event.target.closest("[data-gallery-prev], [data-gallery-next]")) return;
    stage.setPointerCapture(event.pointerId);
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    beginGesture();
    stage.classList.add("is-dragging");
  });

  stage.addEventListener("pointermove", function (event) {
    if (!pointers.has(event.pointerId)) return;
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    var active = Array.from(pointers.values());
    if (active.length >= 2 && gesture && gesture.type === "pinch") {
      var center = midpoint(active[0], active[1]);
      var nextScale = clamp(gesture.scale * distance(active[0], active[1]) / gesture.distance, minScale, maxScale);
      var ratio = nextScale / gesture.scale;
      var rect = stage.getBoundingClientRect();
      var initialFocusX = gesture.midpoint.x - (rect.left + rect.width / 2);
      var initialFocusY = gesture.midpoint.y - (rect.top + rect.height / 2);
      var currentFocusX = center.x - (rect.left + rect.width / 2);
      var currentFocusY = center.y - (rect.top + rect.height / 2);
      scale = nextScale;
      offsetX = currentFocusX - (initialFocusX - gesture.x) * ratio;
      offsetY = currentFocusY - (initialFocusY - gesture.y) * ratio;
      paint();
    } else if (active.length === 1 && gesture && gesture.type === "drag" && scale > 1) {
      offsetX = gesture.x + active[0].x - gesture.startX;
      offsetY = gesture.y + active[0].y - gesture.startY;
      paint();
    }
  });

  function releasePointer(event) {
    pointers.delete(event.pointerId);
    if (!pointers.size) stage.classList.remove("is-dragging");
    beginGesture();
  }

  stage.addEventListener("pointerup", releasePointer);
  stage.addEventListener("pointercancel", releasePointer);
  image.addEventListener("load", paint);
  window.addEventListener("resize", paint, { passive: true });

  document.addEventListener("keydown", function (event) {
    if (viewer.hidden) return;
    if (event.key === "Escape") close();
    else if (event.key === "ArrowLeft") change(-1);
    else if (event.key === "ArrowRight") change(1);
    else if (event.key === "+" || event.key === "=") setScale(scale + .5);
    else if (event.key === "-") setScale(scale - .5);
    else if (event.key === "0") resetZoom();
  });
})();

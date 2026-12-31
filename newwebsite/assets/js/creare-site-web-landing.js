(function () {
  "use strict";

  var documentRoot = document;
  var reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var track = documentRoot.querySelector("[data-project-track]");
  var previousButton = documentRoot.querySelector("[data-project-prev]");
  var nextButton = documentRoot.querySelector("[data-project-next]");
  var currentLabel = documentRoot.querySelector("[data-project-current]");
  var cards = track ? Array.prototype.slice.call(track.querySelectorAll(".web-project")) : [];
  if (track && cards.length) {
    if (track.hasAttribute("data-defer-projects") && "IntersectionObserver" in window) {
      var nearby = new IntersectionObserver(function (entries) {
        if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
        nearby.disconnect();
        setupCarousel();
      }, { rootMargin: "540px 0px" });
      nearby.observe(track.closest(".web-project-carousel"));
    } else {
      setupCarousel();
    }
  }

  function setupCarousel() {
    var carousel = track.closest(".web-project-carousel");
    var viewport = carousel.querySelector(".web-project-viewport");
    var dotsHost = carousel.querySelector("[data-project-dots]");
    var count = cards.length;
    var position = count;
    var visibleCount = 1;
    var step = 0;
    var moving = false;
    var finishTimer = 0;
    var pointer = null;
    var suppressClickUntil = 0;
    var dots = [];

    // Full sets on both sides let the next cards remain visible across the seam.
    var before = document.createDocumentFragment();
    var after = document.createDocumentFragment();
    cards.forEach(function (card) {
      [before, after].forEach(function (fragment) {
        var clone = card.cloneNode(true);
        clone.setAttribute("data-project-clone", "");
        clone.querySelectorAll("[id]").forEach(function (element) { element.removeAttribute("id"); });
        fragment.appendChild(clone);
      });
      var dot = document.createElement("button");
      dot.type = "button";
      dot.setAttribute("aria-label", "Începe cu proiectul " + card.querySelector("h3").textContent);
      dot.addEventListener("click", function () {
        var current = ((position % count) + count) % count;
        var distance = dots.indexOf(dot) - current;
        if (distance > count / 2) distance -= count;
        if (distance < -count / 2) distance += count;
        moveCarousel(distance);
      });
      dotsHost.appendChild(dot);
      dots.push(dot);
    });
    track.prepend(before);
    track.appendChild(after);
    var renderedCards = Array.prototype.slice.call(track.children);
    carousel.classList.add("is-loop-ready");

    function updateAccessibility() {
      var current = ((position % count) + count) % count;
      if (currentLabel) currentLabel.textContent = String(current + 1);
      dots.forEach(function (dot, index) { dot.setAttribute("aria-current", String(index === current)); });
      renderedCards.forEach(function (card, index) {
        var visible = index >= position && index < position + visibleCount;
        // Only the visible copy is exposed to keyboard and assistive technology.
        card.setAttribute("aria-hidden", String(!visible));
        card.inert = !visible;
        card.querySelector("a").tabIndex = visible ? 0 : -1;
      });
    }

    function place(animate) {
      track.style.transition = animate && !reducedMotion ? "transform 420ms cubic-bezier(.22,.68,.22,1)" : "none";
      track.style.transform = "translate3d(" + (-position * step) + "px,0,0)";
      updateAccessibility();
    }

    function finishMove() {
      window.clearTimeout(finishTimer);
      moving = false;
      var normalized = count + ((position % count) + count) % count;
      if (position !== normalized) {
        var focusedIndex = renderedCards.findIndex(function (card) { return card.contains(document.activeElement); });
        var focusOffset = focusedIndex - position;
        position = normalized;
        place(false);
        if (focusedIndex !== -1 && focusOffset >= 0 && focusOffset < visibleCount) {
          renderedCards[position + focusOffset].querySelector("a").focus({ preventScroll: true });
        }
      }
    }

    function layoutCarousel(width) {
      finishMove();
      var columns = width >= 1000 ? 3 : width >= 620 ? 2 : 1;
      visibleCount = Math.min(columns, Math.max(1, count - 1));
      var gap = parseFloat(window.getComputedStyle(track).gap) || 0;
      var cardWidth = (width - gap * (visibleCount - 1)) / visibleCount;
      track.style.setProperty("--project-width", cardWidth + "px");
      step = cardWidth + gap;
      place(false);
    }

    function moveCarousel(direction) {
      if (moving || !direction) return;
      moving = true;
      position += direction;
      place(true);
      if (reducedMotion) finishMove();
      else finishTimer = window.setTimeout(finishMove, 480);
    }

    if (previousButton) previousButton.addEventListener("click", function () { moveCarousel(-1); });
    if (nextButton) nextButton.addEventListener("click", function () { moveCarousel(1); });
    track.addEventListener("transitionend", function (event) {
      if (event.target === track && event.propertyName === "transform") finishMove();
    });
    viewport.addEventListener("keydown", function (event) {
      if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
      event.preventDefault();
      viewport.focus({ preventScroll: true });
      moveCarousel(event.key === "ArrowRight" ? 1 : -1);
    });
    viewport.addEventListener("pointerdown", function (event) {
      if (!event.isPrimary || event.button !== 0) return;
      pointer = { id: event.pointerId, x: event.clientX, y: event.clientY, horizontal: false };
    });
    viewport.addEventListener("pointermove", function (event) {
      if (!pointer || pointer.id !== event.pointerId) return;
      var dx = event.clientX - pointer.x;
      var dy = event.clientY - pointer.y;
      if (Math.abs(dx) > 12 && Math.abs(dx) > Math.abs(dy) * 1.4) {
        pointer.horizontal = true;
        viewport.setPointerCapture(event.pointerId);
        event.preventDefault();
      }
    });
    viewport.addEventListener("pointerup", function (event) {
      if (!pointer || pointer.id !== event.pointerId) return;
      var dx = event.clientX - pointer.x;
      if (pointer.horizontal) {
        suppressClickUntil = Date.now() + 400;
        if (Math.abs(dx) > 38) moveCarousel(dx < 0 ? 1 : -1);
      }
      pointer = null;
      if (viewport.hasPointerCapture(event.pointerId)) viewport.releasePointerCapture(event.pointerId);
    });
    viewport.addEventListener("pointercancel", function () { pointer = null; });
    viewport.addEventListener("click", function (event) {
      if (Date.now() < suppressClickUntil) { event.preventDefault(); event.stopPropagation(); }
    }, true);
    viewport.addEventListener("dragstart", function (event) { event.preventDefault(); });
    // Measure after layout, without a synchronous width read after cloning the slides.
    if ("ResizeObserver" in window) {
      var measuredWidth = 0;
      new ResizeObserver(function (entries) {
        var width = entries[0].contentRect.width;
        if (width > 0 && measuredWidth !== width) {
          measuredWidth = width;
          layoutCarousel(width);
        }
      }).observe(viewport);
    } else {
      var resize = function () { layoutCarousel(viewport.clientWidth); };
      window.addEventListener("resize", resize, { passive: true });
      resize();
    }
  }

  var revealItems = documentRoot.querySelectorAll("[data-web-reveal]");
  if (reducedMotion || !("IntersectionObserver" in window)) {
    revealItems.forEach(function (item) {
      item.classList.add("is-visible");
    });
  } else {
    document.body.classList.add("web-motion-ready");
    var revealObserver = new IntersectionObserver(function (entries, observer) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add("is-visible");
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -35px" });

    revealItems.forEach(function (item) {
      revealObserver.observe(item);
    });
  }

  // Contact click measurement is shared by cabit-next.js.
})();

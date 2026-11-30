(() => {
  "use strict";

  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  if (reducedMotion.matches || !("IntersectionObserver" in window)) return;

  const root = document.documentElement;
  const page = document.querySelector("main");
  const targets = Array.from(document.querySelectorAll(
    ".reveal, main > section, main > article, .resident-layout__content > *, .admin-content > *, .dash-main > *, .auth-shell, .auth-panel"
  ));
  const targetSet = new Set(targets);
  const motionTargets = targets.filter((element) => {
    if (!element.matches(".reveal") && element.querySelector(".reveal")) return false;
    let parent = element.parentElement;
    while (parent) {
      if (parent.matches(".reveal")) return false;
      if (targetSet.has(parent) && !parent.querySelector(".reveal")) return false;
      parent = parent.parentElement;
    }
    return true;
  });

  if (!motionTargets.length) return;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add("is-visible");
      observer.unobserve(entry.target);
    });
  }, {
    rootMargin: "0px 0px -32px 0px",
    threshold: 0.08
  });

  motionTargets.forEach((element) => {
    element.classList.add("motion-item");
    const siblingIndex = Array.prototype.indexOf.call(element.parentElement.children, element);
    if (siblingIndex === 1 || siblingIndex === 2) {
      element.style.setProperty("--motion-delay", `${siblingIndex * 50}ms`);
    }
    const bounds = element.getBoundingClientRect();
    if (bounds.top < window.innerHeight && bounds.bottom > 0) {
      element.classList.add("is-visible");
    } else {
      observer.observe(element);
    }
  });

  if (page) page.classList.add("motion-page-enter");
  root.classList.add("motion-ready");
})();

/**
 * `?relation=` can open a tab that is off screen on a phone, and CSS cannot
 * scroll to it. Only the strip moves, never the page.
 */
document.addEventListener("livewire:navigated", () => {
  const strip = document.querySelector(
    ".fi-page-content > .fi-sc:first-child .fi-sc-tabs:not(.fi-contained) > .fi-tabs",
  );

  if (!strip) {
    return;
  }

  const reveal = () => {
    const tab = strip.querySelector(".fi-tabs-item.fi-active");

    if (tab) {
      const from = strip.getBoundingClientRect();
      const to = tab.getBoundingClientRect();

      strip.scrollLeft += to.left + to.width / 2 - (from.left + from.width / 2);
    }

    return tab !== null;
  };

  if (reveal()) {
    return;
  }

  // Filament loads its tabs component lazily and marks the active tab later.
  const observer = new MutationObserver(() => reveal() && observer.disconnect());

  observer.observe(strip, { subtree: true, attributeFilter: ["class"] });
});

// Browsers leave a partly visible tab where it is when it takes focus.
document.addEventListener("focusin", ({ target }) => {
  if (target.matches(".banner-tab, .fi-sc-tabs:not(.fi-contained) > .fi-tabs .fi-tabs-item")) {
    target.scrollIntoView({ block: "nearest", inline: "nearest" });
  }
});

import { CARTO_DARK_MATTER_URL, CARTO_VOYAGER_URL, createMap, tokenColor } from "@airside/lib/map";
import type { MapConfig } from "@airside/lib/map";

/**
 * The pilot's routes map on the profile: the last 50 distinct routes as great circles on a
 * flat, zoomed-out world view. Fixed (no pan or zoom) until the `[data-role="zoom"]` button
 * expands it; collapsing returns to the fixed world view.
 *
 * Mounts on `[data-airside-island="pilot-routes"]` with `data-url` (GET /api/pilots/{id}/routes,
 * GeoJSON already densified and unwrapped across the antimeridian by the server) and an optional
 * `<script type="application/json">` holding the MapConfig. The page renders the
 * `[data-role="map"]` container and the zoom button.
 */
const NAME = "pilot-routes";
const SELECTOR = `[data-airside-island="${NAME}"]`;
const FALLBACK_CONFIG: MapConfig = {
  basemapLight: CARTO_VOYAGER_URL,
  basemapDark: CARTO_DARK_MATTER_URL,
  customStyleUrl: null,
  customStyleApiKey: null,
  layers: [],
};
const cleanups = new Map<HTMLElement, () => void>();

function readConfig(root: HTMLElement): MapConfig {
  try {
    return JSON.parse(root.querySelector('script[type="application/json"]')?.textContent ?? "null") ?? FALLBACK_CONFIG;
  } catch {
    return FALLBACK_CONFIG;
  }
}

function showMessage(root: HTMLElement, text: string): void {
  const note = document.createElement("p");
  note.className = "vms-pilot-routes__note";
  note.setAttribute("role", "status");
  note.textContent = text;
  root.append(note);
}

function mountIsland(root: HTMLElement): () => void {
  const url = root.dataset.url;
  if (!url) return () => {};

  const mapElement = root.querySelector<HTMLElement>('[data-role="map"]');
  const zoom = root.querySelector<HTMLButtonElement>('[data-role="zoom"]');
  if (!mapElement) return () => {};

  const config = readConfig(root);

  let disposed = false;
  let destroy: (() => void) | null = null;
  let resizeTimer: number | undefined;
  // A remount (mode change) reuses the same zoom button, so its listener must go with the map.
  const listeners = new AbortController();

  void (async () => {
    const dark = document.documentElement.classList.contains("dark");
    const [result, data] = await Promise.all([
      createMap(mapElement, { config, theme: dark ? "dark" : "light", terrain: false }),
      fetch(url, { headers: { Accept: "application/geo+json" } })
        .then((response) => (response.ok ? response.json() : null))
        .catch(() => null),
    ]);

    if (!result.ok) {
      showMessage(root, "Route map unavailable in this browser.");
      return;
    }
    if (disposed) {
      result.destroy();
      return;
    }

    destroy = result.destroy;
    const { map } = result;
    if (!map.loaded()) await map.once("load");
    if (disposed) return;

    // A flat world view: createMap turns the globe on at load, this turns it back off.
    map.setProjection({ type: "mercator" });
    const worldView = () => map.jumpTo({ center: [10, 28], zoom: Math.max(0, Math.log2(mapElement.clientWidth / 512)) });
    const handlers = [map.dragPan, map.scrollZoom, map.boxZoom, map.dragRotate, map.doubleClickZoom, map.touchZoomRotate, map.keyboard];
    const setInteractive = (on: boolean) => handlers.forEach((handler) => (on ? handler.enable() : handler.disable()));

    setInteractive(false);
    worldView();

    zoom?.addEventListener(
      "click",
      () => {
        const expanded = root.classList.toggle("is-expanded");
        zoom.setAttribute("aria-expanded", String(expanded));
        zoom.setAttribute("aria-label", expanded ? "Collapse the routes map" : "Expand the routes map");
        setInteractive(expanded);
        // Resize once the height transition ends, then reset to the world view.
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
          map.resize();
          worldView();
        }, 220);
      },
      { signal: listeners.signal },
    );

    if (!data || !Array.isArray(data.features) || data.features.length === 0) {
      showMessage(root, data ? "No routes flown yet." : "Routes could not be loaded.");
      return;
    }

    const primary = getComputedStyle(document.documentElement).getPropertyValue(dark ? "--color-primary-400" : "--color-primary-600").trim() || "#067ec1";

    map.addSource(NAME, { type: "geojson", data });
    map.addLayer({
      id: `${NAME}-lines`,
      type: "line",
      source: NAME,
      filter: ["==", ["geometry-type"], "LineString"],
      layout: { "line-cap": "round", "line-join": "round" },
      paint: { "line-color": primary, "line-width": 1.5, "line-opacity": 0.75 },
    });
    map.addLayer({
      id: `${NAME}-airports`,
      type: "circle",
      source: NAME,
      filter: ["==", ["geometry-type"], "Point"],
      paint: {
        "circle-radius": 4,
        "circle-color": primary,
        "circle-stroke-width": 2,
        "circle-stroke-color": tokenColor("--vms-map-casing"),
      },
    });
  })();

  return () => {
    disposed = true;
    listeners.abort();
    window.clearTimeout(resizeTimer);
    destroy?.();
    destroy = null;
  };
}

function mountAll() {
  for (const root of document.querySelectorAll<HTMLElement>(SELECTOR)) {
    if (root.dataset.mounted === "true") continue;
    root.dataset.mounted = "true";
    cleanups.set(root, mountIsland(root));
  }
}

function unmountAll() {
  for (const [root, cleanup] of cleanups) {
    cleanup();
    delete root.dataset.mounted;
  }
  cleanups.clear();
}

/** Whether the mutations added or removed a routes island, at any depth. */
function touchesIsland(records: MutationRecord[]): boolean {
  return records.some((record) =>
    [...record.addedNodes, ...record.removedNodes].some(
      (node) => node instanceof Element && (node.matches(SELECTOR) || node.querySelector(SELECTOR) !== null),
    ),
  );
}

/** Dispose maps whose island was removed, and mount any island that was added. */
function sweep() {
  for (const [root, cleanup] of cleanups) {
    if (root.isConnected) continue;
    cleanup();
    delete root.dataset.mounted;
    cleanups.delete(root);
  }
  mountAll();
}

document.addEventListener("DOMContentLoaded", mountAll);
new MutationObserver((records) => {
  if (touchesIsland(records)) sweep();
}).observe(document.documentElement, { childList: true, subtree: true });
document.addEventListener("livewire:navigated", mountAll);
document.addEventListener("livewire:navigating", unmountAll);

// The basemap follows the light / dark mode, so a mode change redraws the map.
let darkMode = document.documentElement.classList.contains("dark");
new MutationObserver(() => {
  const dark = document.documentElement.classList.contains("dark");
  if (dark === darkMode) return;
  darkMode = dark;
  unmountAll();
  mountAll();
}).observe(document.documentElement, { attributes: true, attributeFilter: ["class"] });

if (document.readyState !== "loading") mountAll();

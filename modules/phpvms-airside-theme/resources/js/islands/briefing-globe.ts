import {
  createMap,
  createPlannedRouteLine,
  createRouteWaypoints,
  frameToRoute,
  legColors,
} from "@airside/lib/map";
import type { MapConfig, RouteWaypointLayer, Tier0RouteLine } from "@airside/lib/map";
import { routeGeometry } from "./ofp/route-points";

/**
 * The route globe on the OFP briefing page:
 * the navlog's fixes split into SID, enroute and STAR, a great circle between
 * the airports when there is no navlog, and an empty state when neither can be
 * drawn. A Tier 0 line, no terrain.
 *
 * Mounts on `[data-airside-island="briefing-globe"]`; the data is the child
 * `<script type="application/json">`: `{ map, departure, arrival, plannedFixes }`.
 * The airport ends are drawn as labelled icons (the Vue version uses DOM markers,
 * which would need a direct maplibre-gl dependency in the theme).
 */
const NAME = "briefing-globe";
const cleanups = new Set<() => void>();

async function loaded(map: { loaded(): boolean; once(type: "load"): Promise<unknown> }): Promise<void> {
  if (map.loaded()) return;
  await map.once("load");
}

function mountIsland(root: HTMLElement): () => void {
  const data: (Parameters<typeof routeGeometry>[0] & { map: MapConfig }) | null = JSON.parse(
    root.querySelector('script[type="application/json"]')?.textContent ?? "null",
  );
  const mapElement = root.querySelector<HTMLElement>('[data-role="map"]');
  const empty = root.querySelector<HTMLElement>('[data-role="empty"]');
  if (!data || !mapElement) return () => {};

  const geometry = routeGeometry(data);
  if (geometry.points.length === 0) {
    mapElement.hidden = true;
    if (empty) empty.hidden = false;

    return () => {};
  }

  let disposed = false;
  let destroy: (() => void) | null = null;
  const layers: (Tier0RouteLine | RouteWaypointLayer)[] = [];

  void (async () => {
    const theme = document.documentElement.classList.contains("dark") ? "dark" : "light";
    const result = await createMap(mapElement, { config: data.map, theme, terrain: false });

    if (!result.ok) {
      mapElement.hidden = true;
      if (empty) {
        empty.textContent = "Route map unavailable in this browser.";
        empty.hidden = false;
      }

      return;
    }

    if (disposed) {
      result.destroy();

      return;
    }

    destroy = result.destroy;
    const { map } = result;
    await loaded(map);
    if (disposed) return;

    const line = createPlannedRouteLine(map, { phaseColors: legColors(), id: "briefing-route" });
    line.setData(geometry.points);

    const waypoints = createRouteWaypoints(map, { id: "briefing-waypoints" });
    // The navlog's own airport fixes are already drawn by the airport layer below.
    waypoints.setData(geometry.waypoints.filter((waypoint) => waypoint.type !== "apt"));

    const airports = createRouteWaypoints(map, {
      id: "briefing-airports",
    });
    airports.setData(geometry.airports);

    layers.push(line, waypoints, airports);
    frameToRoute(map, geometry.points, { pitch: 30, maxZoom: 11 });
  })();

  return () => {
    disposed = true;
    // Layers first, while the map still has its style; then the map.
    for (const layer of layers.splice(0)) layer.dispose();
    destroy?.();
    destroy = null;
  };
}

function mountAll() {
  for (const root of document.querySelectorAll<HTMLElement>(`[data-airside-island="${NAME}"]`)) {
    if (root.dataset.mounted === "true") continue;
    root.dataset.mounted = "true";
    cleanups.add(mountIsland(root));
  }
}

function unmountAll() {
  for (const cleanup of cleanups) cleanup();
  cleanups.clear();
}

document.addEventListener("DOMContentLoaded", mountAll);
document.addEventListener("livewire:navigated", mountAll);
document.addEventListener("livewire:navigating", unmountAll);

if (document.readyState !== "loading") mountAll();

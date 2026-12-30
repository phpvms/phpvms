/**
 * Copied from core resources/js/packages/map on 2026-11-05 so the theme builds and updates on its own;
 * changes to either copy are not synced.
 */
/**
 * @phpvms/map — the shared maplibre-gl map core (proposal.md, design.md).
 *
 * Framework-agnostic TypeScript, consumed by the Filament admin panel through
 * an imperative adapter and by the Inertia frontend through Vue components
 * (design.md D1). No map rendering logic should live in
 * `resources/js/apps/admin` or `resources/js/apps/fe-vue` — those get thin
 * glue only.
 *
 * Lines here are ordinary maplibre `line` layers (`tier0-line.ts`), with no three.js.
 */

export type {
  NavFixType,
  RouteLegKind,
  MapConfig,
  MapCreateOptions,
  MapLayerConfig,
  MapTheme,
  PlannedFix,
  RoutePoint,
} from "./types.ts";

export { createPlannedRouteLine, createTier0RouteLine, groupByPhaseRuns } from "./tier0-line.ts";
export type { PhaseColorMap, Tier0RouteLine, Tier0RouteLineOptions } from "./tier0-line.ts";

export { createMap } from "./base-map.ts";
export type { CreateMapHandle, CreateMapOptions, CreateMapResult } from "./base-map.ts";
export { boundsFor, frameToRoute, onUserTakesControl } from "./camera.ts";
export type { FramePoint, FrameOptions } from "./camera.ts";
export {
  CARTO_DARK_MATTER_URL,
  CARTO_VOYAGER_URL,
  ESRI_SENTINEL,
  MAPTERHORN_TERRAIN_URL,
  VACENTRAL_DARK_URL,
  VACENTRAL_LIGHT_URL,
} from "./basemaps.ts";
export type { FallbackRouteSummary } from "./fallback.ts";
export { supportsWebGL2 } from "./browser.ts";

export { createRouteWaypoints, legColors } from "./route-waypoints.ts";
export { tokenColor, tokenNumber } from "./css-color.ts";
export type {
  RouteWaypoint,
  RouteWaypointLayer,
  RouteWaypointsOptions,
} from "./route-waypoints.ts";

export { createLiveFlightMarkers } from "./live-markers.ts";
export type {
  LiveFlightMarkers,
  LiveFlightMarkersOptions,
  LiveFlightPoint,
} from "./live-markers.ts";
export { resolvePlannedRoute } from "./planned-route.ts";

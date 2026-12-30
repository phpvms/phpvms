import {
  createMap,
  createLiveFlightMarkers,
  createPlannedRouteLine,
  createRouteWaypoints,
  createTier0RouteLine,
  frameToRoute,
  onUserTakesControl,
  TRAIL_COLOR,
} from "@airside/lib/map";
import type {
  CreateMapResult,
  LiveFlightPoint,
  MapConfig,
  RoutePoint,
  RouteWaypoint,
  RouteWaypointLayer,
  Tier0RouteLine,
} from "@airside/lib/map";
import { greatCircle } from "../flights/geo";
import type { LonLat } from "../flights/geo";
import type { FlightDetail, LiveFlight } from "./types";

type MapLibreMap = Extract<CreateMapResult, { ok: true }>["map"];

const MARKER_LAYER = "live-flights";
const SELECTED_SOURCE = "live-flights-selected";
const SELECTED_RADIUS_PX = 18;
const GLOBE_OVERVIEW_ZOOM = 1;

/**
 * Resolves once the map's style is loaded; layers cannot be added before that.
 */
async function whenLoaded(map: MapLibreMap): Promise<void> {
  if (!map.loaded()) {
    await map.once("load");
  }
}

/**
 * A CSS colour token (e.g. `--vms-brand`) as rgb(), which maplibre can parse whatever
 * colour syntax the saved scheme uses. Painting one pixel normalises it.
 */
function tokenColor(token: string, fallback: string): string {
  const value = getComputedStyle(document.documentElement).getPropertyValue(token).trim();
  const context = document.createElement("canvas").getContext("2d", { willReadFrequently: true });

  if (!value || !context) {
    return fallback;
  }

  context.fillStyle = value;
  context.fillRect(0, 0, 1, 1);
  const [red, green, blue] = context.getImageData(0, 0, 1, 1).data;

  return `rgb(${red}, ${green}, ${blue})`;
}

/**
 * The live map surface (LiveMapCanvas + useLiveFlightMarkers): base map, the
 * flight markers, the opening camera, and the selected flight's flown track.
 */
export function createLiveMap(
  el: HTMLElement,
  config: { map: MapConfig; initialCenter: { lat: number; lon: number } | null; zoom?: number },
  onSelect: (pirepId: string) => void,
) {
  let disposed = false;
  let destroyMap: (() => void) | undefined;
  let map: MapLibreMap | undefined;
  let markers: ReturnType<typeof createLiveFlightMarkers> | undefined;
  let flownLine: Tier0RouteLine | undefined;
  let plannedLine: Tier0RouteLine | undefined;
  let planned: RoutePoint[] = [];
  let points: LiveFlightPoint[] = [];
  let flown: RoutePoint[] = [];
  let selectedId: string | null = null;
  let padding = { top: 0, bottom: 0, left: 0, right: 0 };
  let fixes: RouteWaypoint[] = [];
  let airports: RouteWaypoint[] = [];
  let fixLayer: RouteWaypointLayer | undefined;
  let airportLayer: RouteWaypointLayer | undefined;

  const onClick = (event: { features?: { properties?: Record<string, unknown> | null }[] }) => {
    const pirepId = event.features?.[0]?.properties?.pirepId as string | undefined;

    if (pirepId) {
      onSelect(pirepId);
    }
  };
  const onEnter = () => {
    if (map) map.getCanvas().style.cursor = "pointer";
  };
  const onLeave = () => {
    if (map) map.getCanvas().style.cursor = "";
  };

  async function start(): Promise<void> {
    const result = await createMap(el, {
      config: config.map,
      theme: document.documentElement.classList.contains("dark") ? "dark" : "light",
    });

    if (!result.ok) {
      return;
    }

    if (disposed) {
      result.destroy();

      return;
    }

    destroyMap = result.destroy;

    // Listen before the style loads, so a pan during loading cancels the opening camera.
    let userTookControl = false;
    const stopGuard = onUserTakesControl(result.map, () => {
      userTookControl = true;
    });

    await whenLoaded(result.map);
    stopGuard();

    if (disposed) {
      return;
    }

    map = result.map;
    // Bottom to top: planned route, flown track, waypoints, airports, ring, aircraft.
    plannedLine = createPlannedRouteLine(map, { id: "live-map-planned" });
    flownLine = createTier0RouteLine(map, { id: "live-map-flown", defaultColor: TRAIL_COLOR });
    fixLayer = createRouteWaypoints(map, { id: "live-map-fixes" });
    airportLayer = createRouteWaypoints(map, { id: "live-map-airports" });
    fixLayer.setData(fixes);
    airportLayer.setData(airports);
    markers = createLiveFlightMarkers(map, { id: MARKER_LAYER, color: tokenColor("--vms-brand", "#0d6da7") });
    markers.setData(points);
    addSelectedRing(map);
    map.on("click", MARKER_LAYER, onClick);
    map.on("mouseenter", MARKER_LAYER, onEnter);
    map.on("mouseleave", MARKER_LAYER, onLeave);

    map.setPadding(padding);

    if (!userTookControl) {
      frameInitially(map);
    }

    // A flight selected while the map loaded has its track waiting.
    if (selectedId) {
      showTrack();
    }
  }

  function setRoutePoints(nextFixes: RouteWaypoint[], nextAirports: RouteWaypoint[]): void {
    fixes = nextFixes;
    airports = nextAirports;
    fixLayer?.setData(fixes);
    airportLayer?.setData(airports);
  }

  // The selected flight's ring: its own source and layer under the markers, in the brand colour.
  function addSelectedRing(instance: MapLibreMap): void {
    const brand = tokenColor("--vms-brand", "#0d6da7");

    instance.addSource(SELECTED_SOURCE, { type: "geojson", data: selectedFeatures() });
    instance.addLayer(
      {
        id: SELECTED_SOURCE,
        type: "circle",
        source: SELECTED_SOURCE,
        paint: {
          "circle-radius": SELECTED_RADIUS_PX,
          "circle-color": brand,
          "circle-opacity": 0.2,
          "circle-stroke-width": 2,
          "circle-stroke-color": brand,
        },
      },
      MARKER_LAYER,
    );
  }

  function selectedFeatures() {
    const point = points.find((candidate) => candidate.pirepId === selectedId);

    return {
      type: "FeatureCollection" as const,
      features: point
        ? [
            {
              type: "Feature" as const,
              properties: {},
              geometry: { type: "Point" as const, coordinates: [point.lon, point.lat] },
            },
          ]
        : [],
    };
  }

  function updateSelectedRing() {
    const source = map?.getSource(SELECTED_SOURCE);

    if (source && "setData" in source) {
      (source as { setData(data: ReturnType<typeof selectedFeatures>): void }).setData(selectedFeatures());
    }
  }

  // The opening camera runs once, and is skipped when the user has already taken hold of the map.
  function frameInitially(instance: MapLibreMap): void {
    if (!config.initialCenter) {
      return;
    }

    instance.jumpTo({
      center: [config.initialCenter.lon, config.initialCenter.lat],
      zoom: config.zoom ?? GLOBE_OVERVIEW_ZOOM,
      pitch: 0,
    });
  }

  // Draw the stored lines and, when `frame` asks for it, fit the track, the planned route and both airports.
  function showTrack(frame = true): void {
    plannedLine?.setData(planned);
    flownLine?.setData(flown);

    const points = [...flown, ...planned, ...airports];

    // One spot has no extent to fit, and would zoom all the way in.
    if (frame && map && new Set(points.map((point) => `${point.lat},${point.lon}`)).size > 1) {
      // Wide sides: a fix label sits beside its dot.
      frameToRoute(map, points, { pitch: 0, paddingPx: { top: 50, bottom: 50, left: 100, right: 100 } });
    }
  }

  start();

  return {
    setFlights(flights: LiveFlight[]): void {
      points = flights.map((flight) => ({
        pirepId: flight.pirepId,
        lat: flight.position.lat,
        lon: flight.position.lon,
        heading: flight.position.heading,
      }));
      markers?.setData(points);
      updateSelectedRing();
    },

    /**
     * A flight was selected (or the selection cleared, with null): ring it and clear the
     * previous route.
     */
    select(pirepId: string | null): void {
      selectedId = pirepId;
      updateSelectedRing();
      flown = [];
      planned = [];
      showTrack(false);
      setRoutePoints([], []);
    },

    /** The list floats over the map: pad the camera so it centres in what it leaves free. */
    setPadding(left: number, top: number): void {
      if (left === padding.left && top === padding.top) {
        return;
      }

      // The phone's pane grows at once, and a fit that follows must not read a half-eased top.
      const duration = top === padding.top ? 200 : 0;

      padding = { ...padding, left, top };
      map?.easeTo({ padding, duration });
    },

    showDetail(detail: FlightDetail, frame = true): void {
      // The lines are flat, so altitude plays no part.
      flown = (detail.flown?.points ?? []).map((point) => ({ lat: point.lat, lon: point.lon, altitude: 0 }));

      const { dpt, arr } = detail.airports ?? {};
      const ends = ([
        dpt?.lat != null && dpt.lon != null ? { lat: dpt.lat, lon: dpt.lon, ident: dpt.icao ?? null, kind: "sid", type: "apt" } : null,
        arr?.lat != null && arr.lon != null ? { lat: arr.lat, lon: arr.lon, ident: arr.icao ?? null, kind: "star", type: "apt" } : null,
      ] satisfies (RouteWaypoint | null)[]).filter((airport) => airport !== null);

      const planFixes = detail.planned?.fixes ?? [];
      const chain = planFixes.length > 0 ? [ends.find((end) => end.kind === "sid"), ...planFixes, ends.find((end) => end.kind === "star")] : [];
      const stops = chain.filter((stop) => stop !== undefined).map((stop): LonLat => [stop.lon, stop.lat]);

      // Great circles between the stops, as ACARS draws them.
      planned = stops
        .slice(1)
        .flatMap((stop, index) => greatCircle(stops[index], stop, 32))
        .map(([lon, lat]) => ({ lat, lon, altitude: 0 }));

      setRoutePoints(
        // An OFP's navlog ends at the destination, which is already drawn as an airport.
        planFixes
          .filter((fix) => !ends.some((airport) => airport.ident === fix.ident))
          .map((fix): RouteWaypoint => ({ lat: fix.lat, lon: fix.lon, ident: fix.ident ?? null, kind: "enroute", type: fix.type ?? null })),
        ends,
      );
      showTrack(frame);
    },

    destroy(): void {
      disposed = true;

      if (map) {
        map.off("click", MARKER_LAYER, onClick);
        map.off("mouseenter", MARKER_LAYER, onEnter);
        map.off("mouseleave", MARKER_LAYER, onLeave);
      }

      plannedLine?.dispose();
      flownLine?.dispose();
      fixLayer?.dispose();
      airportLayer?.dispose();

      if (map?.getLayer(SELECTED_SOURCE)) map.removeLayer(SELECTED_SOURCE);
      if (map?.getSource(SELECTED_SOURCE)) map.removeSource(SELECTED_SOURCE);

      markers?.dispose();
      destroyMap?.();
    },
  };
}

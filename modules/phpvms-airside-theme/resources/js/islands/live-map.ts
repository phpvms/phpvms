import { appUrl } from "@airside/lib/app-url";
import type { MapConfig } from "@airside/lib/map";
import { createDetailOverlay, PIREP_PLACEHOLDER, SLIDE_MS } from "./live-map/detail";
import { cloneTemplate } from "./live-map/dom";
import { createFlightList } from "./live-map/list";
import { createLiveMap } from "./live-map/map";
import type { FlightDetail, LiveFlight } from "./live-map/types";

/**
 * The live map island: mounts on `[data-airside-island="live-map"]`, polls
 * `GET /api/map/live` max(interval, 5) seconds after the last poll finished. It loads
 * `GET /api/map/pirep/{id}` on selection, and again when a poll changes the selected
 * flight's row. Both are under the app's base URL.
 * Config comes from the child JSON script; `flights` there is a first poll the
 * page already made, so the island waits one interval before its own.
 *
 * The counts (`[data-live-stat]`), the stage filter (`[data-live-filter]`) and
 * the search (`[data-live-search]`) are optional: the live map page has them,
 * the dashboard widget does not. Stages come from the config (`stages`, phase
 * value => stage), so the phase values are not repeated here.
 */
const SELECTOR = '[data-airside-island="live-map"]';
const MIN_INTERVAL_SECONDS = 5;
const LIST_COLLAPSED_KEY = "airside.live-map.list-collapsed";
const AIRBORNE = new Set(["departing", "enroute", "arriving"]);

const mounted = new Map<Element, () => void>();

/**
 * Fold the sidebar to its rail while the map is open (`data-live-rail` on the root). It sets
 * TallStackUI's sidebar store directly, which does not save to localStorage, so the pilot's
 * own setting is read back on teardown; the toggle still works and still saves. On a full
 * page load the store reads localStorage when Alpine starts, so the rail waits for that.
 * Returns a function that puts the pilot's setting back.
 */
function railSidebar(): () => void {
  const store = () => window.Alpine?.store?.("tsui.side-bar") as { open: boolean } | undefined;
  const fold = () => {
    const sidebar = store();

    if (sidebar) sidebar.open = false;
  };

  if (store()) {
    fold();
  } else {
    document.addEventListener("alpine:initialized", fold, { once: true });
  }

  return () => {
    document.removeEventListener("alpine:initialized", fold);
    const sidebar = store();

    if (sidebar) {
      const saved = localStorage.getItem("side-bar");

      sidebar.open = saved !== null ? Boolean(JSON.parse(saved)) : true;
    }
  };
}

async function getJson<T>(url: string): Promise<T> {
  const response = await fetch(url, { headers: { Accept: "application/json" } });

  if (!response.ok) {
    throw new Error(String(response.status));
  }

  return response.json();
}

/**
 * The text the search matches against: ident, route, pilot and aircraft.
 */
function searchText(flight: LiveFlight): string {
  return [
    flight.ident,
    flight.dptAirport?.icao,
    flight.arrAirport?.icao,
    flight.pilot?.name,
    flight.pilot?.ident,
    flight.aircraft?.registration,
    flight.aircraft?.name,
  ]
    .filter(Boolean)
    .join(" ")
    .toLowerCase();
}

interface LiveMapConfig {
  map: MapConfig;
  initialCenter: { lat: number; lon: number } | null;
  stages?: Record<string, string>;
  updateIntervalSeconds?: number | string;
  zoom?: number;
  pirepUrl?: string;
  flights?: LiveFlight[];
}

function mount(root: HTMLElement): () => void {
  const config: LiveMapConfig = JSON.parse(
    root.querySelector(':scope > script[type="application/json"]')?.textContent ?? "{}",
  );
  const stages: Record<string, string> = config.stages ?? {};
  const listEl = root.querySelector("[data-live-list]");
  const mapEl = root.querySelector("[data-live-map]");
  const overlayEl = root.querySelector("[data-live-overlay]");
  const countEl = root.querySelector("[data-live-count]");
  const searchEl = root.querySelector("[data-live-search]");
  const filterEls = [...root.querySelectorAll("[data-live-filter]")];
  // TallStackUI colours are utilities, so the pressed look swaps whole class lists rather than a CSS state rule.
  const filterClass = filterEls.length
    ? { pressed: cloneTemplate(root, "filter-pressed").className, idle: cloneTemplate(root, "filter-idle").className }
    : null;
  const statEls = [...root.querySelectorAll("[data-live-stat]")];
  const panelEl = root.querySelector("#vms-live-list");
  const toggleEl = root.querySelector("[data-live-toggle]");

  if (
    !(listEl instanceof HTMLElement) ||
    !(mapEl instanceof HTMLElement) ||
    !(overlayEl instanceof HTMLElement)
  ) {
    return () => {};
  }

  const state: {
    /** every live flight from the last poll */
    all: LiveFlight[];
    /** the flights the filter and search let through */
    flights: LiveFlight[];
    loading: boolean;
    loadError: boolean;
    selected: string | null;
    detail: FlightDetail | null;
    detailLoading: boolean;
    detailError: boolean;
    filter: string;
    query: string;
  } = {
    all: [],
    flights: [],
    loading: true,
    loadError: false,
    selected: null,
    detail: null,
    detailLoading: false,
    detailError: false,
    filter: "all",
    query: "",
  };
  let disposed = false;
  // The selected flight's list row that the shown details were loaded for.
  let detailRow: string | undefined;
  // The newest details request: an answer to an older one is dropped.
  let request = 0;
  const restoreSidebar = root.hasAttribute("data-live-rail") ? railSidebar() : () => {};

  const stageOf = (flight: LiveFlight | null | undefined): string | null => (flight?.phase ? (stages[flight.phase] ?? null) : null);

  const list = createFlightList(root, listEl, onRow, stageOf);
  const overlay = createDetailOverlay(
    root,
    overlayEl,
    deselect,
    (phase) => stages[phase] ?? null,
    config.pirepUrl ?? appUrl(`pireps/${PIREP_PLACEHOLDER}`),
  );
  let liveMap = createLiveMap(mapEl, config, onMarker);

  const rowOf = (pirepId: string): string | undefined => JSON.stringify(state.all.find((flight) => flight.pirepId === pirepId));
  const loadDetail = (pirepId: string) => getJson<FlightDetail>(appUrl(`api/map/pirep/${encodeURIComponent(pirepId)}`));

  // The list floats over the map: at its left on wider screens, over its top on phones.
  function padMap(): void {
    // The dashboard widget has no list panel over its map.
    if (!(panelEl instanceof HTMLElement)) return;

    const wide = window.matchMedia("(min-width: 768px)").matches;

    liveMap.setPadding(
      wide && panelEl.offsetWidth ? panelEl.offsetWidth + 16 : 0,
      wide ? 0 : panelEl.offsetHeight + 16,
    );
  }

  function setListCollapsed(collapsed: boolean): void {
    root.toggleAttribute("data-list-collapsed", collapsed);
    toggleEl?.setAttribute("aria-expanded", String(!collapsed));
  }

  function onToggle(): void {
    const collapsed = !root.hasAttribute("data-list-collapsed");

    setListCollapsed(collapsed);
    localStorage.setItem(LIST_COLLAPSED_KEY, String(collapsed));
    padMap();
  }

  function applyFilters() {
    const query = state.query.trim().toLowerCase();

    state.flights = state.all.filter(
      (flight) =>
        (state.filter === "all" || stageOf(flight) === state.filter) &&
        (query === "" || searchText(flight).includes(query)),
    );
    liveMap.setFlights(state.flights);
  }

  function renderStats() {
    const counts = { all: state.all.length, airborne: 0, arriving: 0, ground: 0 };

    for (const flight of state.all) {
      const stage = stageOf(flight);

      if (stage && AIRBORNE.has(stage)) counts.airborne++;
      if (stage === "arriving") counts.arriving++;
      if (stage === "ground") counts.ground++;
    }

    for (const el of statEls) {
      if (el instanceof HTMLElement) {
        el.textContent = String(counts[el.dataset.liveStat as keyof typeof counts] ?? 0);
      }
    }
  }

  function render() {
    if (countEl) {
      countEl.textContent = `${state.all.length} ${state.all.length === 1 ? "flight" : "flights"}`;
    }

    renderStats();

    for (const el of filterEls) {
      if (el instanceof HTMLElement) {
        const pressed = el.dataset.liveFilter === state.filter;

        el.setAttribute("aria-pressed", String(pressed));

        if (filterClass) {
          el.className = pressed ? filterClass.pressed : filterClass.idle;
        }
      }
    }

    // Opens the details (data-selected on the root); phones also drop the panel's header and filters.
    root.toggleAttribute("data-selected", state.selected !== null);
    list.render(state);
    overlay.render({
      ...state,
      live: state.all.find((flight) => flight.pirepId === state.selected) ?? null,
    });
    padMap();
  }

  async function fetchFlights() {
    try {
      const flights = await getJson<LiveFlight[]>(appUrl("api/map/live"));

      if (disposed) {
        return;
      }

      state.all = flights;
      state.loadError = false;
      applyFilters();
    } catch {
      if (disposed) {
        return;
      }

      state.loadError = true;
    } finally {
      state.loading = false;
    }

    if (!disposed) {
      render();
      await refreshDetail();
    }
  }

  // Keeps the panel and the track with the poll, at no request while the flight's row stands still.
  async function refreshDetail(): Promise<void> {
    const pirepId = state.selected;

    if (!pirepId || state.detailLoading) {
      return;
    }

    const row = rowOf(pirepId);

    if (row === detailRow) {
      return;
    }

    const current = ++request;

    try {
      const detail = await loadDetail(pirepId);

      if (disposed || current !== request) {
        return;
      }

      detailRow = row;
      state.detail = detail;
      state.detailError = false;
      liveMap.showDetail(detail, false);
      render();
    } catch {
      // Keep what is shown; the next poll tries again.
    }
  }

  async function select(pirepId: string): Promise<void> {
    state.selected = pirepId;
    state.detail = null;
    state.detailError = false;
    state.detailLoading = true;
    detailRow = undefined;
    const current = ++request;
    const row = rowOf(pirepId);
    liveMap.select(pirepId);
    render();
    showRow(pirepId);

    try {
      const detail = await loadDetail(pirepId);

      // A later selection replaces this one.
      if (disposed || current !== request) {
        return;
      }

      detailRow = row;
      state.detail = detail;
      liveMap.showDetail(detail);
    } catch {
      if (disposed || current !== request) {
        return;
      }

      state.detailError = true;
    }

    state.detailLoading = false;
    render();
    showRow(pirepId);
  }

  // On the live map page the selected row closes on a second click.
  function onRow(pirepId: string): void {
    if (pirepId === state.selected && panelEl) {
      deselect();
    } else {
      select(pirepId);
    }
  }

  // An aircraft picked on the map opens the list, for this selection only.
  function onMarker(pirepId: string): void {
    setListCollapsed(false);

    if (pirepId === state.selected) {
      padMap();
      showRow(pirepId);
    } else {
      select(pirepId);
    }
  }

  // Once the details have taken their height from the list, keep the row in sight.
  function showRow(pirepId: string): void {
    if (panelEl) setTimeout(() => list.rowOf(pirepId)?.scrollIntoView({ block: "nearest" }), SLIDE_MS);
  }

  function deselect(): void {
    // Focus inside the details would be lost with them.
    if (state.selected && overlayEl instanceof HTMLElement && overlayEl.contains(document.activeElement)) {
      list.rowOf(state.selected)?.focus();
    }

    request++;
    state.selected = null;
    state.detail = null;
    state.detailLoading = false;
    state.detailError = false;
    liveMap.select(null);
    render();
  }

  function onFilter(event: Event): void {
    const button = event.currentTarget as HTMLElement;

    state.filter = button.dataset.liveFilter ?? "all";
    applyFilters();
    render();
  }

  function onSearch(event: Event): void {
    state.query = (event.target as HTMLInputElement).value;
    applyFilters();
    render();
  }

  function onKeydown(event: KeyboardEvent): void {
    if (event.key === "Escape" && state.selected) {
      deselect();
    }
  }

  // The basemap and the map's colours follow light / dark, so a mode change redraws the map.
  let dark = document.documentElement.classList.contains("dark");
  const themeObserver = new MutationObserver(() => {
    if (dark === document.documentElement.classList.contains("dark")) return;
    dark = !dark;
    const camera = liveMap.camera();

    liveMap.destroy();
    liveMap = createLiveMap(mapEl, config, onMarker, camera);
    liveMap.setFlights(state.flights);
    liveMap.select(state.selected);
    if (state.detail) liveMap.showDetail(state.detail, false);
    padMap();
  });
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ["class"] });

  filterEls.forEach((el) => el.addEventListener("click", onFilter));
  toggleEl?.addEventListener("click", onToggle);

  if (toggleEl && localStorage.getItem(LIST_COLLAPSED_KEY) === "true") {
    setListCollapsed(true);
  }
  searchEl?.addEventListener("input", onSearch);
  document.addEventListener("keydown", onKeydown);

  // A near-zero setting must not hammer the endpoint.
  const intervalMs = Math.max(Number(config.updateIntervalSeconds) || 0, MIN_INTERVAL_SECONDS) * 1000;
  let timer: ReturnType<typeof setTimeout> | undefined;

  // The next poll is scheduled once this one settles, so polls never overlap.
  async function poll(): Promise<void> {
    await fetchFlights();

    if (!disposed) {
      timer = setTimeout(poll, intervalMs);
    }
  }

  if (config.flights) {
    state.all = config.flights;
    state.loading = false;
    applyFilters();
    render();
    timer = setTimeout(poll, intervalMs);
  } else {
    render();
    poll();
  }

  return () => {
    disposed = true;
    clearTimeout(timer);
    themeObserver.disconnect();
    filterEls.forEach((el) => el.removeEventListener("click", onFilter));
    toggleEl?.removeEventListener("click", onToggle);
    searchEl?.removeEventListener("input", onSearch);
    document.removeEventListener("keydown", onKeydown);
    liveMap.destroy();
    restoreSidebar();
    delete root.dataset.liveMounted;
  };
}

// The mark is on the element, not only in `mounted`: after a rebuild, wire:navigate can load this
// module a second time under a new file name, and that copy must not mount the same root again.
function mountAll(): void {
  document.querySelectorAll(SELECTOR).forEach((el) => {
    if (el instanceof HTMLElement && !mounted.has(el) && !el.dataset.liveMounted) {
      el.dataset.liveMounted = "true";
      mounted.set(el, mount(el));
    }
  });
}

function unmountAll(): void {
  mounted.forEach((teardown) => teardown());
  mounted.clear();
}

document.addEventListener("DOMContentLoaded", mountAll);
document.addEventListener("livewire:navigated", mountAll);
document.addEventListener("livewire:navigating", unmountAll);

if (document.readyState !== "loading") {
  mountAll();
}

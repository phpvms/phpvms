import { cloneTemplate, formatAltitude, setField } from "./dom";
import type { FlightDetail, LiveFlight } from "./types";

/** Stands for the PIREP id in the `pirepUrl` pattern the Blade view generates. */
export const PIREP_PLACEHOLDER = "__PIREP__";

/**
 * The PIREP page URL for `pirepId`, or null when the pattern does not resolve to an
 * http(s) URL, so a `javascript:` value in the page config never reaches an href.
 */
export function pirepHref(pattern: string, pirepId: string): string | null {
  try {
    const url = new URL(pattern.replace(PIREP_PLACEHOLDER, encodeURIComponent(pirepId)), window.location.origin);

    return url.protocol === "http:" || url.protocol === "https:" ? url.href : null;
  } catch {
    return null;
  }
}

/** As long as the row's transition in airside.css. */
export const SLIDE_MS = 200;

const STAGE_ORDER = ["ground", "departing", "enroute", "arriving"];

/**
 * An ISO timestamp as HH:MMZ, or an em dash.
 */
function utcTime(iso: string | null | undefined): string {
  const date = iso ? new Date(iso) : null;

  if (!date || Number.isNaN(date.getTime())) {
    return "—";
  }

  return `${String(date.getUTCHours()).padStart(2, "0")}:${String(date.getUTCMinutes()).padStart(2, "0")}Z`;
}

/**
 * Minutes as "6h 45m", or an em dash.
 */
function duration(minutes: number | null | undefined): string {
  const value = Number(minutes);

  if (!Number.isFinite(value) || value <= 0) {
    return "—";
  }

  return `${Math.floor(value / 60)}h ${String(Math.round(value % 60)).padStart(2, "0")}m`;
}

/**
 * A cruise level as filed: feet (35000) or hundreds of feet (350), shown as FL350.
 */
function cruiseLevel(level: number | null | undefined): string {
  const value = Number(level);

  if (!Number.isFinite(value) || value <= 0) {
    return "—";
  }

  return `FL${String(value >= 1000 ? Math.round(value / 100) : value).padStart(3, "0")}`;
}

/**
 * The selected flight's details. The page's template (`detailed`) is the lower part of
 * the list panel: callsign, airline, airports, times, stage and live figures; the widget's
 * compact template shows the callsign and route as a link. Fields a template does not
 * have are skipped.
 *
 * `root` is the island root and `container` the overlay element. `pirepUrl` is the
 * generated PIREP page URL with `__PIREP__` in place of the id.
 */
export function createDetailOverlay(
  root: HTMLElement,
  container: HTMLElement,
  onClose: () => void,
  stageOfPhase: (phase: string) => string | null,
  pirepUrl: string,
) {
  let card: HTMLElement | null = null;

  // Stays until the panel has slid shut.
  function retire(old: HTMLElement): void {
    if (container.closest(".vms-live-slide")) {
      setTimeout(() => old.remove(), SLIDE_MS);
    } else {
      old.remove();
    }
  }

  /**
   * `live` is the selected flight's row from the last poll (position and progress).
   */
  function render(state: {
    selected: string | null;
    detail: FlightDetail | null;
    live: LiveFlight | null;
    detailLoading: boolean;
    detailError: boolean;
  }): void {
    if (!state.selected) {
      if (card) retire(card);
      card = null;

      return;
    }

    if (!card) {
      card = cloneTemplate(root, "detail");
      card.querySelector('[data-action="close"]')?.addEventListener("click", onClose);
      container.append(card);
    }

    // Before the details load, the row's ident heads the panel.
    setField(card, "callsign", state.live?.ident ?? "");

    const status = card.querySelector('[data-field="status"]');
    const error = card.querySelector('[data-field="error"]');
    const link = card.querySelector('[data-field="link"]');
    const body = card.querySelector('[data-field="body"]') ?? link;

    // Another flight picked while one is shown: the old figures hold the height, unseen.
    const swapping = state.detailLoading && body instanceof HTMLElement && body.dataset.filled === "true";

    if (status instanceof HTMLElement) {
      status.hidden = !state.detailLoading || swapping;
      status.textContent = "Loading…";
    }

    if (error instanceof HTMLElement) {
      error.hidden = state.detailLoading || !state.detailError;
    }

    if (body instanceof HTMLElement) {
      body.hidden = state.detailError || (!swapping && (state.detailLoading || !state.detail));
      body.style.visibility = swapping ? "hidden" : "";
    }

    // The selection's own link, so it never opens the flight shown before it.
    const href = pirepHref(pirepUrl, state.selected);

    if (link instanceof HTMLAnchorElement && href) {
      link.href = href;
    }

    const detail = state.detail;

    if (!detail) {
      return;
    }

    if (body instanceof HTMLElement) body.dataset.filled = "true";

    const live = state.live;
    const airline = detail.airline;

    setField(card, "callsign", detail.callsign ?? detail.ident ?? "");
    setField(
      card,
      "airline",
      [airline?.name, detail.aircraft?.name, detail.aircraft?.registration].filter(Boolean).join(" · "),
    );
    setField(card, "dpt", detail.airports?.dpt?.icao ?? "—");
    setField(card, "dpt-name", detail.airports?.dpt?.name ?? "");
    setField(card, "arr", detail.airports?.arr?.icao ?? "—");
    setField(card, "arr-name", detail.airports?.arr?.name ?? "");
    setField(card, "off", `Off ${utcTime(detail.blockOffTime)}`);
    setField(card, "eta", `Sched ${utcTime(detail.scheduledArrivalAt)}`);
    // "0 nmi" is a label, not a plan.
    const planned = Number.parseFloat(String(detail.plannedDistance ?? "")) > 0;

    setField(
      card,
      "flown",
      planned ? `${detail.distance ?? "—"} of ${detail.plannedDistance}` : String(detail.distance ?? ""),
    );
    setField(card, "altitude", formatAltitude(live?.position?.altitude));
    setField(
      card,
      "heading",
      Number.isFinite(Number(live?.position?.heading))
        ? `${String(Math.round(Number(live?.position.heading)) % 360).padStart(3, "0")}°`
        : "—",
    );
    setField(card, "cruise", cruiseLevel(detail.cruiseLevel));
    setField(card, "flight-time", duration(detail.flightTime));
    setField(card, "planned-time", duration(detail.plannedFlightTime));
    const logo = card.querySelector('[data-field="logo"]');

    if (logo instanceof HTMLImageElement) {
      logo.hidden = !airline?.logo;

      if (airline?.logo && logo.getAttribute("src") !== airline.logo) {
        logo.src = airline.logo;
      }
    }

    setField(card, "logo-text", airline?.logo ? "" : (airline?.icao ?? "").slice(0, 3));

    // Stages before the current one are done, the current one is current.
    const current = STAGE_ORDER.indexOf(detail.phase ? (stageOfPhase(detail.phase) ?? "") : "");

    card.querySelectorAll("[data-stage]").forEach((el) => {
      if (!(el instanceof HTMLElement)) {
        return;
      }

      const index = STAGE_ORDER.indexOf(el.dataset.stage ?? "");

      el.dataset.state = current < 0 ? "todo" : index < current ? "done" : index === current ? "current" : "todo";
    });
  }

  return { render };
}

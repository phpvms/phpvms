import { cloneTemplate, formatAltitude, setField } from "./dom";
import type { LiveFlight } from "./types";

const AIRBORNE = new Set(["departing", "enroute", "arriving"]);

/**
 * The live flights list: one row per flight, plus the empty and error states
 * (LiveFlightList). Rows are kept by pirep id between polls, so a poll does not
 * rebuild the list or lose its scroll position.
 *
 * A row template with role="option" (the widget) makes a listbox; without it (the live
 * map page) the rows are plain buttons and the selected one is aria-current.
 *
 * `root` is the island root, `container` the list element, and `stageOf` gives a
 * flight's stage from the config's stage map.
 */
export function createFlightList(
  root: HTMLElement,
  container: HTMLElement,
  onSelect: (pirepId: string) => void,
  stageOf: (flight: LiveFlight) => string | null,
) {
  const rows = new Map<string, HTMLElement>();
  // The phase badge's ground and airborne class lists, read from the templates on first use.
  let phaseClass: { ground: string; airborne: string } | null = null;
  let listbox: HTMLElement | null = null;
  let plain = false;
  let notice: HTMLElement | null = null;
  // The one row in the tab order (roving tabindex); arrows move it.
  let active: HTMLElement | null = null;

  // Start from an empty container, whatever an earlier mount left in it.
  container.replaceChildren();

  function clearNotice(): void {
    notice?.remove();
    notice = null;
  }

  function clearRows(): void {
    listbox?.remove();
    listbox = null;
    active = null;
    rows.clear();
  }

  /**
   * `all` is every live flight; `flights` is what the filter and search let through.
   */
  function render(state: {
    all: LiveFlight[];
    flights: LiveFlight[];
    loading: boolean;
    loadError: boolean;
    selected: string | null;
  }): void {
    if (state.loadError) {
      clearRows();
      showNotice("list-error");

      return;
    }

    if (!state.loading && state.all.length === 0) {
      clearRows();
      showNotice("empty");

      return;
    }

    if (!state.loading && state.flights.length === 0) {
      clearRows();
      showNotice("no-match");

      return;
    }

    clearNotice();

    if (!listbox) {
      plain = cloneTemplate(root, "row").getAttribute("role") !== "option";
      listbox = document.createElement("div");

      if (!plain) {
        listbox.setAttribute("role", "listbox");
        listbox.setAttribute("aria-label", "Live flights");
      }

      listbox.className = "grid gap-0.5";
      listbox.addEventListener("keydown", onKeydown);
      listbox.addEventListener("focusin", (event) => {
        if (event.target instanceof HTMLElement && event.target.tagName === "BUTTON") {
          setActive(event.target);
        }
      });
      container.append(listbox);
    }

    const box = listbox;
    const keep = new Set<string>();
    // Reordering moves nodes, which drops focus and can shift the scroll.
    const focused = document.activeElement instanceof HTMLElement && box.contains(document.activeElement) ? document.activeElement : null;
    const scrollTop = container.scrollTop;

    state.flights.forEach((flight, index) => {
      keep.add(flight.pirepId);

      let row = rows.get(flight.pirepId);

      if (!row) {
        row = cloneTemplate(root, "row");
        row.addEventListener("click", () => onSelect(flight.pirepId));
        rows.set(flight.pirepId, row);
      }

      setField(row, "ident", flight.ident ?? "");
      setField(
        row,
        "route",
        `${flight.dptAirport?.icao ?? "—"} → ${flight.arrAirport?.icao ?? "—"}`,
      );
      setField(
        row,
        "meta",
        [flight.pilot?.name, flight.aircraft?.name ?? flight.aircraft?.registration]
          .filter(Boolean)
          .join(" · "),
      );
      setField(row, "phase", flight.status ?? "");
      const phase = row.querySelector('[data-field="phase"]');
      phase?.toggleAttribute("hidden", !flight.status);
      setField(row, "altitude", formatAltitude(flight.position?.altitude));

      const progress = row.querySelector('[data-field="progress"]');

      if (progress instanceof HTMLProgressElement) {
        progress.hidden = flight.progress === null;
        progress.value = Math.min(Math.max(Number(flight.progress) || 0, 0), 100);
      }

      const stage = stageOf(flight);

      if (stage) {
        row.dataset.stage = stage;
      } else {
        delete row.dataset.stage;
      }

      if (phase) {
        phaseClass ??= {
          ground: cloneTemplate(root, "row").querySelector('[data-field="phase"]')?.className ?? phase.className,
          airborne: cloneTemplate(root, "phase-airborne").className,
        };
        phase.className = stage && AIRBORNE.has(stage) ? phaseClass.airborne : phaseClass.ground;
      }

      row.setAttribute(plain ? "aria-current" : "aria-selected", String(flight.pirepId === state.selected));

      if (box.children[index] !== row) {
        box.insertBefore(row, box.children[index] ?? null);
      }
    });

    for (const [pirepId, row] of rows) {
      if (!keep.has(pirepId)) {
        row.remove();
        rows.delete(pirepId);
      }
    }

    if (focused && document.activeElement !== focused) {
      focused.focus({ preventScroll: true });
    }

    container.scrollTop = scrollTop;

    const options = [...box.children].filter((el): el is HTMLElement => el instanceof HTMLElement);
    const keepActive = active && options.includes(active) ? active : null;

    setActive(keepActive ?? options.find((el) => el.getAttribute(plain ? "aria-current" : "aria-selected") === "true") ?? options[0] ?? null);
  }

  function setActive(row: HTMLElement | null): void {
    active = row;

    for (const el of rows.values()) {
      el.tabIndex = plain || el === row ? 0 : -1;
    }
  }

  // Up/Down move between rows; Enter and Space stay with the row's own button.
  function onKeydown(event: KeyboardEvent): void {
    if ((event.key !== "ArrowDown" && event.key !== "ArrowUp") || !listbox) {
      return;
    }

    const options = [...listbox.children].filter((el): el is HTMLElement => el instanceof HTMLElement);
    const index = active ? options.indexOf(active) : -1;
    const next = options[Math.min(Math.max(index + (event.key === "ArrowDown" ? 1 : -1), 0), options.length - 1)];

    event.preventDefault();

    if (next) {
      setActive(next);
      next.focus();
    }
  }

  function showNotice(name: string): void {
    if (notice?.dataset.notice === name) {
      return;
    }

    clearNotice();
    notice = cloneTemplate(root, name);
    notice.dataset.notice = name;
    container.append(notice);
  }

  /** The shown row of a flight. */
  const rowOf = (pirepId: string): HTMLElement | null => rows.get(pirepId) ?? null;

  return { render, rowOf };
}

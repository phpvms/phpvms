import { describe, expect, it, vi } from "vitest";

import { createFlightList } from "./list";
import type { LiveFlight } from "./types";

function setup() {
  document.body.innerHTML = `
    <div id="root">
      <div id="list"></div>
      <template data-tpl="row"><button type="button" role="option"><span data-field="ident"></span></button></template>
    </div>`;

  const root = document.getElementById("root") as HTMLElement;
  const container = document.getElementById("list") as HTMLElement;
  const onSelect = vi.fn();
  const list = createFlightList(root, container, onSelect, () => null);
  const flights: LiveFlight[] = ["a", "b", "c"].map((pirepId) => ({ pirepId, ident: pirepId, position: { lat: 0, lon: 0 } }));

  list.render({ all: flights, flights, loading: false, loadError: false, selected: "b" });

  return { container, options: [...container.querySelectorAll<HTMLElement>('[role="option"]')] };
}

describe("createFlightList", () => {
  it("puts only the selected row in the tab order", () => {
    const { options } = setup();

    expect(options.map((option) => option.tabIndex)).toEqual([-1, 0, -1]);
  });

  it("moves focus with the arrow keys", () => {
    const { container, options } = setup();
    const listbox = container.querySelector('[role="listbox"]') as HTMLElement;

    options[1].focus();
    listbox.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowDown", bubbles: true }));

    expect(document.activeElement).toBe(options[2]);
    expect(options.map((option) => option.tabIndex)).toEqual([-1, -1, 0]);

    listbox.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowUp", bubbles: true }));
    listbox.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowUp", bubbles: true }));
    listbox.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowUp", bubbles: true }));

    expect(document.activeElement).toBe(options[0]);
  });
});

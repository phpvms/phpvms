/** On a phone, what opens the PIREP quick view follows the row's link instead. */

import { beforeEach, describe, expect, it, vi } from "vitest";

import "./pirep-panel";

describe("pirep list on a phone", () => {
  let link;

  const tap = (id, init = {}) => {
    const event = new MouseEvent("click", { bubbles: true, cancelable: true, ...init });
    document.getElementById(id).dispatchEvent(event);
  };

  const screen = (width) => {
    window.matchMedia = (query) => ({ matches: width <= Number(query.match(/\d+/)[0]) });
  };

  beforeEach(() => {
    const peek = `wire:click.prevent.stop="mountAction('peek', {}, {})"`;
    document.body.innerHTML = `
      <table data-pirep-table><tbody><tr class="fi-ta-row">
        <td><a href="#page">VM1</a></td>
        <td><button id="cell" ${peek}><span id="text">Filed</span></button></td>
        <td><button id="menu" ${peek}>View</button></td>
        <td><button id="other" wire:click="mountAction('delete')">Delete</button></td>
      </tr></tbody></table>`;
    link = document.querySelector("a");
    link.click = vi.fn();
    // happy-dom would really fetch the URL.
    window.open = vi.fn();
    screen(720);
  });

  it.each(["cell", "text", "menu"])("opens the page from the row's %s", (id) => {
    tap(id);
    expect(link.click).toHaveBeenCalledOnce();
  });

  it("leaves wider screens, modified clicks and other actions alone", () => {
    tap("other");
    tap("cell", { ctrlKey: true });
    expect(window.open).toHaveBeenCalledOnce();
    screen(721);
    tap("cell");
    expect(link.click).not.toHaveBeenCalled();
  });
});

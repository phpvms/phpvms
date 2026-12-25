/** The active folder tab is scrolled into its strip after navigation. */

import { beforeEach, describe, expect, it, vi } from "vitest";

import "./folder-tabs";

const rect = (left, width) => () => ({ left, width });

describe("folder tab strip", () => {
  let strip;
  let tab;

  beforeEach(() => {
    document.body.innerHTML = `
      <div class="fi-page-content"><div class="fi-sc"><div class="fi-sc-tabs">
        <nav class="fi-tabs"><button class="fi-tabs-item"></button></nav>
      </div></div></div>`;
    strip = document.querySelector("nav");
    tab = document.querySelector("button");
    strip.getBoundingClientRect = rect(0, 300);
    tab.getBoundingClientRect = rect(500, 100);
  });

  it("centres the active tab", () => {
    tab.classList.add("fi-active");
    document.dispatchEvent(new Event("livewire:navigated"));
    expect(strip.scrollLeft).toBe(400);
  });

  it("waits for Filament to mark the tab", async () => {
    document.dispatchEvent(new Event("livewire:navigated"));
    tab.classList.add("fi-active");
    await vi.waitFor(() => expect(strip.scrollLeft).toBe(400));
  });
});

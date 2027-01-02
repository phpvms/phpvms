import { afterEach, describe, expect, it, vi } from "vitest";
import { chooseAfterChange, infiniteSelect, toPage } from "./infinite-select.ts";

const rows = [{ id: "KJFK", description: "KJFK - Kennedy" }];

describe("toPage", () => {
  it("maps rows to options and asks for more until the last page", () => {
    const first = toPage({ data: rows, meta: { current_page: 1, last_page: 3 } }, "id", "description");

    expect(first).toEqual({ options: [{ value: "KJFK", label: "KJFK - Kennedy" }], hasMore: true });
    expect(toPage({ data: rows, meta: { current_page: 3, last_page: 3 } }, "id", "description").hasMore).toBe(false);
  });
});

describe("chooseAfterChange", () => {
  const row = (value: string) => ({ value, label: value });

  it("keeps a choice that still fits", async () => {
    const fetchRows = async (p: Record<string, unknown>) =>
      p.id === "A" ? [row("A")] : [row("A"), row("B")];

    expect(await chooseAfterChange("A", fetchRows)).toEqual(row("A"));
  });

  it("selects the only option, or clears", async () => {
    const only = async (p: Record<string, unknown>) => (p.id ? [] : [row("B")]);
    const several = async (p: Record<string, unknown>) => (p.id ? [] : [row("B"), row("C")]);

    expect(await chooseAfterChange("A", only)).toEqual(row("B"));
    expect(await chooseAfterChange("", only)).toEqual(row("B"));
    expect(await chooseAfterChange("", several)).toBeNull();
  });
});

describe("changeParams", () => {
  afterEach(() => {
    vi.unstubAllGlobals();
    document.body.innerHTML = "";
  });

  function mount(initial: { value: string; label: string } | null = null) {
    const requests: { url: URL; answer(ids: string[]): void; fail(): void }[] = [];
    vi.stubGlobal(
      "fetch",
      vi.fn(
        (url: URL) =>
          new Promise((resolve, reject) => {
            requests.push({
              url: new URL(url),
              answer: (ids) =>
                resolve({
                  ok: true,
                  json: async () => ({
                    data: ids.map((id) => ({ id, description: id })),
                    meta: { current_page: 1, last_page: 1 },
                  }),
                }),
              fail: () => reject(new Error("offline")),
            });
          }),
      ),
    );

    const el = document.createElement("select");
    document.body.appendChild(el);
    const component: any = infiniteSelect({
      url: "http://vms.test/api/airports/search",
      params: { hubs: 1, airline_id: 1 },
      valueField: "id",
      labelField: "description",
      initial,
      errorText: "failed",
    });
    component.$refs = { select: el };
    component.init();

    return { component, el, requests };
  }

  it("asks with the new params and selects the only option", async () => {
    const { component, el, requests } = mount();
    const done = component.changeParams({ airline_id: 2 });

    expect(requests[0].url.searchParams.get("airline_id")).toBe("2");
    expect(requests[0].url.searchParams.get("hubs")).toBe("1");
    requests[0].answer(["KTWO"]);
    await done;

    expect(el.value).toBe("KTWO");
  });

  it("ends on the last change when an earlier answer comes later", async () => {
    const { component, el, requests } = mount();
    const first = component.changeParams({ airline_id: 2 });
    const second = component.changeParams({ airline_id: 3 });

    requests[1].answer(["KTHR"]);
    await second;
    requests[0].answer(["KTWO"]);
    await first;

    expect(el.value).toBe("KTHR");
  });

  it("keeps a choice made while it was asking, when it fits", async () => {
    const { component, el, requests } = mount();
    const done = component.changeParams({ airline_id: 2 });

    const tom = (el as any).tomselect;
    tom.addOption({ value: "KNEW", label: "KNEW" });
    tom.setValue("KNEW");
    requests[0].answer(["KTWO", "KNEW"]);
    await vi.waitFor(() => expect(requests).toHaveLength(2));
    expect(requests[1].url.searchParams.get("id")).toBe("KNEW");
    requests[1].answer(["KNEW"]);
    await done;

    expect(el.value).toBe("KNEW");
  });

  it("clears the choice and says so when the request fails", async () => {
    const { component, el, requests } = mount({ value: "KOLD", label: "KOLD" });
    expect(el.value).toBe("KOLD");
    const done = component.changeParams({ airline_id: 2 });

    requests[0].fail();
    await done;

    expect(el.value).toBe("");
    expect(component.error).toBe("failed");
  });
});

describe("getPage", () => {
  afterEach(() => {
    document.body.innerHTML = "";
  });

  function mount(getPage: (search: string, page: number) => Promise<any>) {
    const el = document.createElement("select");
    el.setAttribute("aria-label", "Search aircraft");
    document.body.appendChild(el);
    const component: any = infiniteSelect({ getPage, emptyText: "No <match>", errorText: "failed" });
    component.$refs = { select: el };
    component.init();
    const tom = (el as any).tomselect;
    tom.focus();

    return { component, el, tom };
  }

  it("pages through the given method and names the search box", async () => {
    const getPage = vi.fn(async () => ({ options: [{ value: 7, label: "HB-JCA" }], hasMore: false }));
    const { component, el, tom } = mount(getPage);
    await vi.waitFor(() => expect(tom.options["7"]).toBeDefined());

    const changed = vi.fn();
    el.addEventListener("change", changed);
    tom.setValue("7");

    expect(getPage).toHaveBeenCalledWith("", 1);
    expect(changed).toHaveBeenCalledOnce();
    expect(el.value).toBe("7");
    expect(component.error).toBe("");
    expect(tom.control_input.getAttribute("aria-label")).toBe("Search aircraft");
  });

  it("shows the empty text, escaped", async () => {
    const { tom } = mount(async () => ({ options: [], hasMore: false }));

    await vi.waitFor(() =>
      expect(tom.dropdown_content.querySelector(".no-results")?.textContent).toBe("No <match>"),
    );
  });

  it("says so when the method returns nothing", async () => {
    const { component } = mount(async () => null);

    await vi.waitFor(() => expect(component.error).toBe("failed"));
  });
});

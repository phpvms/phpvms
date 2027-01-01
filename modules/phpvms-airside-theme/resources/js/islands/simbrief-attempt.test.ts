import { expect, it, vi } from "vitest";

it("follows the briefing link once SimBrief finishes, and swaps it in for Generate", async () => {
  document.body.innerHTML = `
    <div data-airside-island="simbrief-attempt">
      <script type="application/json">{"apiCodeUrl":"/api-code","pollUrl":"/poll","providerFields":{}}</script>
      <span data-role="state-badge"></span>
      <form data-role="options"></form>
      <a data-role="briefing" data-show="complete" href="/ofp/briefings/1" hidden></a>
      <button data-role="generate"></button>
    </div>`;
  const followed = vi.fn((event: Event) => event.preventDefault());
  const link = document.querySelector<HTMLElement>('[data-role="briefing"]')!;
  link.addEventListener("click", followed);

  const popup = { document, closed: false, close: vi.fn(), focus: vi.fn() };
  vi.spyOn(window, "open").mockReturnValue(popup as unknown as Window);
  vi.spyOn(HTMLFormElement.prototype, "submit").mockImplementation(() => {});
  vi.stubGlobal("fetch", async (url: string) =>
    Response.json(
      url === "/poll"
        ? { briefingUrl: "/ofp/briefings/1" }
        : { apiCode: "code", providerUrl: "https://provider.invalid" },
    ),
  );

  await import("./simbrief-attempt");
  const generate = document.querySelector<HTMLButtonElement>('[data-role="generate"]')!;
  generate.click();

  await vi.waitFor(() => expect(followed).toHaveBeenCalledOnce());
  expect(generate.hidden).toBe(true);
  expect(link.hidden).toBe(false);
});

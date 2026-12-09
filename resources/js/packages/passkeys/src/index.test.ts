import { afterEach, describe, expect, it, vi } from "vitest";
import { Passkeys, ServerError, UserCancelledError } from "@laravel/passkeys";
import { errorMessage, initPasskeys } from "./index.ts";

afterEach(() => {
  vi.restoreAllMocks();
  document.body.innerHTML = "";
});

describe("errorMessage", () => {
  it("stays quiet when the pilot dismisses the prompt", () => {
    expect(errorMessage(new UserCancelledError(), "fallback")).toBeNull();
  });

  it("shows the server's message, else the fallback", () => {
    expect(errorMessage(new ServerError("Your account has been suspended.", 422), "fallback")).toBe(
      "Your account has been suspended.",
    );
    expect(errorMessage(new Error("boom"), "fallback")).toBe("fallback");
  });
});

describe("initPasskeys", () => {
  it("keeps passkey controls hidden when the browser has no passkeys", () => {
    vi.spyOn(Passkeys, "isSupported").mockReturnValue(false);
    document.body.innerHTML = `<div data-passkey-supported hidden><button data-passkey-login></button></div>`;

    initPasskeys();

    expect(document.querySelector<HTMLElement>("[data-passkey-supported]")!.hidden).toBe(true);
    expect(
      document.querySelector<HTMLElement>("[data-passkey-login]")!.dataset.passkeyBound,
    ).toBeUndefined();
  });

  it("shows them and signs in with the routes from the markup", async () => {
    vi.spyOn(Passkeys, "isSupported").mockReturnValue(true);
    vi.spyOn(Passkeys, "isAutofillSupported").mockResolvedValue(false);
    const verify = vi.spyOn(Passkeys, "verify").mockReturnValue(new Promise(() => {}));
    document.body.innerHTML = `
      <input type="checkbox" id="remember" checked>
      <div data-passkey-supported hidden>
        <button data-passkey-login data-remember="#remember" data-options-url="/vms/passkeys/login/options" data-submit-url="/vms/passkeys/login"></button>
      </div>`;

    initPasskeys();
    initPasskeys();
    document.querySelector<HTMLButtonElement>("[data-passkey-login]")!.click();

    expect(document.querySelector<HTMLElement>("[data-passkey-supported]")!.hidden).toBe(false);
    expect(verify).toHaveBeenCalledTimes(1);
    const options = verify.mock.calls[0][0]!;
    expect(options.routes).toEqual({
      options: "/vms/passkeys/login/options",
      submit: "/vms/passkeys/login",
    });
    expect((options.remember as () => boolean)()).toBe(true);
  });

  it("shows the error in the block and re-enables the button", async () => {
    vi.spyOn(Passkeys, "isSupported").mockReturnValue(true);
    vi.spyOn(Passkeys, "verify").mockRejectedValue(new ServerError("Unable to sign in.", 422));
    document.body.innerHTML = `
      <div data-passkeys>
        <button data-passkey-login data-error-message="fallback"></button>
        <p data-passkey-error hidden></p>
      </div>`;

    initPasskeys();
    const button = document.querySelector<HTMLButtonElement>("[data-passkey-login]")!;
    button.click();
    await vi.waitFor(() => expect(button.hasAttribute("disabled")).toBe(false));

    const error = document.querySelector<HTMLElement>("[data-passkey-error]")!;
    expect(error.hidden).toBe(false);
    expect(error.textContent).toBe("Unable to sign in.");
  });
});

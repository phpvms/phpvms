/**
 * Passkey buttons and forms for server-rendered pages (seven, airside, the admin login),
 * on top of @laravel/passkeys. Markup opts in with data attributes, and URLs come from
 * Laravel's route() so a site in a sub-directory works:
 *
 * - `[data-passkey-login]` button: signs in with a passkey (Fortify's passkey.login-options /
 *   passkey.login, in `data-options-url` / `data-submit-url`), then follows the redirect. A
 *   checkbox matched by `data-remember` keeps the session.
 * - `[data-passkey-confirm]` button: confirms the password with a passkey (passkey.confirm-*).
 * - `form[data-passkey-register]`: adds a passkey named after its `name` input
 *   (passkey.registration-options / passkey.store), then reloads. When the password needs
 *   confirming first, it goes to `data-confirm-url`.
 * - An input with `autocomplete="… webauthn"` inside `[data-passkey-autofill]` offers saved
 *   passkeys in the browser's autofill (conditional UI).
 *
 * Elements marked `[data-passkey-supported]` stay hidden until the browser supports
 * passkeys. Errors go to the `[data-passkey-error]` in the same `[data-passkeys]` block.
 */
import {
  Passkeys,
  ServerError,
  UnexpectedResponseError,
  UserCancelledError,
} from "@laravel/passkeys";

type Routes = { options?: string; submit?: string };

const FALLBACK_ERROR = "Passkey failed. Please try again.";

function routesOf(el: HTMLElement): Routes {
  return { options: el.dataset.optionsUrl, submit: el.dataset.submitUrl };
}

function showError(el: Element, message: string | null): void {
  const scope = el.closest("[data-passkeys]") ?? document;
  const target = scope.querySelector<HTMLElement>("[data-passkey-error]");

  if (!target) {
    return;
  }

  target.textContent = message ?? "";
  target.hidden = !message;
}

/**
 * The message for a failed ceremony, or null when the pilot dismissed the prompt.
 */
export function errorMessage(error: unknown, fallback: string): string | null {
  if (error instanceof UserCancelledError) {
    return null;
  }

  if (error instanceof ServerError && error.message) {
    return error.message;
  }

  return fallback;
}

function rememberGetter(el: HTMLElement): () => boolean {
  return () => {
    const selector = el.dataset.remember;
    const box = selector ? document.querySelector<HTMLInputElement>(selector) : null;

    return box?.checked ?? false;
  };
}

function follow(redirect: string | undefined): void {
  window.location.assign(redirect ?? window.location.href);
}

async function run(el: HTMLElement, ceremony: () => Promise<void>): Promise<void> {
  const button =
    el instanceof HTMLButtonElement
      ? el
      : el.querySelector<HTMLButtonElement>("button[type=submit]");

  showError(el, null);
  button?.setAttribute("disabled", "disabled");

  try {
    await ceremony();
  } catch (error) {
    // Already signed in in another tab: the guest-only route redirected.
    if (error instanceof UnexpectedResponseError && error.redirected) {
      follow(error.url);

      return;
    }

    showError(el, errorMessage(error, el.dataset.errorMessage ?? FALLBACK_ERROR));
  } finally {
    button?.removeAttribute("disabled");
  }
}

function bindVerify(button: HTMLElement, withRemember: boolean): void {
  button.addEventListener("click", (event) => {
    event.preventDefault();
    void run(button, async () => {
      const response = await Passkeys.verify({
        remember: withRemember ? rememberGetter(button) : false,
        routes: routesOf(button),
      });
      follow(response.redirect);
    });
  });
}

function bindRegister(form: HTMLFormElement): void {
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const input = form.elements.namedItem("name");
    const name = input instanceof HTMLInputElement ? input.value.trim() : "";

    void run(form, async () => {
      try {
        await Passkeys.register({ name, routes: routesOf(form) });
      } catch (error) {
        // 423: Laravel's password.confirm middleware wants the password again.
        if (error instanceof ServerError && error.status === 423 && form.dataset.confirmUrl) {
          follow(form.dataset.confirmUrl);

          return;
        }

        throw error;
      }

      // A page that can redraw itself asks for an event instead of a page load.
      if (form.dataset.successEvent) {
        form.reset();
        form.dispatchEvent(new CustomEvent(form.dataset.successEvent, { bubbles: true }));

        return;
      }

      follow(form.dataset.successUrl);
    });
  });
}

async function startAutofill(scope: HTMLElement): Promise<void> {
  if (
    !scope.querySelector('input[autocomplete~="webauthn"]') ||
    !(await Passkeys.isAutofillSupported())
  ) {
    return;
  }

  try {
    const response = await Passkeys.autofill({
      remember: rememberGetter(scope),
      routes: routesOf(scope),
    });

    if (response) {
      follow(response.redirect);
    }
  } catch (error) {
    showError(scope, errorMessage(error, scope.dataset.errorMessage ?? FALLBACK_ERROR));
  }
}

/**
 * Wire every passkey element under `root`. Safe to call again: elements are bound once.
 */
export function initPasskeys(root: ParentNode = document): void {
  const supported = Passkeys.isSupported();

  root.querySelectorAll<HTMLElement>("[data-passkey-supported]").forEach((el) => {
    el.hidden = !supported;
  });

  if (!supported) {
    return;
  }

  const unbound = <T extends HTMLElement>(selector: string): T[] =>
    Array.from(root.querySelectorAll<T>(selector)).filter((el) => {
      if (el.dataset.passkeyBound) {
        return false;
      }

      el.dataset.passkeyBound = "1";

      return true;
    });

  unbound("[data-passkey-login]").forEach((el) => bindVerify(el, true));
  unbound("[data-passkey-confirm]").forEach((el) => bindVerify(el, false));
  unbound<HTMLFormElement>("form[data-passkey-register]").forEach(bindRegister);
  unbound("[data-passkey-autofill]").forEach((scope) => void startAutofill(scope));
}

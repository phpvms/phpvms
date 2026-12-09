/**
 * Passkey buttons on the seven pages and the admin login (see @phpvms/passkeys).
 * Livewire pages re-run it after a wire:navigate visit.
 */
import { initPasskeys } from "@phpvms/passkeys";

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", () => initPasskeys());
} else {
  initPasskeys();
}

document.addEventListener("livewire:navigated", () => initPasskeys());

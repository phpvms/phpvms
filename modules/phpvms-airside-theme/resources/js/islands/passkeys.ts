import { initPasskeys } from "@phpvms/passkeys";

/**
 * Passkey sign-in, confirmation and registration on the auth pages and the profile's
 * Security card (data attributes documented in @phpvms/passkeys). Pages load it with
 * `@airsideVite('resources/js/islands/passkeys.ts')`.
 */
document.addEventListener("DOMContentLoaded", () => initPasskeys());
document.addEventListener("livewire:navigated", () => initPasskeys());

if (document.readyState !== "loading") initPasskeys();

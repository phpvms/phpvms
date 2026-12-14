/**
 * A path under the app's base URL (`<meta name="base-url">` in partials/head),
 * so an install in a subfolder such as `/vms` keeps its prefix.
 */
export function appUrl(path: string): string {
  const base = document.querySelector<HTMLMetaElement>('meta[name="base-url"]')?.content ?? "";

  return `${base.replace(/\/+$/, "")}/${path.replace(/^\/+/, "")}`;
}

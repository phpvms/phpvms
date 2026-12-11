# airside hooks

Every hook airside exposes for styling. See [customizing.md](customizing.md) for
how hooks work and how to override them.

Hook classes start with `vms-`. Add an entry in the same change that adds a hook.
Each entry lists:

- **View:** the file the hook is in.
- **Element:** what the class sits on.
- **Parts:** child hooks (`vms-<name>-<part>`).
- **State:** the attributes and values to select on, e.g. `[aria-selected="true"]`.
- **Variables:** none.
- **Stability:** `stable` (a public contract: renaming it is a breaking change)
  or `draft` (may still change).

## Components

### `vms-auth-card`

The card every auth page sits in.

- **View:** `resources/views/components/auth/card.blade.php`
- **Element:** the root `<section>`.
- **Parts:** none yet.
- **State:** none.
- **Variables:** none.
- **Stability:** draft. The class is in the markup; the rule in `airside.css` is
  not written yet.

### `vms-landing`

The public landing layout's `<body>`: white page (dark: `dark-950`), full-height column so the footer sits at the bottom.

- **View:** `resources/views/components/layouts/landing.blade.php`
- **Element:** the `<body>`.
- **Parts:** `vms-landing-nav`, `vms-landing-brand`, `vms-landing-links`, `vms-landing-account`, `vms-landing-footer`, `vms-pill`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-nav`

The top nav bar of the landing layout.

- **View:** `resources/views/components/layouts/landing.blade.php`
- **Element:** the `<header>`.
- **Parts:** `vms-landing-brand`, `vms-landing-links`, `vms-landing-account`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-brand`

The logo and app name link, left of the nav.

- **View:** `resources/views/components/layouts/landing.blade.php`
- **Element:** the `<a>`; its `<img>` is the logo (32px).
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-links`

The top-level menu links. Below 960px it moves to its own row and scrolls sideways.

- **View:** `resources/views/components/layouts/landing.blade.php`
- **Element:** the `<nav aria-label="Main">`.
- **Parts:** none (plain `<a>` children).
- **State:** `a[aria-current="page"]` on the active link.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-account`

The right side of the nav: sign in and register for guests, the user link for pilots.

- **View:** `resources/views/components/layouts/landing.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-pill`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-pill`

A rounded call-to-action link. Modifiers: `vms-pill--dark` (the primary scale: `--color-primary-600`, hover `--color-primary-700`) and `vms-pill--light` (translucent surface fill).

- **View:** `resources/views/components/layouts/landing.blade.php`
- **Element:** the `<a>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--color-primary-600`, `--color-primary-700`, `--color-white` (colours).
- **Stability:** draft. `vms-pill--light` is used in the home hero; `vms-pill--lg` makes it larger.

### `vms-landing-footer`

The footer card of the landing layout: app name, copyright and the phpvms credit.

- **View:** `resources/views/components/layouts/landing.blade.php`
- **Element:** the `<footer>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-radius-lg`, `--vms-gutter` (length).
- **Stability:** draft.

### `vms-landing-hero`

The home page hero card: a blue field with rings (`x-vms::landing-hero-art`) fills it, the text sits at the bottom. Below 960px it is 560px tall.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<section>`; its direct `<svg>` is the art.
- **Parts:** `vms-landing-hero-art`, `vms-landing-hero-body`.
- **State:** none.
- **Variables:** `--vms-radius-xl`, `--vms-gutter` (length).
- **Stability:** draft.

### `vms-landing-hero-art`

The home hero art SVG: a blue gradient field with rings around the bottom-right corner. It fills the hero behind the text.

- **View:** `resources/views/components/landing-hero-art.blade.php`
- **Element:** the `<svg>`.
- **Parts:** `vms-landing-hero-arc`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-hero-arc`

The highlighted ring in the hero art. It draws in once on load; under `prefers-reduced-motion: reduce` it shows fully drawn.

- **View:** `resources/views/components/landing-hero-art.blade.php`
- **Element:** the `<circle>`.
- **Parts:** none.
- **State:** `prefers-reduced-motion: reduce`.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-hero-body`

The text block of the hero (padding 56px, 32px below 960px).

- **View:** `resources/views/home.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-landing-eyebrow`, `vms-landing-title`, `vms-landing-lead`, `vms-landing-actions`, `vms-pill--lg`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-eyebrow`

The small uppercase line above the hero title.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-title`

The hero `<h1>`. A child `<span>` is set in the serif face (`--font-serif`, weight 200).

- **View:** `resources/views/home.blade.php`
- **Element:** the `<h1>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--font-serif` (font).
- **Stability:** draft.

### `vms-landing-lead`

The hero intro paragraph.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-actions`

The row of hero call-to-action links.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-pill`, `vms-pill--lg`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-pill--lg`

Larger padding for a `vms-pill`, used in the hero.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<a>`, together with `vms-pill`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-landing-stories`

The three-column row of story cards below the hero. One column below 960px.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-story`.
- **State:** none.
- **Variables:** `--vms-gutter` (length).
- **Stability:** draft.

### `vms-story`

One story card: label, heading and text.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<article>`.
- **Parts:** `vms-story-label`.
- **State:** none.
- **Variables:** `--vms-radius-lg` (length).
- **Stability:** draft.

### `vms-story-label`

The small uppercase label at the top of a story card.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-brand` (colour).
- **Stability:** draft.

### `vms-landing-news`

The latest news section of the home page (110px top padding, 72px below 960px).

- **View:** `resources/views/home.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-section-head`, `vms-section-eyebrow`, `vms-section-title`, `vms-news-grid`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-section-head`

The heading row of a landing section.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-section-eyebrow`, `vms-section-title`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-section-eyebrow`

The small uppercase line above a section title.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-brand` (colour).
- **Stability:** draft.

### `vms-section-title`

A landing section title (48px, 36px below 960px).

- **View:** `resources/views/home.blade.php`
- **Element:** the `<h2>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-news-grid`

The three-column grid of news cards. One column below 960px.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-news`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-news`

One news card: date, title and summary. It is not a link.

- **View:** `resources/views/home.blade.php`
- **Element:** the `<article>`; children are `<time>`, `<h4>` and `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-radius-lg` (length).
- **Stability:** draft.

### `vms-shell`

The signed-in layout's `<body>`: white page (dark: `dark-950`) and ink colour, set in `airside.css`.

- **View:** `resources/views/components/layouts/app.blade.php`
- **Element:** the `<body>`.
- **Parts:** `vms-shell-main`, `vms-shell-header`, `vms-shell-topbar`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-main`

The page area of the signed-in layout (padding `--vms-gutter`). Set in `customizeShell()` of the theme provider.

- **View:** `resources/views/components/layouts/app.blade.php`
- **Element:** the `<main>` that TallStackUI's layout renders.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-gutter` (length).
- **Stability:** draft.

### `vms-shell-header`

The dispatch strip: a rounded bar with the clocks, the previous and next flight, and the airline. Surface and hairline border (`gray-200`, dark: `dark-800` and `dark-700`) come from this hook. Set in `customizeShell()` of the theme provider.

- **View:** `resources/views/components/shell/header.blade.php`
- **Element:** the layout header `<div>`.
- **Parts:** `vms-dispatch-sep`.
- **State:** none.
- **Variables:** `--vms-gutter` (length).
- **Stability:** draft.

### `vms-shell-sidebar`

The sidebar panel, desktop and mobile (`desktop.wrapper.second` and `mobile.wrapper.fourth` of the TallStackUI sidebar, in `customizeShell()`). `bg-gray-100`, dark: `bg-dark-900`.

- **View:** `resources/views/components/shell/sidebar.blade.php`
- **Element:** the sidebar panel `<div>` rendered by TallStackUI.
- **Parts:** `vms-shell-item`, `vms-shell-item-current`, `vms-shell-icon`, `vms-shell-icon-muted`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-item`

A sidebar group button or item: muted ink, a translucent white pill on hover. `vms-shell-item-current` is the current item: a solid white pill (dark: `dark-800`). `vms-shell-icon` is the icon colour of the header, group and item icons (`dark-600`, dark: `dark-300`); `vms-shell-icon-muted` is the group caret (`dark-400`). All are set in `customizeShell()`.

- **View:** `resources/views/components/shell/sidebar.blade.php`
- **Element:** the TallStackUI sidebar item or group button; the icon `<svg>`.
- **Parts:** `vms-shell-item-current`, `vms-shell-icon`, `vms-shell-icon-muted`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-widget-card`

The surface of a dashboard widget card (TallStackUI card scope `airside.widget`, in `customizeShell()`) and of a `vms-metric` tile: white, dark: `dark-800`, hairline border `gray-200`, dark: `dark-700`. `vms-widget-card-title` is the card header text.

- **View:** `resources/views/livewire/dashboard/dashboard-board.blade.php`
- **Element:** the card wrapper rendered by TallStackUI; the card title.
- **Parts:** `vms-widget-card-title`, `vms-widget-card-body` (the card body).
- **State:** `vms-widget--bare` on the widget cell, for a catalog entry with `bare` set (Next flight) outside Customize mode: no header and no body padding (the card keeps its border and surface) (`in-[.vms-widget--bare]:p-0` on the body block).
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-flights`

The header's flight status: the previous flight (a link to its PIREP, or "None yet") and, when the pilot has a bid, the next flight (a link to My bids), with the tour name when the bid is a tour leg. Hidden below 1024px with the rest of the dispatch status.

- **View:** `resources/views/components/shell/flights.blade.php`
- **Element:** the root `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-dispatch-sep`

The thin divider between the clocks and the dispatch status. Hidden below 1024px with the status.

- **View:** `resources/views/components/shell/header.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-brand`

The logo and app name link: the sidebar brand and the left end of the top bar.

- **View:** `resources/views/components/shell/brand.blade.php`
- **Element:** the `<a>`; its `<img>` is the logo (32px).
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-topbar`

The nav row of the top bar layout (`layout` option `topbar`): brand left, menu centred, account right.

- **View:** `resources/views/components/shell/topbar.blade.php`
- **Element:** the `<header>`.
- **Parts:** `vms-shell-brand`, `vms-shell-links`, `vms-shell-account`.
- **State:** none.
- **Variables:** `--vms-gutter` (length).
- **Stability:** draft.

### `vms-shell-links`

The centred menu of the top bar. Hidden below 768px: the same entries open in a slide-over from the button at the left.

- **View:** `resources/views/components/shell/topbar.blade.php`
- **Element:** the `<nav aria-label="Main">`.
- **Parts:** `vms-shell-link`, `vms-shell-group`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-link`

A top bar menu link, or the button of a group that opens a dropdown. In the slide-over it is a full-width row.

- **View:** `resources/views/components/shell/topbar-item.blade.php`
- **Element:** the `<a>` or `<button>`.
- **Parts:** none.
- **State:** `[aria-current="page"]` on the current page (for a group, when a child is current).
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-group`

The small label of a group in the top bar's slide-over.

- **View:** `resources/views/components/shell/topbar-item.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-account`

The account menu trigger: avatar, name, and ident · callsign. In the sidebar it is the footer button; in the top bar it sits at the right end.

- **View:** `resources/views/components/shell/pilot-menu.blade.php`
- **Element:** the `<button>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-page-header`

The page header of every page (`x-vms::page.header`): the display title, an optional description, and controls on the right. A page adds its own hook as a class on it, e.g. `vms-flights-header`.

- **View:** `resources/views/components/page/header.blade.php`
- **Element:** the `<header>`.
- **Parts:** `vms-page-title`, `vms-page-description`, `vms-page-links`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-page-title`

The display title. A `<span>` in it (passed through the `title` slot, e.g. "Find a <span>flight.</span>") is the accent word: thin serif in the brand colour.

- **View:** `resources/views/components/page/header.blade.php`
- **Element:** the `<h1>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-page-description`

The line under the title, in a muted colour.

- **View:** `resources/views/components/page/header.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-page-links`

The right side of the header: counts, badges and buttons from the `links` slot, in a muted colour.

- **View:** `resources/views/components/page/header.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-shell-guest`

The top bar's Sign in and Register links, shown to a guest in place of the account menu (the public live map).

- **View:** `resources/views/components/shell/topbar.blade.php`
- **Element:** the `<div>` around the links.
- **Parts:** `vms-shell-link`, `vms-pill`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `clouds-bg`

The sky colours. A class on the `vms-sky` `<svg>` (added by `x-vms::sky`); `airside.css` styles its parts by class (`clouds-bg-top`, `-mid`, `-bottom` gradient stops, `-light` cloud lighting, `-glow`, `-wisps` and `-clouds` opacity): a day sky, and a night sky under `.dark .clouds-bg`. The dashboard hero uses the theme's primary scale for the gradient stops and night lighting and glow; the landing sky uses fixed colours.

- **View:** `resources/views/components/sky.blade.php`
- **Element:** the `<svg>`.
- **Parts:** none.
- **State:** `.dark` ancestor.
- **Variables:** none.
- **Stability:** draft.

### `vms-sky`

The generated sky SVG, filling a positioned parent. Used by the dashboard hero.

- **View:** `resources/views/components/sky.blade.php`
- **Element:** the `<svg>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-pilot-summary`

The dashboard hero: sky background, greeting and rank card.

- **View:** `resources/views/dashboard/index.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-sky`, `vms-pilot-eyebrow`, `vms-pilot-greeting`, `vms-pilot-chips`, `vms-rank`.
- **State:** none.
- **Variables:** `--vms-radius-xl` (length).
- **Stability:** draft.

### `vms-pilot-eyebrow`

The small uppercase "Dashboard" line with the status badge, above the greeting.

- **View:** `resources/views/dashboard/index.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-pilot-badge`

The pilot's status pill in the eyebrow: a coloured dot and the state label. The colour follows the pilot state.

- **View:** `resources/views/dashboard/index.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-pilot-greeting`

The dashboard `<h1>`: "Good morning/afternoon/evening," and the pilot's name in the serif face (`--font-serif`, weight 200) in the child `<span>`. The time of day follows the pilot's timezone, else the app timezone.

- **View:** `resources/views/dashboard/index.blade.php`
- **Element:** the `<h1>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--font-serif` (font).
- **Stability:** draft.

### `vms-pilot-chips`

The ident, callsign and current airport chips under the greeting.

- **View:** `resources/views/dashboard/index.blade.php`
- **Element:** the `<p>`; each chip is a `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-rank`

The rank progress card in the hero: hours, a native `<progress>` and the hours to promotion.

- **View:** `resources/views/dashboard/index.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-metrics`

The row of seven pilot statistics. 2 columns on small screens, 4 from 640px, 7 from 1200px.

- **View:** `resources/views/dashboard/index.blade.php`
- **Element:** the `<dl>`.
- **Parts:** `vms-metric`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-metric`

One statistic: a label (`<dt>`) and a large number with small muted units (`<dd>`, units in `<small>`).

- **View:** `resources/views/dashboard/index.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-radius-lg` (length).
- **Stability:** draft.

### `vms-board-toolbar`

The row above the board: title, and the Add widget, Reset and Customize buttons. The buttons are TallStackUI buttons: Customize is the primary colour, Add widget the `light` variant.

- **View:** `resources/views/livewire/dashboard/dashboard-board.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-board-title`, `vms-pill`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-board-title`

The "Your board" heading.

- **View:** `resources/views/livewire/dashboard/dashboard-board.blade.php`
- **Element:** the `<h2>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-board`

The grid of widget zones: the main zone and a 360px side zone from 1100px.

- **View:** `resources/views/livewire/dashboard/dashboard-board.blade.php`
- **Element:** the `<div>`; zones are `[data-zone]`.
- **Parts:** `vms-widget`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-widget`

One widget frame. In edit mode it has a dashed outline and can be dragged by its handle (Livewire `wire:sort`). The card inside uses the TallStackUI scope `airside.widget` (see `customizeShell()`).

- **View:** `resources/views/livewire/dashboard/dashboard-board.blade.php`
- **Element:** the `<div data-widget>`.
- **Parts:** `vms-widget-icon`.
- **State:** `.sortable-ghost` (the drop preview while dragging: dashed brand outline, faint brand background, faded content); `.sortable-chosen` (the lifted item: shadow, grabbing cursor).
- **Variables:** `--vms-radius-lg` (length).
- **Stability:** draft.

### `vms-widget-icon`

The round icon at the left of a widget title.

- **View:** `resources/views/livewire/dashboard/dashboard-board.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-brand`, `--vms-brand-soft` (colours).
- **Stability:** draft.

### `vms-route-map`

The Nav display map container (300px).

- **View:** `resources/views/livewire/dashboard/route-widget.blade.php`
- **Element:** the `<div data-airside-island>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-radius-md` (length).
- **Stability:** draft.

### `vms-route-readout`

The route and the TRK and DIST readout under the map.

- **View:** `resources/views/livewire/dashboard/route-widget.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-brand` (colours).
- **Stability:** draft.

### `vms-flying`

The "pilots flying now" count at the top of the Activity widget.

- **View:** `resources/views/livewire/dashboard/activity-feed.blade.php`
- **Element:** the `<header>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-news`

The list of items in the Latest news widget.

- **View:** `resources/views/livewire/dashboard/latest-news.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight`

The Next flight widget when a bid exists.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the root `<div>`.
- **Parts:** `vms-next-flight-route`, `vms-next-flight-pills`, `vms-next-flight-metar`, `vms-next-flight-stats`, `vms-next-flight-actions`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-route`

The "DEP → ARR" headline of the Next flight widget.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the `<h4>`.
- **Parts:** `vms-next-flight-arrow`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-arrow`

The arrow in the Next flight headline, muted.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-pills`

The callsign, flight type and route code pills of the Next flight widget. Each pill also carries `vms-flight-pill`.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the pills `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-metar`

The weather card in the Next flight widget (the `airport-weather` component, loaded lazily): the departure airport when there is a bid, the current airport in the Ready to fly state (in the location card's `details` slot, above `dashboard.ready.details` (`SlotDashboardReadyDetails`)).

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the wrapping `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-aircraft-selection`

Aircraft assignment for a bid: a `vms-select-menu` for the subfleet, then one for the aircraft; each choice collapses to a card with Edit. Reusable as `<x-vms::bids.aircraft-selection>`.

- **View:** `resources/views/components/bids/aircraft-selection.blade.php`
- **Element:** the `<fieldset>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-select-menu`

A searchable select that opens in place, for focus-trapped drawers where TallStackUI's styled select cannot go. Reusable as `<x-vms::ui.select-menu>`; behaviour in `resources/js/airside/select-menu.ts`.

- **View:** `resources/views/components/ui/select-menu.blade.php`
- **Element:** the root `<div>`.
- **Parts:** `vms-select-menu-button`, `vms-select-menu-panel`, `vms-select-menu-option`.
- **State:** `[aria-expanded]` on the button; `[data-active]` and `[aria-disabled="true"]` on an option.
- **Variables:** none.
- **Stability:** draft.

### `vms-route-card`

A flight's route on the dotted SVG map, in a card, with an optional translucent overlay at the bottom: the flight ident (`ident` flag) and the slot's content. Reusable as `<x-vms::flights.route-card>`.

- **View:** `resources/views/components/flights/route-card.blade.php`
- **Element:** the root `<div>`.
- **Parts:** `vms-route-card-overlay`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-route-card-overlay`

The band over the bottom of the route card's map, fading from transparent to 95% panel colour, holding the ident and the slot.

- **View:** `resources/views/components/flights/route-card.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-flight-info`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-weather-detail-card`

One airport's weather: a Meteocons icon, a plain sentence, the raw METAR, the flight category and the observation time, or the loading, missing and error states. Reusable as `<x-vms::weather-detail-card>`; the `airport-weather` Livewire component renders it.

- **View:** `resources/views/components/weather-detail-card.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-weather-header`, `vms-weather-report`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-stats`

The stat strip of the Next flight widget: block time, distance and briefing.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the `<dl>`.
- **Parts:** `vms-next-flight-stat`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-stat`

One stat in the Next flight strip: icon, label and value.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** each stat `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-actions`

The buttons of the Next flight widget: Start flight planning and Details.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-empty`

The Next flight widget when the pilot has no bid: "Ready to fly", the last flight and Find a flight.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the root `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flights`

The flights list page root.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the page `<div>`.
- **Parts:** `vms-flights-header`, `vms-flights-count`, `vms-flight-filters`, `vms-flight-list`, `vms-flight-pager`, `vms-flights-empty`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flights-header`

The flights list header: an `x-vms::page.header` ("Find a flight.") with the active-filter count on the right.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<header>` (with `vms-page-header`).
- **Parts:** `vms-flights-count`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flights-count`

The "N active" filter count, in the header's `links` slot.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-filters`

The filter surface: chips, the Filters toggle and the form.

- **View:** `resources/views/components/flights/filters.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-flight-chips`, `vms-flight-filters-form`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-filters-form`

The 17-field filter form.

- **View:** `resources/views/components/flights/filters.blade.php`
- **Element:** the `<form>`.
- **Parts:** `vms-field`, `vms-flight-filters-actions`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-filters-actions`

The Apply and Clear buttons row.

- **View:** `resources/views/components/flights/filters.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-field`

A label with a native input or select. Style the control through `.vms-field input` and `.vms-field select`.

- **View:** `resources/views/components/flights/filters.blade.php`
- **Element:** the `<label>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-chips`

The row of active-filter chips.

- **View:** `resources/views/components/flights/filters.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-flight-chip`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-chip`

One active-filter chip.

- **View:** `resources/views/components/flights/filters.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-list`

The list of flight cards.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<ul>`.
- **Parts:** `vms-flight-card`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-card`

One flight. A click or Enter/Space opens the flight overview drawer. The card whose drawer is open is marked `aria-current="true"`.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<li>`.
- **Parts:** `vms-flight-summary`, `vms-flight-route`, `vms-flight-buttons`, `vms-flight-row-actions`, `vms-flight-reason`.
- **State:** `[data-availability="available|unavailable"]`, `[aria-current="true"]`.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-summary`

Airline logo and flight information of a card: callsign, airline name and the pills. Reusable as `<x-vms::flights.summary>`.

- **View:** `resources/views/components/flights/summary.blade.php`
- **Element:** the root `<div>`.
- **Parts:** `vms-flight-summary-logo`, `vms-flight-summary-text`, `vms-flight-pills`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-summary-logo`

The rounded square with the airline logo, or the first two letters of the airline name.

- **View:** `resources/views/components/flights/summary.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-summary-text`

The stack to the right of the logo: callsign, airline name, pills.

- **View:** `resources/views/components/flights/summary.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-flight-pills`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-info`

Flight identity: airline logo, callsign and departure → arrival, with the airline name and the aircraft under it. Reusable as `<x-vms::flights.ident>`; used on the flight page, the OFP pages, bid cards, the assignment drawer and the flight overview drawer.

- **View:** `resources/views/components/flights/ident.blade.php`
- **Element:** the root `<div>`, or `<a>` with `href`.
- **Parts:** `vms-flight-info-airline`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-info-airline`

The airline name under the ident, smaller and muted.

- **View:** `resources/views/components/flights/ident.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-route`

Departure and arrival stops joined by the leg.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-flight-stop`, `vms-flight-leg`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-stop`

One end of the route: the ICAO on top, the scheduled time under it.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-leg`

The middle of the route: the line with the plane, block time and distance as pills on it.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-flight-line`, `vms-flight-plane`, `vms-flight-leg-pill`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-leg-pill`

A small pill on the line of a card: block time or distance.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-buttons`

The stacked buttons of a card: Bid on flight, View bid or the disabled reason, then Details.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-flight-details`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-details`

The Details button on a card; it links to the flight page.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<a>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-pills`

The row of pills in a flight summary: flight type, route code and the status.

- **View:** `resources/views/components/flights/summary.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-flight-pill`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-reason`

Why a flight is unavailable. Also used in the flight overview drawer.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php, resources/views/livewire/flights/flight-overview-drawer.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-row-actions`

Wraps the `flights.row.actions` (`SlotFlightRowActions`) slot on a card.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-pill`

A small pill. Variants: `vms-flight-pill--bid` (On your bid) and `vms-flight-pill--off` (Unavailable).

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-line`

The thin line between the stops.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<i>`.
- **Parts:** `vms-flight-plane`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-plane`

The plane icon centred on the line.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<span>` around the icon.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-pager`

The Previous / Page X of Y / Next bar.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the `<nav>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flights-empty`

The "No flights found" empty state.

- **View:** `resources/views/livewire/flights/flight-manifest.blade.php`
- **Element:** the empty-state `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-flight-detail`

The flight overview drawer: the route map, the departure, the route and the arrival, then the actions.

- **View:** `resources/views/livewire/flights/flight-overview-drawer.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-detail-map`, `vms-detail-leg`, `vms-detail-route`, `vms-detail-actions`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-detail-map`

The route map: an `x-vms::flights.route-card` (with the flight ident over its bottom) holding an `x-map.svg` in the dotted style, with a pin on each airport and the great circle between them (`.map-route`, a dashed brand line that keeps its width at any zoom). It is the narrowest map that holds both airports (the departure country, then its continent, then the world), cropped to the two airports with `fit` (a 16:9 view; dots and pins keep their size, and `--map-scale` on the `<svg>` gives the crop factor to CSS). Light-grey border; dots and pins as in `vms-location-card`.

- **View:** `resources/views/livewire/flights/flight-overview-drawer.blade.php`
- **Element:** the `<div>` around the `<svg>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-detail-leg`

One airport of the flight, departure then arrival: the airport name, the scheduled time · ICAO, and the `airport-weather` card (loaded lazily) with the METAR.

- **View:** `resources/views/livewire/flights/flight-overview-drawer.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-detail-route`

The filed route between the departure and the arrival, in mono. Shown only when the flight has a route.

- **View:** `resources/views/livewire/flights/flight-overview-drawer.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-detail-actions`

The Add to bids (View bid when the pilot has one) and Generate OFP buttons, the reason line and the `flights.detail.actions` (`SlotFlightActions`) slot.

- **View:** `resources/views/livewire/flights/flight-overview-drawer.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-location-card`

A place (ICAO and country) beside a map with one pin: `<x-vms::location-card>`. The Next flight widget uses it for the Ready to fly state; any page can.

- **View:** `resources/views/components/location-card.blade.php`
- **Element:** the root `<div>`.
- **Parts:** `vms-location-card-place`, `vms-location-card-icao`, `vms-location-card-country`, `vms-location-card-map`, `vms-location-card-actions`.
- **State:** the modifiers `vms-location-card--outline` or `vms-location-card--dotted` (the `variant` prop), and `vms-location-card--compact` or `vms-location-card--hero` (the `size` prop).
- **Variables:** none.
- **Stability:** draft.

Props: `icao`, `country` (strings or null); `lat`, `lon` (floats or null; the pin is drawn when both are set); `scope` (`country`, `continent` or `world`, default `country`; the map falls back country, then continent, then world); `variant` (`outline` or `dotted`, default `dotted`); `size` (`compact` or `hero`, default `compact`). Without an `icao` the card shows "—" and the world map with no pin.

Slots: the default slot holds action buttons laid over the map (rendered in `vms-location-card-actions`, omitted when empty); `aside` is optional and sits under the country (the Ready state puts the last flight block there); `details` is optional and sits after `aside`, for extra blocks (the Ready state holds the `dashboard.ready.details` (`SlotDashboardReadyDetails`) outlet). The place column has its own `p-5.5` padding and is top-aligned; the actions row is inset `bottom-4 right-4` from the map corner.

The map is the core `<x-map.svg>`: land is `.land`, the focus country `.land--focus`, the airport `.map-pin`. In the dotted variant the land paths are sent hidden and the browser lays whole dots on a grid over them (the `mapDots` Alpine component, `resources/js/airside/map-dots.ts`): each set of dots is one stroked `<path>`, `.map-dot` for the land and `.map-dot map-dot--focus` for the focus country, so its colour is the `stroke`. `<x-map.svg grid="diagonal">` offsets every other row. Colours are set under `vms-location-card` in `airside.css`: grey dots on land, a darker grey on the focus country, and the brand pin with a halo as the only colour. For a country with regions (the United States), the map shows the region holding the point: Alaska and Hawaii get their own maps, every other point the contiguous states.

### `vms-last-flight`

The last flight block in the Ready to fly state: label, route (arrow muted by `vms-last-flight-arrow`), flight time and distance. Omitted when the pilot has no last PIREP.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the `<div>` in the location card `aside` slot.
- **Parts:** `vms-last-flight-arrow`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-location-card-place`

The ICAO, country and `aside` slot column of the location card.

- **View:** `resources/views/components/location-card.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-location-card-icao`, `vms-location-card-country`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-location-card-icao`

The large ICAO code of the location card ("—" when unknown).

- **View:** `resources/views/components/location-card.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-location-card-country`

The country name under the ICAO, muted.

- **View:** `resources/views/components/location-card.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-location-card-map`

The map column of the location card.

- **View:** `resources/views/components/location-card.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-location-card-actions`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-location-card-actions`

The default slot of the location card, centred near the bottom of the map.

- **View:** `resources/views/components/location-card.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-next-flight-empty`

The Next flight widget when there is no bid: a `vms-location-card` for the pilot's current airport (else home airport). Its default slot holds the Find a flight button and the `dashboard.ready.actions` (`SlotDashboardReadyActions`) slot (context: `airport`, the `Airport` or null; `user`). Its `details` slot holds the `dashboard.ready.details` (`SlotDashboardReadyDetails`) slot (context: `airport`, the `Airport` or null; `user`; `pirep`, the pilot's last `Pirep` or null). The `aside` slot holds the `vms-last-flight` block when the pilot has a last PIREP. The map follows the theme options `ready_map_scope` (`country`, `continent`, `world`; default `country`), `ready_map_style` (`outline`, `dotted`; default `dotted`) and `ready_map_size` (`compact`, `hero`; default `compact`); an unknown value falls back to the default.

- **View:** `resources/views/livewire/dashboard/next-flight.blade.php`
- **Element:** the wrapping `<div>` around the `vms-location-card`.
- **Parts:** `vms-location-card`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live`

The live map block (`x-vms::livemap`): the map fills it, the list and the selected flight float on it. Rounded `--vms-radius-xl`, grey under the map while it loads. The caller sets its height.

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the island root `<div>` (`data-airside-island="live-map"`).
- **Parts:** `vms-live-map`, `vms-live-panel`, `vms-live-overlay`.
- **State:** `[data-selected]` while a flight is selected (below `md` the list panel hides then).
- **Variables:** none.
- **Stability:** draft.

### `vms-live-map`

The map canvas, filling the block.

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the `[data-live-map]` `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-panel`

The floating list panel on the left: frosted white (dark: `dark-800`) at 85%, `--vms-radius-lg`. Below `md` it sits at the top, at most 45% high.

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-live-header`, `vms-live-eyebrow`, `vms-live-pulse`, `vms-live-title`, `vms-live-stat`, `vms-live-filter`, `vms-live-row`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-header`

The panel heading: eyebrow, live indicator, title and counts, over a hairline.

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the `<header>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-eyebrow`

The small uppercase label ("Operations", "Selected flight").

- **View:** `resources/views/components/livemap/index.blade.php`, `resources/views/components/livemap/templates.blade.php`
- **Element:** a `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-pulse`

The live indicator: a pulsing green dot and "Live".

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the `<p>`; the dot is `::before`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-title`

The panel title; the thin serif word is the `<span>` in the brand colour.

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the `<h1>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-stat`

One count: Live, Airborne, Arriving, On ground. The island fills `[data-live-stat]`.

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the `<div>` around the `<dt>` and `<dd>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-filter`

A stage filter button: All, Departing, En route, Arriving, On ground. The pressed one is filled with the brand colour.

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the `<button>`.
- **Parts:** none.
- **State:** `[aria-pressed="true"]` (the active filter).
- **Variables:** none.
- **Stability:** draft.

### `vms-live-overlay`

The slot on the right that holds the selected-flight card. Below `md` it moves to the bottom.

- **View:** `resources/views/components/livemap/index.blade.php`
- **Element:** the `[data-live-overlay]` `<aside>`.
- **Parts:** `vms-live-detail`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-row`

One flight in the list: ident, route codes, pilot and aircraft, phase, altitude, progress.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the row `<button role="option">`.
- **Parts:** `vms-live-row-route`, `vms-live-phase`, `vms-live-progress`, `vms-live-muted`.
- **State:** `[aria-selected="true"]` (the selected flight), `[data-stage="ground|departing|enroute|arriving"]`.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-row-route`

The route as ICAO codes in a row.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-phase`

The phase pill: neutral on the ground, brand-tinted once airborne (from the row's `data-stage`).

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-progress`

A progress bar (`<progress>`, 0 to 100): grey track, flown part in the brand colour.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<progress>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-muted`

Secondary text in the panels.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** any text element.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-detail`

The selected-flight card (the page's `detailed` template): frosted like the panel.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the card `<div>`.
- **Parts:** `vms-live-close`, `vms-live-error`, `vms-live-logo`, `vms-live-route`, `vms-live-stages`, `vms-live-stage-bar`, `vms-live-facts`, `vms-live-pilot`, `vms-live-avatar`, `vms-live-open`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-close`

The card's close button (Escape also closes).

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<button data-action="close">`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-error`

The "Flight details could not be loaded." line.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<p role="alert">`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-logo`

The airline logo, or its code when there is no logo.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the round `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-route`

Departure and arrival codes and names, progress, block-off, flown distance and scheduled arrival.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-stages`

The four-stage bar: On ground, Departing, En route, Arriving.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<ol>`; each `<li>` has `data-stage`.
- **Parts:** `vms-live-stage-bar`.
- **State:** `li[data-state="done|current|todo"]`.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-stage-bar`

One stage's bar: grey, brand when done or current.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<span>` in each stage `<li>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-facts`

Phase, altitude, heading, cruise level, flown time and planned time.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<dl>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-pilot`

The pilot row: initials, name, ident and aircraft, and the Open PIREP link, over a hairline.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-live-avatar`, `vms-live-open`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-avatar`

The pilot's initials.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the round `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-live-open`

The Open PIREP link, a brand-tinted pill.

- **View:** `resources/views/components/livemap/templates.blade.php`
- **Element:** the `<a>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-head`

The flight page head: the ident, then the fact pills and the OFP ready pill.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<header>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-map`

The route map card of the flight page: just the map.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<section>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-timeline`

The timeline card of the flight page. Its entries are ordered by offset from departure; items at the same offset stack in one entry.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-timeline`, `vms-timeline-item`, `vms-timeline-time`, `vms-timeline-spine`, `vms-timeline-node`, `vms-timeline-body`, `vms-briefing-facts`, `vms-briefing-route`, `vms-briefing-notice`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-timeline`

A vertical timeline: the list that holds the entries. Shared by every page that draws one.

- **View:** `resources/views/components/timeline/index.blade.php` (`<x-vms::timeline>`)
- **Element:** the `<ol>`.
- **Parts:** `vms-timeline-item`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-timeline-item`

One timeline entry: a time column, the spine with its node, and the body, which stacks the items at one offset. Compact entries (fixes, phases) also carry `vms-timeline-item--compact`.

- **View:** `resources/views/components/timeline/entry.blade.php` (`<x-vms::timeline.entry>`)
- **Element:** the `<li>`.
- **Parts:** `vms-timeline-time`, `vms-timeline-spine`, `vms-timeline-node`, `vms-timeline-body`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-timeline-time`

The time column of a timeline row: the scheduled time, the elapsed time (`+0:14`) or a word (block, alternate).

- **View:** `resources/views/components/timeline/entry.blade.php` (`<x-vms::timeline.entry>`)
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-timeline-spine`

The line that joins the timeline rows. It is a `::before` rule: the first row starts it at the node and the last row ends it there.

- **View:** `resources/views/components/timeline/entry.blade.php` (`<x-vms::timeline.entry>`)
- **Element:** the `<div>` that holds the node.
- **Parts:** `vms-timeline-node`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-timeline-node`

The dot on the spine. Variants: `vms-timeline-node--fix` (small), `vms-timeline-node--phase` (a diamond, for top of climb and descent) and `vms-timeline-node--alt` (dashed, for the alternate).

- **View:** `resources/views/components/timeline/entry.blade.php` (`<x-vms::timeline.entry>`)
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-timeline-body`

The content of a timeline entry, its stacked items one under another; entries after the first have a top border.

- **View:** `resources/views/components/timeline/entry.blade.php` (`<x-vms::timeline.entry>`)
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-facts`

The facts of the departure row: distance, block, cruise, subfleet and alternate.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<dl>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-route`

The route string of the Route row, one mono pill per token.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-notice`

An addon notice on the timeline, stacked with the other items at its offset: icon, title coloured by severity, detail and time.

- **View:** `resources/views/components/briefing/notice.blade.php` (`<x-vms::briefing.notice>`)
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-rail`

The sticky "Before you fly" rail: the progress meter and the steps.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<aside>`.
- **Parts:** `vms-briefing-step`, `vms-briefing-ofp`, `vms-briefing-fly`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-step`

One step of the rail (Bid, Aircraft, OFP, Fly). `vms-briefing-step--now` marks the next step to do.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<li>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-ofp`

The OFP summary in the rail: block fuel, air time, ZFW, runways and aircraft.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<dl>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-briefing-fly`

The Fly step body: the hint and the `flights.detail.actions` (`SlotFlightActions`) outlet.

- **View:** `resources/views/livewire/flights/flight-briefing.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-meteocon`

A Meteocons weather icon, rendered as an `<img>` by `<x-vms::meteocon>`.

- **View:** `resources/views/components/meteocon.blade.php`
- **Element:** the `<img>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-weather-header`

The label and ICAO row of a weather card (only when the card has a label).

- **View:** `resources/views/components/weather-detail-card.blade.php`
- **Element:** the `<header>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-weather-report`

The loaded report of a weather card: icon, sentence, METAR, category and time.

- **View:** `resources/views/components/weather-detail-card.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-weather-icon`, `vms-weather-sentence`, `vms-weather-metar`, `vms-weather-category`, `vms-weather-stale`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-weather-icon`

The Meteocons icon of a weather card.

- **View:** `resources/views/components/weather-detail-card.blade.php`
- **Element:** the `<img>` (with `vms-meteocon`).
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-weather-sentence`

The plain sentence that describes the METAR.

- **View:** `resources/views/components/weather-detail-card.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-weather-metar`

The raw METAR in small mono; long reports are cut with an ellipsis.

- **View:** `resources/views/components/weather-detail-card.blade.php`
- **Element:** the `<p>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-weather-category`

The flight category pill (VFR, IFR...) of a weather card.

- **View:** `resources/views/components/weather-detail-card.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-weather-stale`

The Stale pill of a weather card, in place of the category.

- **View:** `resources/views/components/weather-detail-card.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-ofp-planning`

The full-width SimBrief planning card: header, three settings rows and the footer.

- **View:** `resources/views/ofp/planning.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-ofp-planning-fieldset`, `vms-ofp-planning-footer`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-ofp-planning-fieldset`

One settings row of the planning card: Flight information, Planning options or Briefing options.

- **View:** `resources/views/components/ofp/planning-form.blade.php`
- **Element:** the `<fieldset>`, the whole row.
- **Parts:** `vms-ofp-planning-fieldset-intro`, `vms-ofp-planning-fieldset-fields`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-ofp-planning-fieldset-intro`

The left column of a planning row: the group title and its one-line description.

- **View:** `resources/views/components/ofp/planning-form.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-ofp-planning-fieldset-fields`

The right column of a planning row: the fields in a two-column grid.

- **View:** `resources/views/components/ofp/planning-form.blade.php`
- **Element:** the `<div>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-ofp-planning-footer`

The planning card footer: the hint, Cancel and Generate OFP.

- **View:** `resources/views/ofp/planning.blade.php`
- **Element:** the `<footer>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-route-map--bare`

The route map island without its header and readout (the flight briefing and the PIREP Summary tab, `overlay: false`): the map is a rounded 16:8 box (4:3 under 640px) instead of a fixed height. The PIREP map follows the flown track when it has at least two valid points.

- **View:** `resources/js/islands/route-map.ts`
- **Element:** the island frame `<div>` (with `vms-route-map`).
- **Parts:** `vms-route-map__map`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-pirep-head`

The PIREP header: flight identity, fact pills and the state badge.

- **View:** `resources/views/pireps/show-summary.blade.php`
- **Element:** the `<header>`.
- **Parts:** `vms-flight-info`, `vms-flight-pill`.
- **State:** `[data-state]` on the state badge.
- **Variables:** none.
- **Stability:** draft.

### `vms-pirep-tabs`

The TallStackUI tabs for the PIREP detail page: Summary, Metadata, then addon tabs in the order returned by `FilterPirepDetailTabs` (`pireps.detail.tabs`).

- **View:** `resources/views/pireps/show.blade.php`
- **Element:** the `<x-ts-tab>` root.
- **Parts:** `vms-pirep-content`, `vms-pirep-rail`.
- **State:** `[aria-selected="true"]` on the selected tab.
- **Variables:** none.
- **Stability:** draft.

### `vms-pirep-content`

The Summary tab's main column: flown route, timeline and ACARS log when present.

- **View:** `resources/views/pireps/show-content.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-pirep-timeline`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-pirep-timeline`

The event timeline. Shows key events first; the toggle reveals all recorded events.

- **View:** `resources/views/pireps/show-content.blade.php`
- **Element:** the `<section>`.
- **Parts:** `vms-timeline`.
- **State:** `[aria-pressed="true"]` on the toggle when all events are shown.
- **Variables:** `--vms-radius-lg` (length).
- **Stability:** draft.

### `vms-pirep-rail`

The Summary tab's Flight report rail: score, flight numbers and details, notes and fares. Sticky from 1100px.

- **View:** `resources/views/pireps/show-details.blade.php`
- **Element:** the `<aside>`.
- **Parts:** `vms-pirep-score`.
- **State:** none.
- **Variables:** `--vms-radius-lg` (length).
- **Stability:** draft.

### `vms-pirep-score`

The score at the top of the Flight report rail, in the brand colour.

- **View:** `resources/views/pireps/show-details.blade.php`
- **Element:** the `<b>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-brand` (colour).
- **Stability:** draft.

### `vms-logbook-ledger`

The logbook ledger: a desktop column header and flight rows grouped by filing month. Unfiled reports have their own group.

- **View:** `resources/views/pireps/index.blade.php`
- **Element:** the `<div>`.
- **Parts:** `vms-logbook-head`, `vms-logbook-month`, `vms-logbook-row`.
- **State:** none.
- **Variables:** `--vms-radius-lg` (length).
- **Stability:** draft.

### `vms-logbook-head`

The column labels: Date, Flight, Route, Time, Score and Status. Hidden below `md`.

- **View:** `resources/views/pireps/index.blade.php`
- **Element:** the `<div>` (with `vms-logbook-cols`).
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-cols`

The shared grid for the column header and flight rows. Below `md` the row wraps onto three lines.

- **View:** `resources/views/pireps/index.blade.php`, `resources/views/components/pireps/card.blade.php`
- **Element:** the header `<div>` and row `<a>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-month`

The sticky group heading: filing month or Not filed yet, and the number of flights in the group.

- **View:** `resources/views/pireps/index.blade.php`
- **Element:** the `<h2>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-row`

The whole row links to the PIREP.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the `<a>` (with `vms-logbook-cols`).
- **Parts:** `vms-logbook-date`, `vms-logbook-flight`, `vms-logbook-route`, `vms-logbook-nums`, `vms-logbook-state`.
- **State:** `:hover`, `:focus-visible`.
- **Variables:** `--vms-brand` (colour).
- **Stability:** draft.

### `vms-logbook-date`

The day of the month and day of the week, or a dash for an unfiled report.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-flight`

The airline logo or initials, flight ident and aircraft.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the `<span>`.
- **Parts:** `vms-flight-summary-logo`, `vms-logbook-ident`, `vms-logbook-muted`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-ident`

The flight ident, in mono and in the brand colour when the row is hovered.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the `<b>`.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-brand` (colour).
- **Stability:** draft.

### `vms-logbook-muted`

Secondary text in a row: aircraft, distance and airport names.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** a `<small>` or `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-route`

Departure and arrival codes and names, and distance when available.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the `<span>`.
- **Parts:** `vms-logbook-arrow`, `vms-logbook-muted`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-arrow`

The arrow between the airport codes, in the brand colour.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the icon.
- **Parts:** none.
- **State:** none.
- **Variables:** `--vms-brand` (colour).
- **Stability:** draft.

### `vms-logbook-nums`

The time and score group. From `md` its cells sit directly in the shared column grid.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the wrapping `<span>`.
- **Parts:** `vms-logbook-num`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-num`

One numeric cell: flight time or score, in tabular mono.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the `<span>`.
- **Parts:** `vms-logbook-label`.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-label`

The Time or Score label. Visible below `md`; screen-reader-only from `md`.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the `<span>`.
- **Parts:** none.
- **State:** none.
- **Variables:** none.
- **Stability:** draft.

### `vms-logbook-state`

The report status badge, on the first line below `md`.

- **View:** `resources/views/components/pireps/card.blade.php`
- **Element:** the wrapping `<span>`.
- **Parts:** none.
- **State:** `[data-state]` on the badge.
- **Variables:** none.
- **Stability:** draft.

## Variables

The `--vms-*` tokens are declared in `@layer base` in `resources/css/token-defaults.css`,
imported by `airside.css` (`:root` for light, `.dark` for dark). Parts set colours
with `vms-*` hook classes (`@apply` in `@layer components`). Landing hero text
uses literal colours; dashboard hero text and rank use the theme's primary
scale and brand token. Custom CSS overrides the tokens and the hooks.

Brand and neutral colours come from the saved colour scheme (the Colour scheme
select on the Theme page, saved as `color_scheme`), which sets `--color-primary-*`,
`--color-secondary-*` and `--color-dark-*` at runtime. The `@theme` block in
`airside.css` is the build-time fallback (the phpvms scheme).

| Variable | Unit | Light default |
| --- | --- | --- |
| `--vms-brand` | colour | `--color-primary-600` (dark: `--color-primary-400`) |
| `--vms-brand-soft` | colour | `--color-primary-600` at 12% over white (dark: `--color-primary-950`) |
| `--vms-radius-xl` | length | `28px` |
| `--vms-radius-lg` | length | `22px` |
| `--vms-radius-md` | length | `12px` |
| `--vms-gutter` | length | `20px` |

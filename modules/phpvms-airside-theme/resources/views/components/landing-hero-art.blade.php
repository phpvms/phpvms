{{--
  The home hero art: a blue field with rings around the bottom-right corner, and one arc that draws in.
  Fill a positioned parent with it. The draw animation is the `vms-landing-hero-arc` rule in airside.css.
--}}
<svg {{ $attributes->class(['vms-landing-hero-art']) }} viewBox="0 0 1600 1000" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <defs>
        <linearGradient id="vms-hero-field" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#2f33e0"/>
            <stop offset="1" stop-color="#2125c2"/>
        </linearGradient>
    </defs>
    <rect width="1600" height="1000" fill="url(#vms-hero-field)"/>
    <g fill="none" stroke="#fff" stroke-opacity=".08">
        <circle cx="1520" cy="1120" r="260"/>
        <circle cx="1520" cy="1120" r="400"/>
        <circle cx="1520" cy="1120" r="540"/>
        <circle cx="1520" cy="1120" r="680"/>
        <circle cx="1520" cy="1120" r="820"/>
        <circle cx="1520" cy="1120" r="960"/>
        <circle cx="1520" cy="1120" r="1100"/>
        <circle cx="1520" cy="1120" r="1240"/>
        <circle cx="1520" cy="1120" r="1380"/>
        <circle cx="1520" cy="1120" r="1520"/>
        <circle cx="1520" cy="1120" r="1660"/>
    </g>
    <circle class="vms-landing-hero-arc" cx="1520" cy="1120" r="800" fill="none" stroke="#a6d4ee" stroke-opacity=".7" stroke-width="2"/>
</svg>

{{--
  The home hero art: a primary-colour field with rings around the bottom-right corner, and one arc that draws in.
  Fill a positioned parent with it. Its colours and the arc's draw animation are the `vms-landing-hero-*` rules in airside.css.
--}}
<svg {{ $attributes->class(['vms-landing-hero-art']) }} viewBox="0 0 1600 1000" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <defs>
        <linearGradient id="vms-hero-field" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" class="vms-landing-hero-field-start"/>
            <stop offset="1" class="vms-landing-hero-field-end"/>
        </linearGradient>
    </defs>
    <rect width="1600" height="1000" fill="url(#vms-hero-field)"/>
    <g class="vms-landing-hero-rings" fill="none" stroke="white" stroke-opacity=".08">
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
    <circle class="vms-landing-hero-arc" cx="1520" cy="1120" r="800" fill="none" stroke-opacity=".7" stroke-width="2"/>
</svg>

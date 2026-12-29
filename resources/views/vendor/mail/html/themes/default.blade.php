{!! file_get_contents(base_path('vendor/laravel/framework/src/Illuminate/Mail/resources/views/html/themes/default.css')) !!}

a {
color: {{ $accent }};
}

.header {
padding-left: 16px;
padding-right: 16px;
}

/* A table, not flex: Outlook puts logo and name side by side only this way. */
.brand {
margin: 0 auto;
}

/* The top padding matches the gap the name's line height leaves above its letters. */
.brand-logo {
padding-right: 12px;
padding-top: 2px;
vertical-align: top;
}

.brand-name {
line-height: 1.3;
text-align: left;
vertical-align: top;
}

/* White behind the logo, so a dark logo stays visible where a client darkens the mail. */
.logo {
background-color: #ffffff;
border-radius: 4px;
display: block;
height: auto;
max-height: 40px;
max-width: 160px;
margin: 0;
padding: 2px;
width: auto;
}

.inner-body {
border-radius: 8px;
}

.panel {
border-left-color: {{ $accent }};
}

.button-blue,
.button-primary {
background-color: {{ $accent }};
border-color: {{ $accent }};
color: {{ $accentText }};
}

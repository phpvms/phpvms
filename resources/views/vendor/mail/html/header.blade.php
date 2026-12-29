@props(['url'])
<tr>
<td class="header">
@if ($mailLogo)
<table class="brand" align="center" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="brand-logo" valign="top"><img src="{{ $mailLogo }}" class="logo" height="40" alt="{{ $airline }}"></td>
<td class="brand-name" valign="top"><a href="{{ $url }}">{!! $slot !!}</a></td>
</tr>
</table>
@else
<a href="{{ $url }}" style="display: inline-block;">{!! $slot !!}</a>
@endif
</td>
</tr>

@props(['url'])
<tr>
<td @class(['header', 'v2-header'])>
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
<img src="{{ asset('favicons/android-chrome-192x192.png') }}" alt="{{ config('app.name') }}" width="36" height="36" style="vertical-align: middle; margin-right: 8px; border-radius: 8px;">
<span style="vertical-align: middle; color: #173f34; font-size: 20px; font-weight: 800; letter-spacing: -0.02em;">{{ config('app.name') }}</span>
</a>
</td>
</tr>

@props(['url'])
<tr>
<td class="header">
@if (trim($slot) === 'eventify')
<a href="{{ $url }}" style="display: inline-block; font-size: 24px; font-weight: 800; color: #4f46e5; text-decoration: none; font-family: 'Inter', sans-serif;">
Eventify
</a>
@else
<a href="{{ $url }}" style="display: inline-block; font-size: 24px; font-weight: 800; color: #4f46e5; text-decoration: none; font-family: 'Inter', sans-serif;">
Eventify
</a>
@endif
</td>
</tr>

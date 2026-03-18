@props(['url'])
<tr>
<td class="header">
@if (trim($slot) === 'eventify')
<img src="https://eventify.sairam.edu.in/_next/image?url=%2Fassets%2Fimages%2Flogo.png&w=640&q=100" class="logo" alt="eventify Logo">
@else
<a href="{{ $url }}" style="display: inline-block; font-size: 24px; font-weight: 800; color: #4f46e5; text-decoration: none; font-family: 'Inter', sans-serif;">
Eventify
</a>
@endif
</td>
</tr>

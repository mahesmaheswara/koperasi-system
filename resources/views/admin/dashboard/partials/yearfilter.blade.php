<div style="display:flex; justify-content:flex-end; margin-bottom:20px;">
    <label style="margin-right:10px;">Year:</label>
    <select id="yearFilter">
        @for ($y = now()->year; $y >= now()->year - 5; $y--)
            <option value="{{ $y }}">{{ $y }}</option>
        @endfor
    </select>
</div>
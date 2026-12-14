{{-- Which part of the book something is from. forms.js keeps the choices in step with the Contents above. --}}
<label class="field part-pick"><span>{{ $label ?? 'Part' }}</span>
  <select name="{{ $name }}" data-part-select data-selected="{{ $selected }}">
    <option value="">{{ $partWords['whole'] }}</option>
    @foreach ($partRows as $p)
      @if (filled($p['heading'] ?? null))<option value="{{ $p['key'] }}" @selected($selected === $p['key'])>{{ $p['heading'] }}</option>@endif
    @endforeach
  </select></label>

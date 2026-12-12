@props(['name', 'label', 'model', 'type' => 'text', 'required' => false, 'hint' => null, 'rows' => null])
<label class="field">
  <span>{{ $label }} @unless($required)<span class="opt">optional</span>@endunless</span>
  @if ($rows)
    <textarea name="{{ $name }}" rows="{{ $rows }}" @if($required) required @endif {{ $attributes }}>{{ old($name, $model->{$name}) }}</textarea>
  @else
    <input name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $model->{$name}) }}" @if($required) required @endif {{ $attributes }}>
  @endif
  @if ($hint)<small>{{ $hint }}</small>@endif
  @error($name)<span class="err">{{ $message }}</span>@enderror
</label>

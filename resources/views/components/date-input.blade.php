@props(['prefix' => '', 'model', 'label' => 'Date', 'required' => true])
@php($p = $prefix === '' ? '' : $prefix.'_')
<fieldset class="date">
  <legend>{{ $label }} @if(!$required)<span class="opt">optional</span>@endif</legend>
  <label>Year <input name="{{ $p }}year" type="number" min="-3000" max="3000" value="{{ old($p.'year', $model->{$p.'year'}) }}" @if($required) required @endif class="y"></label>
  <label>Month <input name="{{ $p }}month" type="number" min="1" max="12" value="{{ old($p.'month', $model->{$p.'month'}) }}" class="md" placeholder="–"></label>
  <label>Day <input name="{{ $p }}day" type="number" min="1" max="31" value="{{ old($p.'day', $model->{$p.'day'}) }}" class="md" placeholder="–"></label>
  @foreach (['year', 'month', 'day'] as $f)
    @error($p.$f)<p class="err">{{ $message }}</p>@enderror
  @endforeach
</fieldset>

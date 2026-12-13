@props(['prefix' => '', 'model', 'label' => 'Date', 'required' => true, 'circa' => false])
@php($p = $prefix === '' ? '' : $prefix.'_')
<fieldset class="date">
  <legend>{{ $label }} @if(!$required)<span class="opt">optional</span>@endif</legend>
  <label>Year <input name="{{ $p }}year" type="number" min="-3000" max="3000" value="{{ old($p.'year', $model->{$p.'year'}) }}" @if($required) required @endif class="y"></label>
  @php($month = (string) old($p.'month', $model->{$p.'month'}))
  <label>Month
    <select name="{{ $p }}month" class="mon">
      <option value="">–</option>
      @foreach (['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] as $i => $m)
        <option value="{{ $i + 1 }}" @selected($month === (string) ($i + 1))>{{ $m }}</option>
      @endforeach
    </select>
  </label>
  <label>Day <input name="{{ $p }}day" type="number" min="1" max="31" value="{{ old($p.'day', $model->{$p.'day'}) }}" class="md" placeholder="–"></label>
  @if ($circa)
    <label class="circa"><input type="hidden" name="circa" value="0"><input type="checkbox" name="circa" value="1" @checked(old('circa', $model->circa))> Circa <small>not sure of the date: shown as “c. 1613”</small></label>
  @endif
  @foreach (['year', 'month', 'day'] as $f)
    @error($p.$f)<p class="err">{{ $message }}</p>@enderror
  @endforeach
</fieldset>

{{-- Pick a work from this timeline's references (or add one), then the page or number for this entry. --}}
@php
  $sources = $subject->sources()->get();
  $required = $entry::sourceRequired();
  $chosen = old('source_id', $entry->source_id ?? ($sources->isEmpty() ? 'new' : ''));
@endphp
<fieldset class="source-pick">
  <legend>{{ $label ?? 'Source' }} @unless ($required)<span class="opt">optional</span>@endunless</legend>
  <div class="source-row">
    <label class="field"><span>Work</span>
      <select name="source_id" data-source-select>
        @unless ($required)<option value="">— none —</option>@endunless
        @foreach ($sources as $s)<option value="{{ $s->id }}" @selected((string) $chosen === (string) $s->id)>{{ str_replace('*', '', $s->short) }}</option>@endforeach
        <option value="new" @selected($chosen === 'new')>＋ New reference…</option>
      </select>
    </label>
    <label class="field loc"><span>Page</span>
      <input name="source_locator" value="{{ old('source_locator', $entry->source_locator) }}" placeholder="{{ $placeholder ?? 'p. 17' }}"></label>
  </div>
  <div class="source-new" data-source-new @if ($chosen !== 'new') hidden @endif>
    <label class="field"><span>Short form</span>
      <input name="source_short" value="{{ old('source_short') }}" placeholder="Knobloch, *Nova Stereometria*"></label>
    <label class="field"><span>Full citation <span class="opt">optional</span></span>
      <textarea name="source_full" rows="2" placeholder="Knobloch, Eberhard. *Nova Stereometria Doliorum Vinariorum*. Paris: Les Belles Lettres, 2018.">{{ old('source_full') }}</textarea></label>
  </div>
  @error('source_id')<p class="err">{{ $message }}</p>@enderror
  <small>{{ $hint ?? '' }} The work and its full citation are kept once, on the <a href="{{ route('sources.index', $subject) }}">References</a> page; *asterisks* for italics.</small>
</fieldset>

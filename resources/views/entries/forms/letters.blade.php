<x-date-input label="Date" :model="$entry" />
<fieldset class="radios">
  <legend>Direction</legend>
  <label><input type="radio" name="direction" value="sent" @checked(old('direction', $entry->direction) === 'sent')> Sent by {{ $subject->name }}</label>
  <label><input type="radio" name="direction" value="received" @checked(old('direction', $entry->direction) === 'received')> Received by {{ $subject->name }}</label>
  @error('direction')<p class="err">{{ $message }}</p>@enderror
</fieldset>
<x-field name="correspondent" label="Correspondent" :model="$entry" required hint="Who it was to, or from" list="correspondents" autocomplete="off" />
<datalist id="correspondents">@foreach ($suggest['correspondents'] as $c)<option value="{{ $c }}">@endforeach</datalist>
<x-field name="summary" label="Summary" :model="$entry" rows="3" hint="Your own notes on it: private, shown in Edit mode only." />
<x-field name="body" label="Text" :model="$entry" rows="12" hint="The letter itself, in full. Shown in Present mode; a blank line starts a new paragraph." />
<x-field name="body_translation" label="Translation" :model="$entry" rows="8" />
<x-field name="reference" label="Reference" :model="$entry" hint="Edition and letter number, e.g. KGW 17, no. 669" />
<x-field name="url" label="Link" :model="$entry" type="url" />
<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Shown in Present mode, e.g. Invites Bernegger to the wedding. The summary stays private." />
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation: a step of ← → in Present mode</label>
@include('entries.forms._images', ['hint' => 'The letter itself, or a page of an edition.'])

<x-date-input label="Date" :model="$entry" />
<fieldset class="radios">
  <legend>Direction</legend>
  <label><input type="radio" name="direction" value="sent" @checked(old('direction', $entry->direction) === 'sent')> Sent by {{ $subject->name }}</label>
  <label><input type="radio" name="direction" value="received" @checked(old('direction', $entry->direction) === 'received')> Received by {{ $subject->name }}</label>
  @error('direction')<p class="err">{{ $message }}</p>@enderror
</fieldset>
<x-field name="correspondent" label="Correspondent" :model="$entry" required hint="Who it was to, or from" list="correspondents" autocomplete="off" />
<datalist id="correspondents">@foreach ($suggest['correspondents'] as $c)<option value="{{ $c }}">@endforeach</datalist>
<x-field name="summary" label="Summary" :model="$entry" rows="5" />
<x-field name="reference" label="Reference" :model="$entry" hint="Edition and letter number, e.g. KGW 17, no. 669" />
<x-field name="url" label="Link" :model="$entry" type="url" />
@include('entries.forms._images', ['hint' => 'the letter itself, or an edition\'s page. JPEG, PNG or WebP.'])

<x-date-input label="Date it is about" :model="$entry" />
<x-field name="text" label="Quote" :model="$entry" required rows="6" />
<x-field name="source_short" label="Source (short)" :model="$entry" required list="sources-short" autocomplete="off"
  hint="Chicago shortened note, e.g. Knobloch, Nova Stereometria, 18. Pick a source you've used before to fill in the full reference." />
<x-field name="source_full" label="Source (full)" :model="$entry" required rows="3"
  hint="Full bibliography entry, e.g. Knobloch, Eberhard. Nova Stereometria Doliorum Vinariorum. Paris: Les Belles Lettres, 2018." />
<x-field name="note" label="Note" :model="$entry" rows="3" />
<datalist id="sources-short">@foreach ($suggest['sources'] as $short => $full)<option value="{{ $short }}">@endforeach</datalist>
@push('scripts')
<script>
{
  // Short source → its full reference, from quotes already in this timeline. A different page number
  // ("Knobloch, Nova Stereometria, 21.") still finds the book by what comes before the last comma.
  const known = @json($suggest['sources']);
  const stem = s => s.trim().replace(/,\s*[^,]*$/, '');
  const shortEl = document.querySelector('[name=source_short]'), fullEl = document.querySelector('[name=source_full]');
  shortEl.addEventListener('change', () => {
    if (fullEl.value.trim()) return;
    const hit = known[shortEl.value.trim()] ?? Object.entries(known).find(([s]) => stem(s) === stem(shortEl.value))?.[1];
    if (hit) fullEl.value = hit;
  });
}
</script>
@endpush
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation: a step of ← → in Present mode</label>

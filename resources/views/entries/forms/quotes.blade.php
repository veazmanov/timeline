<x-date-input label="Date it is about" :model="$entry" />
<x-field name="text" label="Quote" :model="$entry" required rows="6" />
<x-field name="source_full" label="Source (full)" :model="$entry" required rows="3"
  hint="Full bibliography entry, e.g. Knobloch, Eberhard. Nova Stereometria Doliorum Vinariorum. Paris: Les Belles Lettres, 2018." />
<x-field name="source_short" label="Source (short)" :model="$entry" required
  hint="Chicago shortened note, e.g. Knobloch, Nova Stereometria, 18." />
<x-field name="note" label="Note" :model="$entry" rows="3" />

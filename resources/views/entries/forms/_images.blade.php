{{-- Photos for a letter or publication: existing ones with caption and remove, then new uploads.
     The browser shrinks new photos to at most 2000 px before uploading (see the script), so phone
     photos and scans upload quickly and fit PHP's default upload limit. --}}
<fieldset class="photos">
  <legend>Photos <span class="opt">optional</span></legend>
  @if ($entry->exists && $entry->images->isNotEmpty())
    <div class="photo-list">
      @foreach ($entry->images as $img)
        <div class="photo">
          <img src="{{ $img->url() }}" alt="">
          <input name="captions[{{ $img->id }}]" value="{{ old('captions.'.$img->id, $img->caption) }}" placeholder="Caption" aria-label="Caption">
          <label class="check"><input type="checkbox" name="remove[]" value="{{ $img->id }}"> Remove</label>
        </div>
      @endforeach
    </div>
  @endif
  <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="photo-input" aria-label="Add photos">
  <div class="photo-new"></div>
  <small>Upload as many as you like, all at once or a few at a time: {{ $hint ?? 'title pages, figures, the letter itself. JPEG, PNG or WebP.' }}</small>
  <label class="field links"><span>Or by link <span class="opt">one per line, caption after a space</span></span>
    <textarea name="image_links" rows="3" placeholder="https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp Title page&#10;https://drive.vjbe.net/2026-12-13-kepler-solids.webp The nested solids">{{ old('image_links') }}</textarea>
  </label>
  @error('image_links')<p class="err">{{ $message }}</p>@enderror
  @error('images')<p class="err">{{ $message }}</p>@enderror
  @foreach ($errors->get('images.*') as $messages)<p class="err">{{ $messages[0] }}</p>@endforeach
</fieldset>
@push('scripts')
<script>
{
  // Choosing files again adds to the ones already picked (browsers normally replace them); × drops one.
  const input = document.querySelector('.photo-input'), list = document.querySelector('.photo-new');
  let picked = []; // [{ file, url, caption }]
  const shrink = file => new Promise(done => {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return done(file);
    const img = new Image(), url = URL.createObjectURL(file);
    img.onload = () => {
      const k = Math.min(1, 2000 / Math.max(img.width, img.height));
      if (k === 1 && file.size < 1.5e6) { URL.revokeObjectURL(url); return done(file); }
      const c = Object.assign(document.createElement('canvas'), { width: Math.round(img.width * k), height: Math.round(img.height * k) });
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(url);
      c.toBlob(b => done(b ? new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file), 'image/jpeg', 0.85);
    };
    img.onerror = () => done(file);
    img.src = url;
  });
  const keepCaptions = () => list.querySelectorAll('input').forEach((el, i) => { if (picked[i]) picked[i].caption = el.value; });
  const render = () => {
    const dt = new DataTransfer(); picked.forEach(p => dt.items.add(p.file)); input.files = dt.files;
    list.innerHTML = picked.map((p, i) => `<div class="photo"><img src="${p.url}" alt="">
      <input name="new_captions[${i}]" placeholder="Caption" aria-label="Caption">
      <button type="button" class="link" data-drop="${i}">× Don't add</button></div>`).join('');
    list.querySelectorAll('input').forEach((el, i) => el.value = picked[i].caption || '');
  };
  input.addEventListener('change', async () => {
    keepCaptions();
    const fresh = [...input.files].filter(f => !picked.some(p => p.file === f));
    for (const f of await Promise.all(fresh.map(shrink))) picked.push({ file: f, url: URL.createObjectURL(f), caption: '' });
    render();
  });
  list.addEventListener('click', e => {
    const b = e.target.closest('[data-drop]'); if (!b) return;
    keepCaptions(); picked.splice(+b.dataset.drop, 1); render();
  });
}
</script>
@endpush

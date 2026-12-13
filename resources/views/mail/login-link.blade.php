{{-- Plain-text email: print the link raw. {{ }} would turn & into &amp; and break the signature. --}}
Open this link to sign in to {{ config('app.name') }}:

{!! $url !!}

It works once and expires in {{ $minutes }} minutes. If you didn't ask for it, ignore this email.

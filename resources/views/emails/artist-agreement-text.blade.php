JailaOi for Artists
Your artist agreement is confirmed

Hello {{ $agreement->legal_name }},

We have recorded your acceptance of the Artist Streaming Agreement. Your agreement and acceptance certificate are attached as a PDF.

Artist: {{ $agreement->artist_name }}
Accepted by: {{ $agreement->legal_name }}
Accepted: {{ $agreement->accepted_at->copy()->utc()->format('d M Y, H:i:s') }} UTC
Version: {{ $agreement->terms_version }}
Reference: {{ $agreement->reference }}

You retain copyright. The attached agreement records the permission you grant JailaOi for your authorised current catalogue and future submissions. You do not need to sign again for every track.

View or download your agreement in your artist account:
{{ url('/user/artist-agreement') }}

Artist approval, email verification and monetisation eligibility follow the separate artist programme requirements.

If you did not accept this agreement, contact JailaOi and quote your reference:
{{ url('/content-rights') }}

The JailaOi Artist Team
This is an automatic agreement confirmation, not a marketing email.

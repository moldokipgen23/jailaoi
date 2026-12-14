@php($streamingAgreement = \App\Services\ArtistStreamingAgreement::current((int) (User_Data()['id'] ?? 0)))
<section class="card p-3 my-3"><h3 style="font-size:18px">Artist Streaming Agreement</h3>
@if($streamingAgreement)<p>Your uploads are covered by agreement {{ $streamingAgreement->reference }}, accepted {{ $streamingAgreement->accepted_at->format('d M Y') }}. No separate signature is needed for this track.</p><a href="{{ route('user.agreement.index') }}">View agreement and download certificate</a>
@else<p>Please <a href="{{ route('user.agreement.index') }}">accept your Artist Streaming Agreement once</a> before uploading.</p>@endif
</section><script>function jlCheckContentRights(){return {{ $streamingAgreement ? 'true' : 'false' }};}</script>

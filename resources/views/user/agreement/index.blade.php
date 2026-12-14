@extends('user.layout.page-app')
@section('page_title','Artist Streaming Agreement')
@section('tab_title','Artist Streaming Agreement')
@section('content')
@include('user.layout.sidebar')
<div class="right-content"><div class="body-content" style="max-width:900px;padding:24px">
<h1>Artist Streaming Agreement</h1>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if($agreement)<section class="card p-4"><h2>Your agreement is active</h2><p>{{ $agreement->legal_name }}<br>Reference: {{ $agreement->reference }}<br>Accepted: {{ $agreement->accepted_at->format('d M Y H:i:s') }} UTC</p><p><strong>Email copy:</strong> @if($agreement->email_sent_at) Sent to your registered email on {{ $agreement->email_sent_at->format('d M Y H:i') }} UTC. Please also check spam/junk.
@elseif($agreement->email_status === 'no_email') No registered email is available. Your PDF is ready to download below.
@elseif($agreement->email_status === 'failed') Email could not be delivered after repeated attempts. Your PDF remains available below.
@elseif($agreement->email_status === 'legacy_unknown') Your certificate remains available to download; an earlier email delivery was not tracked.
@else Your email copy is pending. Delivery will retry automatically if needed. Your PDF is available now.
@endif</p><p>This covers your authorised current catalogue and future uploads. You do not need to sign for every track.</p><a class="btn btn-primary" href="{{ route('user.agreement.certificate',$agreement->id) }}">Download agreement and certificate</a><a class="btn" href="{{ route('user.music.create') }}">Upload music</a><details class="mt-3"><summary>Read accepted wording</summary><p style="white-space:pre-line">{{ $agreement->terms_text }}</p></details></section>
@else<p>Before your next upload, please accept this agreement once. Existing acceptance is not assumed or backdated. This does not change ownership of your music.</p><form method="post" action="{{ route('user.agreement.accept') }}">@csrf @include('user.agreement.fields')<button class="btn btn-primary">Accept agreement and create my certificate</button></form>@endif
</div></div>@endsection

@extends('admin.layout.page-app')
@section('page_title', 'Copyright and artist permissions')
@section('tab_title', 'Copyright and artist permissions')
@section('content')
@include('admin.layout.sidebar')
<div class="right-content">@include('admin.layout.header')<div class="body-content">
<h1>Copyright and artist permissions</h1><a href="{{ route('content.rights') }}" target="_blank" rel="noopener">Public upload terms and complaint form</a>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<h2 class="mt-4">Copyright complaints</h2>
@forelse($complaints as $c)<section class="card p-3 my-3"><h3>Complaint #{{ $c->id }} · {{ $c->status }}</h3><p>{{ $c->name }} · {{ $c->email }} · {{ $c->created_at }}</p><p style="white-space:pre-wrap">{{ $c->content_reference }}</p><p style="white-space:pre-wrap">{{ $c->ownership_details }}</p>
<form method="post" action="{{ route('admin.copyright.review',$c->id) }}">@csrf
<select name="status" aria-label="Review status">@foreach(['pending','investigating','resolved','rejected'] as $status)<option @selected($c->status===$status)>{{ $status }}</option>@endforeach</select>
<textarea name="review_note" class="form-control my-2" placeholder="Investigation and action taken" required minlength="5" maxlength="4000">{{ $c->review_note }}</textarea><button class="btn btn-primary">Save review</button></form></section>
@empty<p>No copyright complaints recorded.</p>@endforelse {{ $complaints->links() }}
<h2 class="mt-4">Artist Streaming Agreements</h2>
@forelse($agreements as $agreement)<section class="card p-3 my-2"><p>{{ $agreement->legal_name }} · Account #{{ $agreement->user_id }} · {{ $agreement->accepted_at->format('d M Y H:i:s') }} UTC</p><p>Email: {{ $agreement->email_status }} · Attempts: {{ $agreement->email_attempts }} @if($agreement->email_sent_at) · SMTP accepted: {{ $agreement->email_sent_at->format('d M Y H:i:s') }} UTC @endif</p><p>Reference: {{ $agreement->reference }} · Catalogue snapshot: {{ count($agreement->catalogue_snapshot) }} entries</p><a href="{{ route('admin.copyright.artist-agreement',$agreement->id) }}">Download accepted agreement and certificate</a></section>@empty<p>No artist has accepted the account agreement yet.</p>@endforelse {{ $agreements->links() }}
<h2 class="mt-4">Recorded track permissions</h2><p>Declarations are evidence of acceptance, not independent verification of rights. No permissions were backfilled for existing tracks.</p>
@forelse($consents as $c)<details class="card p-3 my-2"><summary>Track #{{ $c->content_id }} · {{ $c->legal_name }} · {{ $c->accepted_at }}</summary><p>Account #{{ $c->user_id }} · Terms {{ $c->terms_version }} · Downloads: {{ $c->downloads_authorized ? 'authorised' : 'not authorised' }}</p><p>{{ $c->terms_text }}</p><p><a href="{{ route('admin.copyright.evidence',$c->id) }}">Download this permission record</a></p><p>Terms hash: {{ $c->terms_sha256 }}<br>Track snapshot hash: {{ $c->content_sha256 }}</p></details>
@empty<p>No upload references recorded yet. Each future upload will reference its artist agreement.</p>@endforelse {{ $consents->links() }}
</div></div>@endsection

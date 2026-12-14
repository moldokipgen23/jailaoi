<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>JailaOi artist upload terms and copyright policy</title>
<style>body{font:16px/1.6 system-ui;background:#0f0e1a;color:#f4f1e8;margin:0}main{max-width:820px;margin:auto;padding:32px 20px}a{color:#5bc0be}input,textarea{display:block;width:100%;box-sizing:border-box;padding:12px;border:1px solid #777;border-radius:8px;margin:8px 0 20px}button{padding:14px 24px;border:0;border-radius:8px;background:#2ecc71;color:#111;font:inherit}input[type=checkbox]{display:inline;width:auto}section{padding:20px;background:#1b1929;border-radius:12px;margin:20px 0}</style></head><body><main>
<h1>Artist upload terms and copyright policy</h1><p>Version {{ \App\Services\ContentRights::VERSION }}</p>
<p>JailaOi allows artists to submit their own music through an artist account. An account or upload is not proof of ownership. Each new or edited track requires an explicit declaration by its uploader.</p>
<section><h2>Permission for each track</h2><p>{{ \App\Services\ContentRights::TERMS }}</p></section>
<h2>Existing catalogue</h2><p>These terms do not retrospectively establish permission for older or migrated uploads. Rights holders may be asked to confirm authority for those tracks and provide supporting documents. A recorded declaration is not independent verification of ownership.</p>
<h2>Copyright complaints and removal</h2><p>If you own or represent rights in material on JailaOi, identify the track or content link and explain your rights below. Do not include passwords, financial documents or identity documents. JailaOi can investigate, contact the uploader, request supporting evidence, restrict or remove disputed material, and suspend repeat infringers. A report does not automatically establish infringement or remove content.</p>
@if(session('copyright_received'))<p role="status">{{ session('copyright_received') }}</p>@endif
@if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<section><h2>Report a copyright concern</h2><form method="post" action="{{ route('content.rights.complain') }}">@csrf
<label>Your name<input name="name" maxlength="150" required value="{{ old('name') }}"></label>
<label>Contact email<input type="email" name="email" maxlength="254" required value="{{ old('email') }}"></label>
<label>Track title, artist and content link<textarea name="content_reference" maxlength="3000" required>{{ old('content_reference') }}</textarea></label>
<label>Describe the work you own or represent and the alleged unauthorised use<textarea name="ownership_details" minlength="20" maxlength="8000" required>{{ old('ownership_details') }}</textarea></label>
<label><input type="checkbox" name="good_faith" value="1" required> I believe in good faith that this use is unauthorised, and the information I am providing is accurate.</label><p>Your contact details and complaint will be stored privately for investigation by JailaOi administrators.</p><button>Submit copyright complaint</button>
</form></section></main></body></html>

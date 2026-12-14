<section style="margin:20px 0;padding:18px;border:1px solid #b8c9c0;border-radius:12px">
<h3 style="font-size:18px">Artist Streaming Agreement</h3>
<p>One agreement covers your authorised current catalogue and future uploads. You retain copyright and permit JailaOi to stream, monetise and offer in-app offline access to your submissions.</p>
@if(empty($registrationAgreement))<label for="agreement_name">Full legal or authorised representative name</label><input id="agreement_name" class="form-control" name="agreement_name" required minlength="2" maxlength="150" value="{{ old('agreement_name') }}">@endif
<input type="hidden" name="agreement_version" value="{{ \App\Services\ArtistStreamingAgreement::VERSION }}">
<details style="margin:12px 0"><summary>Read the complete agreement</summary><p style="white-space:pre-line">{{ \App\Services\ArtistStreamingAgreement::TERMS }}</p></details>
<label style="display:flex;align-items:flex-start;gap:10px"><input type="checkbox" name="agreement_accepted" value="1" required style="width:auto;margin-top:6px"><span>I have read and accept the Artist Streaming Agreement. I own or control the necessary rights and authorise JailaOi to stream, monetise and provide offline access to my authorised current and future submissions.</span></label>
<p style="font-size:12px">Your name, agreement version and acceptance time are recorded. Your acceptance certificate will be available in your artist account; a copy may be sent to your registered email. <a href="{{ route('content.rights') }}" target="_blank" rel="noopener">Copyright policy</a></p></section>

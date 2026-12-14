<section class="card p-3 my-3" aria-label="Content rights declaration">
 <h3 style="font-size:18px">Permission to publish this track</h3>
 <p>You keep ownership. Please read the <a href="{{ route('content.rights') }}" target="_blank" rel="noopener">artist upload terms and copyright policy</a>.</p>
 <label for="rights_name">Your full legal name or authorised representative name</label>
 <input id="rights_name" name="rights_name" class="form-control" maxlength="150" required autocomplete="name" value="{{ old('rights_name') }}">
 <input type="hidden" name="rights_version" value="{{ \App\Services\ContentRights::VERSION }}">
 <details class="my-2"><summary>Read the permission you are giving</summary><p>{{ \App\Services\ContentRights::TERMS }}</p></details>
 <label class="d-block my-2"><input type="checkbox" name="rights_accepted" value="1" required> I have read and accept this declaration for this track, and have the necessary rights to authorise worldwide streaming, including paid subscription access.</label>
 <label class="d-block my-2"><input type="checkbox" name="download_rights_accepted" value="1"> If downloads are enabled, I also authorise JailaOi to provide offline downloads of this track.</label>
 <small>Acceptance is recorded with your account, track details, terms version and time. Existing tracks do not receive permission automatically.</small>
</section>
<script>
function jlCheckContentRights() {
 const name = document.querySelector('[name="rights_name"]');
 const accepted = document.querySelector('[name="rights_accepted"]');
 const downloads = document.querySelector('[name="is_download"]:checked');
 const permission = document.querySelector('[name="download_rights_accepted"]');
 if (!name.value.trim() || name.value.trim().length < 2) { toastr.warning('Enter your legal or authorised representative name.'); name.focus(); return false; }
 if (!accepted.checked) { toastr.warning('Please read and accept the track permission declaration.'); accepted.focus(); return false; }
 if (downloads && downloads.value === '1' && !permission.checked) { toastr.warning('Authorise offline downloads or turn downloads off.'); permission.focus(); return false; }
 return true;
}
</script>

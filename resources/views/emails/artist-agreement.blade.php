<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Your JailaOi artist agreement</title></head>
<body style="margin:0;padding:0;background-color:#f1f4f5;font-family:Arial,Helvetica,sans-serif;color:#242337;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">Your agreement has been recorded. Your PDF agreement and acceptance certificate are attached.</div>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f4f5;"><tr><td align="center" style="padding:32px 12px;">
<table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #e0e6e8;border-radius:12px;">
<tr><td style="padding:28px 32px;background-color:#0f0e1a;border-bottom:4px solid #2ecc71;">
<div style="font-size:29px;line-height:36px;font-weight:bold;color:#ffffff;">JailaOi<span style="color:#2ecc71;">.</span></div>
<div style="font-size:12px;letter-spacing:2px;color:#b6c5d0;margin-top:5px;">FOR ARTISTS</div></td></tr>
<tr><td style="padding:32px 32px 12px;">
<h1 style="margin:0 0 20px;font-size:25px;line-height:34px;color:#171627;">Your artist agreement is confirmed</h1>
<p style="font-size:16px;line-height:26px;margin:0 0 16px;">Hello {{ $agreement->legal_name }},</p>
<p style="font-size:15px;line-height:25px;margin:0 0 20px;">Thank you for choosing JailaOi. We have recorded your acceptance of the Artist Streaming Agreement. Your <strong>agreement and acceptance certificate are attached as a PDF</strong> for your records.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f8f6;border-left:3px solid #2ecc71;"><tr><td style="padding:20px;font-size:14px;line-height:23px;word-break:break-word;">
<strong style="color:#236d48;">AGREEMENT DETAILS</strong><br>
Artist name: {{ $agreement->artist_name }}<br>
Accepted by: {{ $agreement->legal_name }}<br>
Accepted: {{ $agreement->accepted_at->copy()->utc()->format('d M Y, H:i:s') }} UTC<br>
Version: {{ $agreement->terms_version }}<br>
Reference: <span style="font-size:12px;">{{ $agreement->reference }}</span>
</td></tr></table>
<p style="font-size:15px;line-height:25px;margin:24px 0;">You retain copyright in your work. The agreement records the permission you grant JailaOi to use your authorised current catalogue and future submissions as described in the attached terms. <strong>You do not need to sign again for each track.</strong></p>
<table role="presentation" cellspacing="0" cellpadding="0"><tr><td style="background-color:#2ecc71;border-radius:7px;"><a href="{{ url('/user/artist-agreement') }}" style="display:inline-block;padding:15px 22px;color:#0f0e1a;text-decoration:none;font-size:15px;font-weight:bold;">View my agreement &amp; certificate</a></td></tr></table>
<p style="font-size:13px;line-height:22px;color:#646c7a;margin:18px 0 24px;">Sign in to your artist account to download another copy at any time. Artist approval, email verification and monetisation eligibility follow the separate artist programme requirements.</p>
<p style="font-size:15px;line-height:25px;margin:0 0 20px;">Thank you,<br><strong>The JailaOi Artist Team</strong></p>
</td></tr>
<tr><td style="padding:22px 32px;background-color:#f8fafb;border-top:1px solid #e4e9ed;font-size:12px;line-height:20px;color:#68717e;">
<p style="margin:0 0 8px;">This is an automatic confirmation of your agreement acceptance, not a marketing email.</p>
<p style="margin:0;">If you did not accept this agreement, contact JailaOi through the <a href="{{ url('/content-rights') }}" style="color:#2476a9;">copyright and support form</a> and quote your agreement reference.</p>
</td></tr></table>
</td></tr></table></body></html>

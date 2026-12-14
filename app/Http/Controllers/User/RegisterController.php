<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ArtistRequest;
use App\Models\Common;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    public function index()
    {
        return view('user.register.index');
    }

    public function store(Request $request)
    {
        try {
            $request->merge(['agreement_name'=>$request->full_name]);
            $validator = Validator::make($request->all(), [
                'full_name' => 'required|string|max:100',
                'artist_name' => 'required|string|max:100',
                ...\App\Services\ArtistStreamingAgreement::rules(),
                'email' => 'required|email|unique:tbl_user,email',
                'mobile_number' => 'nullable|string|max:20',
                'country_code' => 'nullable|string|max:6',
                'password' => 'required|string|min:6|confirmed',
                'bio' => 'required|string|min:20|max:2000',
                'artist_types' => 'required|array|min:1',
                'artist_types.*' => 'in:music,podcast',
            ], [
                'artist_types.required' => 'Please select at least one content type (Music or Podcast).',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 400,
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $created = \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $user = User::create([
                'full_name' => $request->full_name,
                'email' => $request->email,
                'mobile_number' => $request->mobile_number ?? '',
                'country_code' => $request->country_code ?? '',
                'password' => Hash::make($request->password),
                'role' => 'user',
                'status' => 1,
                'type' => 1,
                'bio' => $request->bio,
            ]);

            ArtistRequest::create([
                'user_id' => $user->id,
                'artist_name' => $request->artist_name,
                'bio' => $request->bio,
                'artist_types' => implode(',', $request->artist_types),
                'status' => 'pending',
            ]);

                return ['user'=>$user,'agreement'=>\App\Services\ArtistStreamingAgreement::accept($user,$request->all())];
            });
            $user = $created['user'];
            \App\Services\ArtistAgreementCertificate::email($created['agreement']);

            // Send verification email
            try {
                $this->common = new Common;
                $this->common->SetSmtpConfig();
                $verifyUrl = URL::temporarySignedRoute(
                    'user.verify.email',
                    now()->addHours(24),
                    ['user' => $user->id]
                );
                Mail::to($user->email)->send(
                    new \App\Mail\VerifyEmail($user->full_name ?? 'there', $verifyUrl)
                );
            } catch (Exception $e) {
                Log::error('Verification email failed: ' . $e->getMessage());
            }

            return response()->json([
                'status' => 200,
                'success' => 'Application submitted. Please check your email to verify your account.',
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => 400, 'errors' => $e->getMessage()]);
        }
    }
}

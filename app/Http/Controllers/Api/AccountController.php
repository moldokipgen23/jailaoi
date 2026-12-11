<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountDeletion;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function destroy(Request $request, AccountDeletion $deletion)
    {
        $request->validate(['confirmation' => 'required|in:DELETE']);
        $deletion->delete($request->user());
        return response()->json(['status' => 200, 'message' => 'Your account has been permanently deleted.']);
    }
}

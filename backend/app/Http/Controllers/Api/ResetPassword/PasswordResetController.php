<?php

namespace App\Http\Controllers\Api\ResetPassword;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\PasswordResetMail;

class PasswordResetController extends Controller
{
    public function findWorkspaces(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $workspaces = User::where('email', $request->email)
            ->with('workspace:id,name')
            ->get(['id','workspace_id']);

        if ($workspaces->isEmpty()) {
            return response()->json([
                'message' => 'Si el correo pertenece a una cuenta, te mostraremos los espacios de trabajo.'
            ]);
        }

        return response()->json([
            'workspaces' => $workspaces->map(function ($u) {
                return [
                    'workspace_id' => $u->workspace_id,
                    'workspace_name' => $u->workspace->name
                ];
            })
        ]);
    }


    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'workspace_id' => 'required|exists:workspaces,id'
        ]);

        $user = User::where('email', $request->email)
            ->where('workspace_id', $request->workspace_id)
            ->first();

        $genericResponse = [
            'message' => 'EMAIL_SENT_GENERIC'
        ];

        if (!$user) {
            return response()->json($genericResponse);
        }

        $token = Str::random(60);

        DB::table('password_reset_tokens')->updateOrInsert(
            [
                'email' => $user->email,
                'workspace_id' => $user->workspace_id
            ],
            [
                'token' => Hash::make($token),
                'created_at' => now()
            ]
        );
        $emailEncoded = base64_encode($user->email);
        $workspaceEncoded = base64_encode($user->workspace_id);
        $resetUrl = config('app.frontend_url')
        . "/reset-password?token={$token}&email={$emailEncoded}&workspace={$workspaceEncoded}";

       Mail::to($user->email)->send(new PasswordResetMail($user, $resetUrl, $token));

        return response()->json($genericResponse);
    }



    public function reset(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'workspace_id' => 'required',
            'token' => 'required',
            'password' => 'required|confirmed|min:8'
        ]);
        $emailDecode = base64_decode($request->email);
        $Workspace_idDecode = base64_decode($request->workspace_id);
        $record = DB::table('password_reset_tokens')
            ->where('email', $emailDecode)
            ->where('workspace_id', $Workspace_idDecode)
            ->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return response()->json(['message' => 'token_not_found'], 422);
        }

        User::where('email', $emailDecode)
            ->where('workspace_id', $Workspace_idDecode)
            ->update([
                'password' => Hash::make($request->password)
            ]);

        DB::table('password_reset_tokens')
            ->where('email', $emailDecode)
            ->where('workspace_id', $Workspace_idDecode)
            ->delete();

        return response()->json(['message' => 'password_reset_success']);
    }
    public function validateToken(Request $request)
{
    $request->validate([
        'email' => 'required',
        'workspace_id' => 'required',
        'token' => 'required',
    ]);

    $email = base64_decode($request->email);
    $workspaceId = base64_decode($request->workspace_id);

    $record = DB::table('password_reset_tokens')
        ->where('email', $email)
        ->where('workspace_id', $workspaceId)
        ->first();

    if (!$record) {
        return response()->json(['valid' => false, 'message' => 'token_not_found']);
    }

    if (!Hash::check($request->token, $record->token)) {
        return response()->json(['valid' => false, 'message' => 'token_invalid']);
    }

    $created = \Carbon\Carbon::parse($record->created_at);
    if ($created->diffInMinutes(now()) > 10) {
        return response()->json(['valid' => false, 'message' => 'token_expired']);
    }

    return response()->json(['valid' => true]);
}

}

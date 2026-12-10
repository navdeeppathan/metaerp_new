<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class WebProfileController extends Controller
{
    public function index(TotpService $totp)
    {
        $user = Auth::user();

        if (empty($user->secret)) {
            $user->secret = $totp->generateSecret();
            $user->save();
        }

        $qrUrl = $totp->generateQRUrl($user);
        $signatureDataUri = $this->resolveSignatureDataUri($user);

        return view('profile.index', compact('user', 'qrUrl', 'signatureDataUri'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'displayName' => 'nullable|string|max:255',
            'occupation' => 'nullable|string',
        ]);

        if (array_key_exists('displayName', $validated)) {
            $validated['display_name'] = $validated['displayName'];
            unset($validated['displayName']);
        }

        $user->update($validated);
        return back()->with('success', 'Profile updated successfully');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:5|confirmed',
        ], [
            'password.required' => 'You must enter a password',
            'password.min' => 'The password must be at least 5 characters',
            'password.confirmed' => 'Passwords must match',
        ]);

        $user = Auth::user();
        $user->password = Hash::make($validated['password']);
        $user->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'User data have been saved',
                'redirect' => route('home'),
            ]);
        }

        return redirect()->route('home')->with('success', 'User data have been saved');
    }

    public function toggle2fa(Request $request, TotpService $totp)
    {
        $user = Auth::user();
        $action = $request->input('action');
        $code = trim((string) $request->input('code', ''));

        if ($action === 'disable') {
            $user->enable2fa = false;
            $user->save();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'enable2fa' => false,
                    'message' => 'Two-factor authentication has been disabled.',
                ]);
            }

            return back()->with('info', 'Two-factor authentication has been disabled.');
        }

        if (empty($user->secret)) {
            $user->secret = $totp->generateSecret();
            $user->save();
        }

        if (!$totp->validate($user, $code)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid code, try again.',
                ], 422);
            }

            return back()->withErrors(['code' => 'Invalid code, try again.'])->withInput();
        }

        $user->enable2fa = true;
        $user->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'enable2fa' => true,
                'message' => 'User two-factor authentication has been enabled',
            ]);
        }

        return back()->with('success', 'User two-factor authentication has been enabled');
    }

    public function uploadSignature(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpeg,jpg,png|max:5120',
        ], [
            'file.mimes' => 'Only JPEG and PNG files are allowed for signatures',
        ]);

        $user = Auth::user();
        $file = $request->file('file');
        $b64 = base64_encode(file_get_contents($file->getRealPath()));

        $archive = Archive::create([
            'content' => $b64,
        ]);

        $user->signature_file = $b64;
        $user->signature_file_name = $file->getClientOriginalName();
        $user->archive_signature_id = $archive->id;
        $user->save();

        $mime = $file->getMimeType() ?: $this->detectImageMime($b64);
        $dataUri = 'data:' . $mime . ';base64,' . $b64;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Signature have been uploaded',
                'dataUri' => $dataUri,
            ]);
        }

        return back()->with('success', 'Signature have been uploaded');
    }

    private function resolveSignatureDataUri($user): ?string
    {
        $b64 = $user->signature_file;

        if (empty($b64) && !empty($user->archive_signature_id)) {
            $archive = Archive::find($user->archive_signature_id);
            if ($archive && !empty($archive->content)) {
                $b64 = $archive->content;
            }
        }

        if (empty($b64)) {
            return null;
        }

        if (str_starts_with($b64, 'data:')) {
            return $b64;
        }

        return 'data:' . $this->detectImageMime($b64) . ';base64,' . $b64;
    }

    private function detectImageMime(string $b64): string
    {
        if (str_starts_with($b64, 'iVBOR')) {
            return 'image/png';
        }
        if (str_starts_with($b64, 'R0lG')) {
            return 'image/gif';
        }
        return 'image/jpeg';
    }

    public function updateShortcuts(Request $request)
    {
        $userId = Auth::id();
        $shortcuts = array_values(array_unique(array_filter(array_map('strval', (array) $request->input('shortcuts', [])))));

        $path = storage_path('app/user_shortcuts.json');
        $all = [];
        if (file_exists($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                $all = $decoded;
            }
        }
        $all[(string) $userId] = $shortcuts;
        file_put_contents($path, json_encode($all, JSON_PRETTY_PRINT));

        return response()->json([
            'success' => true,
            'message' => 'User data saved with api',
            'shortcuts' => $shortcuts,
        ]);
    }
}

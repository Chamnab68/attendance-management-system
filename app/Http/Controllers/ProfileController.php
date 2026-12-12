<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $user = $request->user();
        $old = $user->profile_photo;
        $path = $request->file('photo')->store('profile-photos', 'public');

        $user->update(['profile_photo' => $path]);

        if ($old) {
            Storage::disk('public')->delete($old);
        }
        AuditLog::record('profile_photo_updated', $user->email);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'បានកែប្រែរូបប្រូហ្វាល់',
                'user' => $user->fresh(),
            ]);
        }

        return back()->with('ok', __('បានកែប្រែរូបប្រូហ្វាល់'));
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
            $user->update(['profile_photo' => null]);
            AuditLog::record('profile_photo_removed', $user->email);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'បានលុបរូបប្រូហ្វាល់', 'user' => $user->fresh()]);
        }

        return back()->with('ok', __('បានលុបរូបប្រូហ្វាល់'));
    }
}

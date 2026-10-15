<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Industry;
use App\Models\Insight;
use App\Models\Office;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function index()
    {
        $stats = [
            'users' => User::count(),
            'pages' => Page::count(),
            'blogs' => Post::count(),
            'events' => Event::count(),
            'careers' => Career::count(),
            'contacts' => Contact::count(),
            'services' => Service::count(),
            'industries' => Industry::count(),
            'offices' => Office::count(),
            'insights' => Insight::count(),
        ];

        $recentContacts = Contact::latest()->take(5)->get();
        $recentBlogs = Post::latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentContacts', 'recentBlogs'));
    }

    public function showChangeEmail()
    {
        return view('admin.change-email');
    }

    public function changeEmail(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'The provided password does not match your records.',
        ]);

        $user->update([
            'email' => $validated['email'],
        ]);

        return back()->with('success', 'Your email address has been updated successfully.');
    }

    public function showChangePassword()
    {
        return view('admin.change-password');
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'The provided current password does not match your records.',
            'password.different' => 'The new password must be different from your current password.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Your password has been changed successfully.');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PublicPagesController extends Controller
{
    public function home()
    {
        return view('public.home');
    }

    public function about()
    {
        return view('public.about');
    }

    public function contact()
    {
        return view('public.contact');
    }

    public function sendContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'topic' => 'required|string|max:120',
            'message' => 'required|string|max:2000',
        ]);

        $body = implode(PHP_EOL, [
            'Name: '.$validated['name'],
            'Email: '.$validated['email'],
            'Topic: '.$validated['topic'],
            '',
            $validated['message'],
        ]);

        Mail::raw($body, function ($mail) use ($validated) {
            $mail->to(config('services.clean_kampala.contact_email'))
                ->replyTo($validated['email'], $validated['name'])
                ->subject('CleanKampala website contact');
        });

        return redirect()->route('contact')->with('success', 'Thanks for getting in touch. Your message has been sent.');
    }
}

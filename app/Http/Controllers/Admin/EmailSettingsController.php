<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, EmailSetting, NewsletterSubscriber};
use App\Services\ConfiguredEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Mail};
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmailSettingsController extends Controller
{
    public function edit()
    {
        $settings = ConfiguredEmail::settings();
        $hasPassword = filled($settings['password'] ?? null);
        unset($settings['password']);
        return view('admin.email.settings', ['settings' => $settings, 'hasPassword' => $hasPassword,
            'subscribers' => NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count(),
            'pending' => DB::table('newsletter_deliveries')->whereNull('sent_at')->count()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'enabled' => 'required|boolean', 'newsletter_enabled' => 'required|boolean',
            'host' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9.-]+$/'],
            'port' => 'required|integer|between:1,65535', 'scheme' => ['required', Rule::in(['smtp', 'smtps'])],
            'username' => 'nullable|string|max:255', 'smtp_password' => 'nullable|string|max:4096',
            'from_address' => 'required|email|max:255', 'from_name' => 'required|string|max:100',
        ]);
        DB::transaction(function () use ($request, $data) {
            $record = EmailSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            $data['password'] = filled($data['smtp_password'] ?? null) ? $data['smtp_password'] : ($record->configuration['password'] ?? null);
            unset($data['smtp_password']);
            $data['enabled'] = $request->boolean('enabled'); $data['newsletter_enabled'] = $request->boolean('newsletter_enabled');
            if ($data['newsletter_enabled'] && !$data['enabled']) throw ValidationException::withMessages(['newsletter_enabled' => 'Enable the SMTP sender before enabling new-product newsletters.']);
            $record->configuration = $data; $record->save();
            ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'updated', 'model_type' => EmailSetting::class,
                'model_id' => 1, 'description' => 'Updated OTP sender and newsletter settings.', 'ip_address' => $request->ip()]);
        });
        return redirect()->route('admin.email.edit')->with('success', 'Email settings saved. Blank passwords preserve the saved credential.');
    }

    public function test(Request $request)
    {
        abort_unless(ConfiguredEmail::settings(), 422, 'Save the email server settings first.');
        try {
            ConfiguredEmail::run(fn () => Mail::raw('This message tests your PSS SMTP configuration. Receiving it confirms delivery to this mailbox. This is not a sign-in code.',
                fn ($message) => $message->to($request->user()->email)->subject('PSS email configuration test')), true);
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $error) {
            throw ValidationException::withMessages(['email' => 'The SMTP test failed. Check the host, port, credentials and sender permissions.']);
        }
        return back()->with('success', 'Test email accepted by the mail server. Check your inbox before enabling OTP delivery.');
    }
}

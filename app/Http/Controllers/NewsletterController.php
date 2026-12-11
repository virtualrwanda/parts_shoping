<?php
namespace App\Http\Controllers;

use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use App\Services\ConfiguredEmail;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Mail, URL};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        $settings = ConfiguredEmail::settings();
        if (!($settings['enabled'] ?? false) || !($settings['newsletter_enabled'] ?? false)) {
            throw ValidationException::withMessages(['newsletter' => 'Newsletter signup is not available yet. Please try again later.']);
        }
        $data = $request->validate(['newsletter_email' => 'required|email|max:255', 'newsletter_consent' => 'accepted']);
        $email = Str::lower(trim($data['newsletter_email']));
        $subscriber = NewsletterSubscriber::firstOrCreate(['email' => $email], ['token' => Str::random(64)]);
        if (!$subscriber->confirmed_at || $subscriber->unsubscribed_at) {
            $url = Seo::url(URL::temporarySignedRoute('newsletter.confirm', now()->addHours(48),
                ['subscriber' => $subscriber->id, 'token' => $subscriber->token], false));
            try { Mail::to($email)->send(new NewsletterConfirmation($url)); }
            catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $error) {
                throw ValidationException::withMessages(['newsletter' => 'We could not send your confirmation. Please try again later.']);
            }
        }
        return back()->with('success', 'If confirmation is needed, we have sent a link to your email. Confirm it to receive new-product updates.');
    }

    private function validateToken(Request $request, NewsletterSubscriber $subscriber): void
    {
        abort_unless(is_string($request->query('token')) && hash_equals($subscriber->token, $request->query('token')), 403);
    }

    public function confirmation(Request $request, NewsletterSubscriber $subscriber)
    {
        $this->validateToken($request, $subscriber);
        return view('shop.newsletter', ['action' => 'confirm', 'actionUrl' => $request->fullUrl()]);
    }

    public function confirm(Request $request, NewsletterSubscriber $subscriber)
    {
        $this->validateToken($request, $subscriber);
        $subscriber->forceFill(['confirmed_at' => now(), 'unsubscribed_at' => null])->save();
        return redirect()->route('shop.home')->with('success', 'Your newsletter subscription is confirmed.');
    }

    public function unsubscribePage(Request $request, NewsletterSubscriber $subscriber)
    {
        $this->validateToken($request, $subscriber);
        return view('shop.newsletter', ['action' => 'unsubscribe', 'actionUrl' => $request->fullUrl()]);
    }

    public function unsubscribe(Request $request, NewsletterSubscriber $subscriber)
    {
        $this->validateToken($request, $subscriber);
        $subscriber->forceFill(['unsubscribed_at' => now(), 'token' => Str::random(64)])->save();
        return redirect()->route('shop.home')->with('success', 'You have unsubscribed from product newsletters.');
    }
}

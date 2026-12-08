<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ChatBotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Meta (Messenger + WhatsApp Cloud API) webhook — যাচাই ও আসা মেসেজ বটে পাঠানো */
class ChatWebhookController extends Controller
{
    /** Meta অ্যাপ ড্যাশবোর্ডে webhook সেভ করার সময় একবার আসে */
    public function verify(Request $request)
    {
        $token = (string) Setting::get('bot_verify_token');

        if ($token !== '' && $request->query('hub_mode') === 'subscribe' && hash_equals($token, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function messenger(Request $request)
    {
        if (! $this->signatureOk($request)) {
            return response('Invalid signature', 403);
        }

        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['messaging'] ?? []) as $event) {
                $text = $event['message']['text'] ?? null;
                $psid = $event['sender']['id'] ?? null;

                // নিজের পাঠানো (echo) মেসেজ, ডেলিভারি/রিড রিসিপ্ট ও টেক্সটহীন মেসেজ বাদ
                if (! $text || ! $psid || ! empty($event['message']['is_echo']) || $this->seen($event['message']['mid'] ?? null)) {
                    continue;
                }

                dispatch(fn () => ChatBotService::handle('messenger', (string) $psid, (string) $text))->afterResponse();
            }
        }

        return response('EVENT_RECEIVED', 200);
    }

    public function whatsapp(Request $request)
    {
        if (! $this->signatureOk($request)) {
            return response('Invalid signature', 403);
        }

        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = $change['value'] ?? [];
                $name = $value['contacts'][0]['profile']['name'] ?? null;

                foreach ((array) ($value['messages'] ?? []) as $msg) {
                    $text = ($msg['type'] ?? '') === 'text' ? ($msg['text']['body'] ?? null) : null;
                    $from = $msg['from'] ?? null;

                    if (! $text || ! $from || $this->seen($msg['id'] ?? null)) {
                        continue;
                    }

                    dispatch(fn () => ChatBotService::handle('whatsapp', (string) $from, (string) $text, $name))->afterResponse();
                }
            }
        }

        return response('EVENT_RECEIVED', 200);
    }

    /** Meta এর X-Hub-Signature-256 (App Secret দিয়ে HMAC) — ভুয়া অনুরোধ ঠেকায়। App Secret না থাকলে গ্রহণ করা হয় না */
    private function signatureOk(Request $request): bool
    {
        $secret = (string) Setting::get('fb_app_secret');
        $header = (string) $request->header('X-Hub-Signature-256');

        if ($secret === '' || ! str_starts_with($header, 'sha256=')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $request->getContent(), $secret), substr($header, 7));
    }

    /** Meta একই মেসেজ আবার পাঠাতে পারে; একবারের বেশি প্রসেস করি না */
    private function seen(?string $id): bool
    {
        return $id !== null && ! Cache::add('bot:mid:' . $id, 1, now()->addDay());
    }
}

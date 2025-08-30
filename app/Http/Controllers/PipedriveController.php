<?php

namespace App\Http\Controllers;

use App\Models\PipedriveInstall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PipedriveController extends Controller
{
    // GET /pipedrive-auth
    public function auth(Request $request)
    {
        $clientId = config('services.pipedrive.client_id') ?? env('PIPEDRIVE_CLIENT_ID');
        $redirect = urlencode(env('PIPEDRIVE_REDIRECT_URI'));
        // scopes are chosen in the app config in Pipedrive; this is just for clarity
        return redirect("https://oauth.pipedrive.com/oauth/authorize?client_id={$clientId}&redirect_uri={$redirect}");
    }

    // GET /pipedrive-callback
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            return response("OAuth error: " . $request->get('error_description', $request->get('error')), 400);
        }

        $code = $request->query('code');
        $companyDomain = $request->query('company_domain'); // sometimes missing

        $res = Http::asForm()->post('https://oauth.pipedrive.com/oauth/token', [
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => env('PIPEDRIVE_REDIRECT_URI'),
            'client_id'     => env('PIPEDRIVE_CLIENT_ID'),
            'client_secret' => env('PIPEDRIVE_CLIENT_SECRET'),
        ]);

        if ($res->failed()) {
            return response('Token exchange failed: ' . $res->body(), 400);
        }

        $token = $res->json();

        // fallback: if company_domain is not in query, derive from api_domain
        if (!$companyDomain && isset($token['api_domain'])) {
            $companyDomain = parse_url($token['api_domain'], PHP_URL_HOST);
        }

        if (!$companyDomain) {
            return response("Could not determine company_id from Pipedrive response", 400);
        }

        // save to DB
        $install = PipedriveInstall::firstOrNew(['company_id' => $companyDomain]);
        $install->setFromTokenResponse($token)->save();

        return view('installed', [
            'company' => $companyDomain,
            'api_domain' => $token['api_domain'] ?? null
        ]);
    }


    // OPTIONAL: refresh token when needed
    public static function ensureToken(string $companyId): ?PipedriveInstall
    {
        $install = PipedriveInstall::where('company_id', $companyId)->first();
        if (!$install) return null;

        if (!$install->isExpired() || !$install->refresh_token) return $install;

        $res = Http::asForm()->post('https://oauth.pipedrive.com/oauth/token', [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $install->refresh_token,
            'client_id'     => env('PIPEDRIVE_CLIENT_ID'),
            'client_secret' => env('PIPEDRIVE_CLIENT_SECRET'),
        ]);
        if ($res->ok()) {
            $install->setFromTokenResponse($res->json())->save();
        }
        return $install;
    }
}

<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class PipedriveInstall extends Model
{
    protected $fillable = [
        'company_id', 'api_domain', 'access_token', 'refresh_token', 'expires_at'
    ];
    protected $casts = ['expires_at' => 'datetime'];

    public function isExpired(): bool {
        return $this->expires_at ? $this->expires_at->isPast() : true;
    }

    public function setFromTokenResponse(array $t): static {
        $this->access_token  = $t['access_token'];
        $this->refresh_token = $t['refresh_token'] ?? null;
        $this->api_domain    = $t['api_domain'] ?? $this->api_domain;
        if (isset($t['expires_in'])) {
            $this->expires_at = Carbon::now()->addSeconds(((int)$t['expires_in']) - 60);
        }
        return $this;
    }
}

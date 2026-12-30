<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'name_ar',
        'code',
        'logo',
        'logo_path',
        'type',
        'requires_verification',
        'requires_reference',
        'customer_evidence_modes',
        'is_active',
        'sort_order',
        'description',
        'api_key',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'requires_verification' => 'boolean',
            'requires_reference' => 'boolean',
            'customer_evidence_modes' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /** The customer paid the sales channel: the money is on its account, not in the cash box or the bank. */
    public const SALES_CHANNEL = 'sales_channel';

    public static function salesChannel(): self
    {
        return self::query()->where('code', self::SALES_CHANNEL)->firstOrFail();
    }

    public function isSalesChannel(): bool
    {
        return $this->code === self::SALES_CHANNEL;
    }

    /** The active methods, and the channel's own one where an order may use it. */
    public function scopeActiveOrChannel($query, bool $channel)
    {
        return $query->where(fn ($query) => $query->where('is_active', true)
            ->when($channel, fn ($query) => $query->orWhere('code', self::SALES_CHANNEL)));
    }

    // TISH-PAYMENT-POLICY-V277

    public const CUSTOMER_EVIDENCE_MODES = [
        'upload',
        'manual',
    ];

    /** Whether the cashier checkout must send a transaction number. */
    public function requiresPosReference(): bool
    {
        return (string) $this->type !== 'cash'
            && ((bool) $this->requires_reference || $this->requiresCustomerVerification());
    }

    public function requiresCustomerVerification(): bool
    {
        return (string) $this->type !== 'cash'
            && (
                (bool) $this->requires_verification
                // The customer menu never asks for a reference number, so a
                // method that needs one is checked by the staff instead.
                || (bool) $this->requires_reference
                || in_array(
                    (string) $this->type,
                    ['bank_transfer', 'electronic_wallet'],
                    true
                )
            );
    }

    public function customerEvidenceModes(): array
    {
        $configured = $this->customer_evidence_modes;

        // Existing methods retain their current behavior.
        if ($configured === null) {
            return self::CUSTOMER_EVIDENCE_MODES;
        }

        $allowed = array_values(array_intersect(
            self::CUSTOMER_EVIDENCE_MODES,
            is_array($configured) ? $configured : []
        ));

        // Fail safely if stored configuration is invalid.
        return $allowed ?: ['upload'];
    }

    public function locationPaymentMethods(): HasMany
    {
        return $this->hasMany(
            LocationPaymentMethod::class
        );
    }

    public function scopeActive($query)
{
    return $query->where('is_active', true);
}
}
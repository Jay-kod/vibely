<?php

namespace App\Support;

use App\Models\SystemSetting;

class PremiumPlanConfiguration
{
    private const DEFAULT_DESCRIPTION = 'Premium access is managed by our team. Contact us for details.';
    private const LEGACY_DESCRIPTION = 'Manually assigned until checkout is configured';

    private const DEFAULT_FEATURES = [
        'Higher creative limits',
        'Advanced workspace tools',
        'Expanded AI workflows',
        'Priority feature access',
    ];

    public const ROLLOUT_MODES = ['off', 'beta', 'everyone'];

    public static function current(): array
    {
        $features = json_decode((string) SystemSetting::get('premium_features', ''), true);
        $features = is_array($features)
            ? array_values(array_filter($features, 'is_string'))
            : self::DEFAULT_FEATURES;
        $features = $features ?: self::DEFAULT_FEATURES;

        $priceAmount = (string) SystemSetting::get('premium_price_amount', '');
        $priceAmount = preg_match('/^\d+(?:\.\d{1,2})?$/', $priceAmount) ? $priceAmount : '';

        $currency = strtoupper((string) SystemSetting::get('premium_currency', 'USD'));
        $currency = preg_match('/^[A-Z]{3}$/', $currency) ? $currency : 'USD';

        $billingPeriod = (string) SystemSetting::get('premium_billing_period', 'monthly');
        $billingPeriod = in_array($billingPeriod, ['monthly', 'yearly', 'one_time'], true)
            ? $billingPeriod
            : 'monthly';

        $periodLabels = [
            'monthly' => 'month',
            'yearly' => 'year',
            'one_time' => 'one time',
        ];

        $description = (string) SystemSetting::get('premium_description', self::DEFAULT_DESCRIPTION);
        if ($description === self::LEGACY_DESCRIPTION) {
            $description = self::DEFAULT_DESCRIPTION;
        }

        $freeDailyCardLimit = max(1, (int) SystemSetting::get('free_daily_card_limit', 10));
        $premiumDailyCardLimit = max(1, (int) SystemSetting::get('premium_daily_card_limit', 100));
        $gracePeriodDays = max(0, (int) SystemSetting::get('premium_grace_period_days', 3));

        $rolloutMode = strtolower(trim((string) SystemSetting::get('premium_rollout_mode', 'off')));
        $rolloutMode = in_array($rolloutMode, self::ROLLOUT_MODES, true) ? $rolloutMode : 'off';

        $betaEmailsRaw = (string) SystemSetting::get('premium_beta_emails', '');
        $betaEmails = self::normalizeEmailList($betaEmailsRaw);

        $stripePriceId = trim((string) (SystemSetting::get('stripe_price_id', '') ?: config('services.stripe.price_id', '')));
        $stripePriceId = $stripePriceId !== '' ? $stripePriceId : null;

        $priceAmountCents = $priceAmount === '' ? null : (int) round((float) $priceAmount * 100);

        return [
            'visible' => filter_var(SystemSetting::get('premium_plan_visible', 'true'), FILTER_VALIDATE_BOOLEAN),
            'price_amount' => $priceAmount,
            'price_amount_cents' => $priceAmountCents,
            'currency' => $currency,
            'billing_period' => $billingPeriod,
            'price_label' => $priceAmount === ''
                ? null
                : $currency.' '.number_format((float) $priceAmount, 2).' / '.$periodLabels[$billingPeriod],
            'description' => $description,
            'features' => $features,
            'free_daily_card_limit' => $freeDailyCardLimit,
            'premium_daily_card_limit' => $premiumDailyCardLimit,
            'grace_period_days' => $gracePeriodDays,
            'rollout_mode' => $rolloutMode,
            'beta_emails' => $betaEmails,
            'beta_emails_text' => implode("\n", $betaEmails),
            'stripe_price_id' => $stripePriceId,
        ];
    }

    public static function update(array $settings): void
    {
        SystemSetting::set('premium_plan_visible', $settings['visible'] ? 'true' : 'false');
        SystemSetting::set(
            'premium_price_amount',
            $settings['price_amount'] === null ? '' : number_format((float) $settings['price_amount'], 2, '.', '')
        );
        SystemSetting::set('premium_currency', strtoupper($settings['currency']));
        SystemSetting::set('premium_billing_period', $settings['billing_period']);
        SystemSetting::set('premium_description', trim($settings['description']));
        SystemSetting::set(
            'premium_features',
            json_encode(array_map('trim', $settings['features']), JSON_THROW_ON_ERROR)
        );

        if (array_key_exists('premium_daily_card_limit', $settings) && $settings['premium_daily_card_limit'] !== null) {
            SystemSetting::set('premium_daily_card_limit', (string) max(1, (int) $settings['premium_daily_card_limit']));
        }

        if (array_key_exists('grace_period_days', $settings) && $settings['grace_period_days'] !== null) {
            SystemSetting::set('premium_grace_period_days', (string) max(0, (int) $settings['grace_period_days']));
        }

        if (array_key_exists('rollout_mode', $settings) && $settings['rollout_mode'] !== null) {
            $mode = strtolower(trim((string) $settings['rollout_mode']));
            if (in_array($mode, self::ROLLOUT_MODES, true)) {
                SystemSetting::set('premium_rollout_mode', $mode);
            }
        }

        if (array_key_exists('beta_emails', $settings)) {
            $emails = is_array($settings['beta_emails'])
                ? self::normalizeEmailList(implode("\n", $settings['beta_emails']))
                : self::normalizeEmailList((string) ($settings['beta_emails'] ?? ''));

            SystemSetting::set('premium_beta_emails', implode("\n", $emails));
        }

        if (array_key_exists('stripe_price_id', $settings)) {
            $priceId = trim((string) ($settings['stripe_price_id'] ?? ''));
            SystemSetting::set('stripe_price_id', $priceId);
        }
    }

    /**
     * @return list<string>
     */
    public static function normalizeEmailList(string $raw): array
    {
        $parts = preg_split('/[\r\n,;]+/', $raw) ?: [];
        $normalized = [];

        foreach ($parts as $part) {
            $email = strtolower(trim($part));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $normalized[$email] = $email;
            }
        }

        return array_values($normalized);
    }
}

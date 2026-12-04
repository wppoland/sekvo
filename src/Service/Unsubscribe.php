<?php

declare(strict_types=1);

namespace Followup\Service;

use Followup\Contract\HasHooks;

defined('ABSPATH') || exit;

/**
 * Lets a customer stop follow-up emails. Every email carries a signed link and a
 * one-click List-Unsubscribe header; using either adds a hash of the address to a
 * suppression list that the scheduler reads before it sends.
 *
 * existing-checked: Service/Mailer.php (renders and sends, has no request entry point)
 * and Service/Scheduler.php (cron only) - the link handler, the list and the privacy
 * exporter are one feature with its own front-end request, so they live together here.
 *
 * Only a hash of the address is stored and the link carries that hash, never the
 * address. A GET on the link shows a button and changes nothing, so mail scanners
 * that open links cannot unsubscribe anyone; the button and mail clients' one-click
 * request (RFC 8058) use POST.
 */
final class Unsubscribe implements HasHooks
{
    public const OPTION = 'followup_unsubscribed';
    private const QUERY = 'sekvo_unsubscribe';

    public function registerHooks(): void
    {
        // After Sekvo Pro's coupon block (5), before its HTML wrap (10) turns the text into markup.
        add_filter('followup/mail', [$this, 'addLink'], 8);
        add_action('init', [$this, 'handle']);
        add_filter('wp_privacy_personal_data_exporters', [$this, 'registerExporter']);
        add_filter('wp_privacy_personal_data_erasers', [$this, 'registerEraser']);
    }

    public static function hash(string $email): string
    {
        return hash('sha256', strtolower(trim($email)));
    }

    public static function isOptedOut(string $email): bool
    {
        $list = get_option(self::OPTION, []);

        return is_array($list) && isset($list[ self::hash($email) ]);
    }

    public static function url(string $email): string
    {
        $hash = self::hash($email);

        return add_query_arg([self::QUERY => $hash, 'sig' => self::sign($hash)], home_url('/'));
    }

    /**
     * @param array{to?: string, subject?: string, body?: string, headers?: array<int, string>} $mail
     * @return array<string, mixed>
     */
    public function addLink(array $mail): array
    {
        $to = (string) ($mail['to'] ?? '');
        if ('' === $to) {
            return $mail;
        }
        $url = self::url($to);

        $mail['body'] = rtrim((string) ($mail['body'] ?? '')) . "\n\n" . sprintf(
            /* translators: %s: unsubscribe link. */
            __('Do not want these emails? Unsubscribe here: %s', 'sekvo'),
            $url,
        );
        $mail['headers']   = (array) ($mail['headers'] ?? []);
        $mail['headers'][] = 'List-Unsubscribe: <' . esc_url_raw($url) . '>';
        $mail['headers'][] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';

        return $mail;
    }

    public function handle(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification -- a signed link from an email; the visitor has no session to carry a nonce.
        if (! isset($_REQUEST[ self::QUERY ])) {
            return;
        }
        $hash = sanitize_key(wp_unslash((string) $_REQUEST[ self::QUERY ]));
        $sig  = sanitize_key(wp_unslash((string) ($_REQUEST['sig'] ?? '')));
        // phpcs:enable WordPress.Security.NonceVerification

        if (preg_match('/^[a-f0-9]{64}$/', $hash) !== 1 || ! hash_equals(self::sign($hash), $sig)) {
            wp_die(esc_html__('This unsubscribe link is not valid.', 'sekvo'), '', ['response' => 400]);
        }

        if ('POST' === strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'))) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
            $list = get_option(self::OPTION, []);
            $list = is_array($list) ? $list : [];
            $list[ $hash ] = time();
            update_option(self::OPTION, $list, false);
            wp_die(esc_html__('You are unsubscribed. You will not get follow-up emails from this shop again.', 'sekvo'), esc_html__('Unsubscribed', 'sekvo'), ['response' => 200]);
        }

        $form = sprintf(
            '<p>%1$s</p><form method="post" action="%2$s"><button type="submit" class="button">%3$s</button></form>',
            esc_html__('Stop follow-up emails from this shop (thank-you notes, review requests)?', 'sekvo'),
            esc_url(add_query_arg([self::QUERY => $hash, 'sig' => $sig], home_url('/'))),
            esc_html__('Unsubscribe', 'sekvo'),
        );
        wp_die(wp_kses($form, ['p' => [], 'form' => ['method' => true, 'action' => true], 'button' => ['type' => true, 'class' => true]]), esc_html__('Unsubscribe', 'sekvo'), ['response' => 200]);
    }

    /**
     * @param array<string, array<string, mixed>> $exporters
     * @return array<string, array<string, mixed>>
     */
    public function registerExporter(array $exporters): array
    {
        $exporters['sekvo'] = ['exporter_friendly_name' => __('Sekvo follow-up emails', 'sekvo'), 'callback' => [$this, 'export']];

        return $exporters;
    }

    /**
     * @param array<string, array<string, mixed>> $erasers
     * @return array<string, array<string, mixed>>
     */
    public function registerEraser(array $erasers): array
    {
        $erasers['sekvo'] = ['eraser_friendly_name' => __('Sekvo follow-up emails', 'sekvo'), 'callback' => [$this, 'erase']];

        return $erasers;
    }

    /** @return array{data: array<int, array<string, mixed>>, done: bool} */
    public function export(string $email): array
    {
        if (! self::isOptedOut($email)) {
            return ['data' => [], 'done' => true];
        }

        return ['data' => [[
            'group_id'    => 'sekvo',
            'group_label' => __('Follow-up emails', 'sekvo'),
            'item_id'     => 'sekvo-unsubscribe',
            'data'        => [['name' => __('Follow-up emails', 'sekvo'), 'value' => __('Unsubscribed', 'sekvo')]],
        ]], 'done' => true];
    }

    /**
     * The unsubscribe record is kept on purpose: erasing it would start the emails again.
     *
     * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
     */
    public function erase(string $email): array
    {
        $kept = self::isOptedOut($email);

        return [
            'items_removed'  => false,
            'items_retained' => $kept,
            'messages'       => $kept ? [__('Sekvo keeps a hash of this address so follow-up emails stay stopped.', 'sekvo')] : [],
            'done'           => true,
        ];
    }

    private static function sign(string $hash): string
    {
        return substr(hash_hmac('sha256', $hash, wp_salt('auth')), 0, 32);
    }
}

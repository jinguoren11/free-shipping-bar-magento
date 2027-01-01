<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 * GENERATED COPY of magento/app/code/DropshipKit/Personalizer/Model/Usage/UsageReporter.php (dropshipkit) by build/sync-shared-components.php. Do not edit here: change the original and run the script.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Usage;

/**
 * Task web/061 (KNOWN_ISSUES ANA-1): the daily usage check-in of one plugin, and the notice sent when it is disconnected or removed.
 *
 * Rules (owner-approved text: docs/tutorials/en/31-usage-statistics-privacy.md):
 *  - first report soon after the store is authorized, then at most once a day, and once after the plugin version changed;
 *  - EVERY failure is silent: no exception leaves this class, a failed try is only a one-line log of a fixed word, the next try comes later (one hour; one day when the
 *    server does not know the call yet: 404 / 410, or the store is not bound: 409);
 *  - it never runs on a page request: only the cron job and the uninstall script call it, so a slow or dead server cannot slow a page;
 *  - the credential is sent only in the X-License-Key header over https, and is never logged.
 *
 * @phpstan-type Send callable(string $method, string $url, array<string,string> $headers, string $body): int  returns the HTTP status; throws on a network failure
 */
final class UsageReporter
{
    public const SENT = 'sent';
    public const NOT_DUE = 'not_due';
    public const NOT_AUTHORIZED = 'not_authorized';
    public const UNSUPPORTED = 'unsupported';
    public const FAILED = 'failed';
    /** web/939: the merchant turned usage statistics off: nothing is read, nothing is sent, nothing is logged */
    public const DISABLED = 'disabled';

    /** the text of "View what will be sent" while usage statistics are off */
    public const OFF_TEXT = 'Usage statistics are off; nothing is sent.';

    public const DAY = 86400;
    public const RETRY_AFTER_FAILURE = 3600;
    public const RETRY_AFTER_UNSUPPORTED = 86400;
    public const STAGGER_SECONDS = 3600;

    /**
     * @param callable(string,string,array<string,string>,string):int $send
     * @param callable():int $now unix time
     * @param callable(string):void $log gets fixed words only, never a credential, a payload or a URL
     */
    public function __construct(
        private readonly UsageContext $context,
        private readonly UsageState $state,
        private $send,
        private $now,
        private $log,
        /** @var (callable(int,int):int)|null $rand picks the minute inside the hour (random_int by default); a seam for tests */
        private $rand = null,
    ) {
    }

    /** Sends the report when one is due. Never throws. */
    public function reportIfDue(bool $force = false): string
    {
        try {
            if (!$this->context->enabled()) {
                return self::DISABLED; // web/939: before anything else, also when forced
            }
            $url = $this->url('/v1/usage/report');
            $credential = $this->context->credential();
            $domain = $this->context->domain();
            if ($url === null || $credential === null || $credential === '' || $domain === '') {
                return self::NOT_AUTHORIZED;
            }
            $now = ($this->now)();
            $state = $this->state->read();
            $version = $this->context->pluginVersion();
            if (!$force && !$this->isDue($state, $version, $now)) {
                return self::NOT_DUE;
            }
            if (!$force && !$this->turnHasCome($state, $now)) {
                return self::NOT_DUE;
            }
            $fields = UsagePayload::build($this->context);
            $status = $this->post($url, $credential, ['domain' => $domain, 'product' => $this->context->product()] + $fields);
            if ($status === 200) {
                $this->state->write(['last_sent_at' => $now, 'last_version' => $version, 'last_payload' => $fields, 'retry_after' => 0, 'send_at' => 0]);
                ($this->log)('usage report sent');

                return self::SENT;
            }
            if (in_array($status, [404, 410, 409], true)) {
                $this->state->write(['retry_after' => $now + self::RETRY_AFTER_UNSUPPORTED] + $state);
                ($this->log)('usage report: not supported by the server yet');

                return self::UNSUPPORTED;
            }
            $this->state->write(['retry_after' => $now + self::RETRY_AFTER_FAILURE] + $state);
            ($this->log)('usage report failed');

            return self::FAILED;
        } catch (\Throwable) {
            $this->quietly(fn () => $this->state->write(['retry_after' => ($this->now)() + self::RETRY_AFTER_FAILURE] + $this->state->read()));
            $this->quietly(fn () => ($this->log)('usage report failed'));

            return self::FAILED;
        }
    }

    /**
     * The notice that this plugin was disconnected (not the license-server deactivate call itself: see deactivateReason()) or is being removed. Best effort, one try, never throws.
     * web/939: with usage statistics turned off the "removed" notice ($uninstall = true) is not sent (it is a statistic); the disconnect notice still is (it is part of leaving the license).
     */
    public function sendUninstall(string $reason, bool $uninstall = false): string
    {
        try {
            if ($uninstall && !$this->context->enabled()) {
                return self::DISABLED;
            }
            $url = $this->url('/v1/usage/uninstall');
            $credential = $this->context->credential();
            $domain = $this->context->domain();
            if ($url === null || $credential === null || $credential === '' || $domain === '') {
                return self::NOT_AUTHORIZED;
            }
            $status = $this->post($url, $credential, ['domain' => $domain, 'product' => $this->context->product(), 'platform' => UsagePayload::PLATFORM, 'reason' => self::cleanReason($reason)]);

            return $status === 200 ? self::SENT : self::FAILED;
        } catch (\Throwable) {
            return self::FAILED;
        }
    }

    /** the reason for POST /v1/license/deactivate: one short line of fixed words (the server cuts it at 120 characters) */
    public static function cleanReason(string $reason): string
    {
        $reason = preg_replace('/[^A-Za-z0-9 _.-]/', '', $reason) ?? '';

        return substr(trim($reason), 0, 120);
    }

    /** after a disconnect the next authorization must report first thing again */
    public function forget(): void
    {
        $this->quietly(fn () => $this->state->write([]));
    }

    /** the text of "View what will be sent": the last report, or what the next one would hold. Plain text, no credential. */
    public function preview(): string
    {
        try {
            if (!$this->context->enabled()) {
                return self::OFF_TEXT; // web/939
            }
            $credential = $this->context->credential();
            if ($credential === null || $credential === '' || $this->url('/v1/usage/report') === null) {
                return ''; // not authorized: nothing would be sent
            }
            $last = $this->state->read()['last_payload'] ?? null;
            $fresh = UsagePayload::build($this->context);
            $body = is_array($last) && $last !== [] ? $last : $fresh;
            // N499-1: the version shown is always the module's real installed version, not the one of the last report (which only changes at the next daily report)
            if (isset($fresh['plugin_version'])) {
                $body['plugin_version'] = $fresh['plugin_version'];
            }

            return UsagePayload::describe($body + ['domain' => $this->context->domain()]);
        } catch (\Throwable) {
            return '';
        }
    }

    /** @param array<string,mixed> $state */
    private function isDue(array $state, string $version, int $now): bool
    {
        $retry = $state['retry_after'] ?? 0;
        if (is_int($retry) && $retry > $now) {
            return false;
        }
        $last = $state['last_sent_at'] ?? null;
        if (!is_int($last)) {
            return true; // never sent: the first report after the store was authorized
        }
        if (($state['last_version'] ?? '') !== $version) {
            return true; // first report after an upgrade
        }

        return $now - $last >= self::DAY;
    }

    /**
     * The stagger: when a report becomes due, the store picks a random moment inside the next hour (saved as send_at) and sends then, so the stores of all merchants do not
     * call the server in the same minute. The first call only sets the moment. @param array<string,mixed> $state
     */
    private function turnHasCome(array $state, int $now): bool
    {
        $at = $state['send_at'] ?? 0;
        if (is_int($at) && $at > 0) {
            return $at <= $now;
        }
        $pick = $this->rand ?? static fn (int $min, int $max): int => random_int($min, $max);
        $this->state->write(['send_at' => $now + $pick(0, self::STAGGER_SECONDS - 1)] + $state);

        return false;
    }

    private function url(string $path): ?string
    {
        $base = rtrim(trim($this->context->baseUrl()), '/');

        return str_starts_with(strtolower($base), 'https://') ? $base . $path : null;
    }

    /** @param array<string,mixed> $body */
    private function post(string $url, string $credential, array $body): int
    {
        return ($this->send)('POST', $url, ['Content-Type' => 'application/json', 'X-License-Key' => $credential], json_encode($body, JSON_THROW_ON_ERROR));
    }

    private function quietly(callable $f): void
    {
        try {
            $f();
        } catch (\Throwable) {
        }
    }
}

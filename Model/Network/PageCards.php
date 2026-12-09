<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Network;

use GetDropFlow\FreeShippingBar\Model\Authorization\Domain;
use GetDropFlow\FreeShippingBar\Model\Authorization\ServerKey;
use GetDropFlow\FreeShippingBar\Model\Authorization\Store;
use GetDropFlow\FreeShippingBar\Model\Authorization\Transport;
use GetDropFlow\FreeShippingBar\Model\Network\Announcements\AnnouncementsBox;
use GetDropFlow\FreeShippingBar\Model\Network\Announcements\AnnouncementsFeed;
use GetDropFlow\FreeShippingBar\Model\Network\Referral\ReferralApi;
use GetDropFlow\FreeShippingBar\Model\Network\Referral\ReferralBox;
use GetDropFlow\FreeShippingBar\Model\Network\Referral\ReferralClient;
use Magento\Framework\App\CacheInterface;

/**
 * The announcements, the promo card and the "Invite friends" card of the settings page. Same sources as the other
 * GetDropFlow plugins (GET /v1/announcements, POST /v1/referral/status, signed, one website back office). Opening the
 * page asks the website at most once an hour per language (the answer is cached); a store that is not authorized, or a
 * website that cannot be reached, shows nothing. Nothing is fetched by the browser. Never throws, never logs.
 */
class PageCards
{
    public const OK_SECONDS = 3600;
    public const EMPTY_SECONDS = 300;
    public const INVITE_SECONDS = 600;

    /** @var Store */
    private $store;
    /** @var Domain */
    private $domain;
    /** @var Transport */
    private $transport;
    /** @var CacheInterface */
    private $cache;

    /**
     * @param Store $store
     * @param Domain $domain
     * @param Transport $transport
     * @param CacheInterface $cache
     */
    public function __construct(Store $store, Domain $domain, Transport $transport, CacheInterface $cache)
    {
        $this->store = $store;
        $this->domain = $domain;
        $this->transport = $transport;
        $this->cache = $cache;
    }

    /**
     * Announcements and the promo card.
     *
     * @param string $locale admin locale such as zh_Hans_CN
     * @return string HTML, '' when there is nothing to show
     */
    public function announcementsHtml(string $locale): string
    {
        try {
            $key = $this->store->credential();
            if ($key === '') {
                return '';
            }
            $lang = AnnouncementsFeed::langFor($locale);
            $cacheKey = 'gdf_fsb_ann_' . substr(hash('sha256', $this->domain->get()), 0, 20) . '_' . $lang;
            $raw = $this->cache->load($cacheKey);
            if (!is_string($raw) || $raw === '') {
                $transport = $this->transport;
                $items = AnnouncementsFeed::fetch(
                    static function (string $m, string $u, array $h) use ($transport): array {
                        $r = $transport->send($m, $u, $h);
                        return [$r['status'], $r['body'], $r['headers']];
                    },
                    ServerKey::BASE_URL,
                    $key,
                    ServerKey::PUBLIC_KEY_BASE64,
                    $lang,
                    new \DateTimeImmutable()
                );
                $raw = (string) json_encode($items);
                $this->cache->save($raw, $cacheKey, ['gdf_fsb'], $items === [] ? self::EMPTY_SECONDS : self::OK_SECONDS);
            }
            $items = json_decode($raw, true);
            return is_array($items) ? AnnouncementsBox::render($lang, $items, 'gdffsbann') : '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * The "Invite friends and earn" card.
     *
     * @param string $locale admin locale such as zh_Hans_CN
     * @return string HTML, '' when there is nothing to show
     */
    public function inviteHtml(string $locale): string
    {
        try {
            $key = $this->store->credential();
            if ($key === '') {
                return '';
            }
            $lang = ReferralApi::cardLang($locale);
            $serverLang = ReferralApi::lang($locale);
            $domain = $this->domain->get();
            $cacheKey = 'gdf_fsb_ref_' . substr(hash('sha256', $domain), 0, 24) . '_' . $serverLang;
            $raw = $this->cache->load($cacheKey);
            if (!is_string($raw) || $raw === '') {
                $transport = $this->transport;
                $cards = (new ReferralClient(static function (string $m, string $u, array $h, string $b) use ($transport): array {
                    $r = $transport->send($m, $u, $h, $b);
                    return [$r['status'], $r['body']];
                }))->cards(ServerKey::BASE_URL, $key, $domain, null, $serverLang, null);
                $raw = (string) json_encode($cards);
                $this->cache->save($raw, $cacheKey, ['gdf_fsb'], self::INVITE_SECONDS);
            }
            return ReferralBox::renderCard($lang, ReferralClient::cardsFromCache(json_decode($raw, true)), 'gdffsbref');
        } catch (\Throwable $e) {
            return '';
        }
    }
}

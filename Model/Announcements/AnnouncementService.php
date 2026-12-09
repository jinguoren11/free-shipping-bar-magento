<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Announcements;

use GetDropFlow\FreeShippingBar\Model\Authorization\Domain;
use GetDropFlow\FreeShippingBar\Model\Authorization\ServerKey;
use GetDropFlow\FreeShippingBar\Model\Authorization\Store;
use GetDropFlow\FreeShippingBar\Model\Authorization\Transport;
use Magento\Framework\App\CacheInterface;

/**
 * Download edition only. The announcements and the promo card of the settings page: the same source as the other
 * GetDropFlow plugins (GET /v1/announcements, signed, published in the one website back office). A good answer is kept
 * for 1 hour, anything else as an empty list for 5 minutes. Never throws. The browser makes no request.
 */
class AnnouncementService
{
    public const OK_SECONDS = 3600;
    public const EMPTY_SECONDS = 300;
    public const PREFIX = 'gdffsbann';

    /** @var Store */
    private $store;
    /** @var Transport */
    private $transport;
    /** @var Domain */
    private $domain;
    /** @var CacheInterface */
    private $cache;

    /**
     * @param Store $store
     * @param Transport $transport
     * @param Domain $domain
     * @param CacheInterface $cache
     */
    public function __construct(Store $store, Transport $transport, Domain $domain, CacheInterface $cache)
    {
        $this->store = $store;
        $this->transport = $transport;
        $this->domain = $domain;
        $this->cache = $cache;
    }

    /**
     * The HTML of the announcements and the promo card, '' when there is nothing to show or the store has no credential.
     *
     * @param string $locale for example en_US, es_ES, zh_Hans_CN
     * @return string
     */
    public function html(string $locale): string
    {
        try {
            $credential = $this->store->credential();
            if ($credential === '') {
                return '';
            }
            $lang = AnnouncementsFeed::langFor($locale);
            $cacheKey = 'gdf_fsb_ann_' . substr(hash('sha256', $this->domain->get()), 0, 20) . '_' . $lang;
            $raw = $this->cache->load($cacheKey);
            if (!is_string($raw) || $raw === '') {
                $transport = $this->transport;
                $items = AnnouncementsFeed::fetch(
                    static function (string $method, string $url, array $headers) use ($transport): array {
                        $answer = $transport->send($method, $url, $headers);
                        return [$answer['status'], $answer['body'], $answer['headers']];
                    },
                    ServerKey::BASE_URL,
                    $credential,
                    ServerKey::PUBLIC_KEY_BASE64,
                    $lang,
                    new \DateTimeImmutable()
                );
                $raw = (string) json_encode($items);
                $this->cache->save($raw, $cacheKey, [], $items === [] ? self::EMPTY_SECONDS : self::OK_SECONDS);
            }
            $items = json_decode($raw, true);
            return is_array($items) ? AnnouncementsBox::render($lang, $items, self::PREFIX) : '';
        } catch (\Throwable $e) {
            return '';
        }
    }
}

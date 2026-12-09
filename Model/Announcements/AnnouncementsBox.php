<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 * GENERATED COPY of src/Announcements/AnnouncementsBox.php (dropshipkit) by build/sync-shared-components.php. Do not edit here: change the original and run the script.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Announcements;

/**
 * web/343: the HTML of the announcements list and of the promo card for a plugin page (a string, every value escaped; prints '' when there is nothing to show).
 * Closing a card or an announcement is remembered per id in this browser (localStorage, wrapped in try/catch: without it everything simply shows again). No request is made by the browser.
 * The three fixed words come in en / es / zh; any other language gets English (the titles and texts come from the server already in the admin's language).
 */
final class AnnouncementsBox
{
    private const T = [
        'en' => ['news' => 'Announcements', 'details' => 'View details', 'close' => 'Close', 'ad' => 'From GetDropFlow'],
        'es' => ['news' => 'Anuncios', 'details' => 'Ver detalles', 'close' => 'Cerrar', 'ad' => 'De GetDropFlow'],
        'zh' => ['news' => '公告', 'details' => '查看详情', 'close' => '关闭', 'ad' => '来自 GetDropFlow'],
    ];
    public const MAX_NEWS = 3;

    /**
     * @param list<array<string,mixed>> $items the output of AnnouncementsFeed::fetch()
     * @param string $prefix  the CSS / storage prefix of the plugin ("dksann" for Social, "dkpann" for Personalizer)
     */
    public static function render(string $lang, array $items, string $prefix = 'dkann'): string
    {
        $t = self::T[$lang] ?? self::T['en'];
        $prefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'dkann';
        $news = [];
        $promo = null;
        foreach ($items as $i) {
            if (!is_array($i) || !isset($i['id'], $i['title'], $i['url']) || !is_int($i['id']) || !is_string($i['title']) || !is_string($i['url']) || !AnnouncementsFeed::safeHttpsUrl($i['url'])) {
                continue;
            }
            if (($i['kind'] ?? 'news') === 'promo') {
                $promo ??= $i;
            } elseif (count($news) < self::MAX_NEWS) {
                $news[] = $i;
            }
        }
        if ($news === [] && $promo === null) {
            return '';
        }
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<style>.' . $prefix . '-wrap{margin:0 0 16px;display:flex;flex-wrap:wrap;gap:12px}.' . $prefix . '-news,.' . $prefix . '-promo{flex:1 1 280px;border:1px solid #d6d6d6;border-radius:4px;background:#fff;padding:10px 14px;position:relative;box-sizing:border-box}'
            . '.' . $prefix . '-news h4,.' . $prefix . '-promo h4{margin:0 0 6px;font-size:14px}.' . $prefix . '-news ul{margin:0;padding:0;list-style:none}.' . $prefix . '-news li{margin:0 0 6px}.' . $prefix . '-tag{font-size:11px;color:#6b6b6b;text-transform:uppercase}'
            . '.' . $prefix . '-promo img{max-width:100%;height:auto;margin:6px 0}.' . $prefix . '-x{position:absolute;top:4px;right:6px;background:none;border:0;font-size:18px;line-height:1;cursor:pointer;color:#6b6b6b}</style>';
        $html .= '<div class="' . $prefix . '-wrap" data-' . $prefix . '="1">';
        if ($news !== []) {
            $html .= '<aside class="' . $prefix . '-news" aria-label="' . $e($t['news']) . '"><h4>' . $e($t['news']) . '</h4><ul>';
            foreach ($news as $n) {
                $html .= '<li data-id="n' . $n['id'] . '"><strong>' . $e($n['title']) . '</strong> <a href="' . $e($n['url']) . '" target="_blank" rel="noopener noreferrer">' . $e($t['details']) . '</a>'
                    . '<button type="button" class="' . $prefix . '-x" data-x="n' . $n['id'] . '" aria-label="' . $e($t['close']) . '" title="' . $e($t['close']) . '" style="position:static;margin-left:6px;font-size:14px">&times;</button></li>';
            }
            $html .= '</ul></aside>';
        }
        if ($promo !== null) {
            $dismiss = ($promo['dismissible'] ?? true) !== false;
            $img = isset($promo['image']) && is_string($promo['image']) && AnnouncementsFeed::safeImageUrl($promo['image']) ? '<img src="' . $e($promo['image']) . '" alt="" loading="lazy">' : '';
            $html .= '<aside class="' . $prefix . '-promo" data-id="p' . $promo['id'] . '"><span class="' . $prefix . '-tag">' . $e($t['ad']) . '</span><h4>' . $e($promo['title']) . '</h4>' . $img
                . '<p>' . $e((string) ($promo['body'] ?? '')) . '</p><a class="action-default" href="' . $e($promo['url']) . '" target="_blank" rel="noopener noreferrer">' . $e((string) ($promo['button'] ?? $t['details'])) . '</a>'
                . ($dismiss ? '<button type="button" class="' . $prefix . '-x" data-x="p' . $promo['id'] . '" aria-label="' . $e($t['close']) . '" title="' . $e($t['close']) . '">&times;</button>' : '') . '</aside>';
        }
        $html .= '</div>';
        $k = $prefix . '-closed';
        $html .= '<script>(function(){var w=document.querySelector("[data-' . $prefix . ']");if(!w)return;var K="' . $k . '",c=[];try{c=JSON.parse(localStorage.getItem(K)||"[]")||[]}catch(e){c=[]}'
            . 'function hide(id){var n=w.querySelectorAll("[data-id]");for(var i=0;i<n.length;i++){if(n[i].getAttribute("data-id")===id){n[i].style.display="none"}}'
            . 'var l=w.querySelectorAll(".' . $prefix . '-news li"),v=0;for(var j=0;j<l.length;j++){if(l[j].style.display!=="none")v++}var a=w.querySelector(".' . $prefix . '-news");if(a&&!v)a.style.display="none";'
            . 'var p=w.querySelector(".' . $prefix . '-promo");var show=(a&&a.style.display!=="none")||(p&&p.style.display!=="none");if(!show)w.style.display="none"}'
            . 'for(var i=0;i<c.length;i++){hide(String(c[i]))}'
            . 'w.addEventListener("click",function(ev){var b=ev.target&&ev.target.closest?ev.target.closest("[data-x]"):null;if(!b)return;var id=b.getAttribute("data-x");hide(id);if(c.indexOf(id)<0)c.push(id);try{localStorage.setItem(K,JSON.stringify(c.slice(-50)))}catch(e){}});})();</script>';

        return $html;
    }
}

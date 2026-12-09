<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

// COPY of dropshipkit src/Referral/ShareCardBox.php (namespace line and one use line differ only). Change the original, then copy again.

namespace GetDropFlow\FreeShippingBar\Model\Network\Referral;

/**
 * web/188: the "share your result" block of the invite card: tick what to show, pick 1:1 or 9:16, see the card, download the PNG or copy it. HTML string, every value escaped.
 * The card itself is drawn in the browser by share-card.js from the spec the license server made ({@see ReferralClient::shareCard()}): the numbers are the store's own records (counted by the
 * plugin), there is no field to type a number, a number that is not ticked is not drawn, the QR is the invite link. The seller decides what is shown (default: orders and profit, no sales amount,
 * no shop name). Words: zh / en / es, any other admin language shows English.
 */
final class ShareCardBox
{
    private const T = [
        'en' => ['h' => 'Share your result', 'p' => 'Make a card with your results and your invite QR code. You decide what is shown: only the ticked numbers are drawn. The numbers come from your own store records and cannot be edited.',
            'show' => 'Show on the card', 'shop' => 'My shop name', 'fmt' => 'Format', 'sq' => 'Square 1:1', 'st' => 'Story 9:16', 'dl' => 'Download PNG', 'cp' => 'Copy image',
            'done' => 'Saved. Share it with a friend.', 'copied' => 'Image copied. Paste it into your chat or post.', 'nocopy' => 'This browser cannot copy images. Use Download PNG.', 'fail' => 'Could not make the image. Try Download PNG again.',
            'now' => 'Make my card', 'later' => 'Not now', 'alt' => 'Preview of your share card'],
        'zh' => ['h' => '晒一晒你的成绩', 'p' => '生成一张带你成绩和邀请二维码的卡片。晒什么由你决定：只画你勾选的数字。数字来自你店铺自己的记录，不能手改。',
            'show' => '卡片上显示', 'shop' => '我的店名', 'fmt' => '尺寸', 'sq' => '方形 1:1', 'st' => '竖版 9:16', 'dl' => '下载 PNG', 'cp' => '复制图片',
            'done' => '已保存，可以发给朋友了。', 'copied' => '图片已复制，可以粘贴到聊天或帖子里。', 'nocopy' => '这个浏览器不能复制图片，请用“下载 PNG”。', 'fail' => '图片没生成成功，请再点一次“下载 PNG”。',
            'now' => '生成我的卡片', 'later' => '先不用', 'alt' => '分享卡片预览'],
        'es' => ['h' => 'Comparta su resultado', 'p' => 'Cree una tarjeta con sus resultados y su código QR de invitación. Usted decide qué se muestra: solo se dibujan los números marcados. Los números salen de los registros de su propia tienda y no se pueden editar.',
            'show' => 'Mostrar en la tarjeta', 'shop' => 'El nombre de mi tienda', 'fmt' => 'Formato', 'sq' => 'Cuadrado 1:1', 'st' => 'Vertical 9:16', 'dl' => 'Descargar PNG', 'cp' => 'Copiar imagen',
            'done' => 'Guardada. Compártala con un amigo.', 'copied' => 'Imagen copiada. Péguela en su chat o publicación.', 'nocopy' => 'Este navegador no puede copiar imágenes. Use Descargar PNG.', 'fail' => 'No se pudo crear la imagen. Intente de nuevo con Descargar PNG.',
            'now' => 'Crear mi tarjeta', 'later' => 'Ahora no', 'alt' => 'Vista previa de su tarjeta'],
    ];

    /** the drawing script, read once per request */
    public static function script(): string
    {
        $js = @file_get_contents(__DIR__ . '/share-card.js');

        return is_string($js) ? $js : '';
    }

    /** @param array<string,mixed> $card a spec from {@see ReferralClient::shareCard()} */
    public static function render(string $lang, array $card, string $idPrefix = 'dkrefcard'): string
    {
        $js = self::script();
        if ($js === '' || !is_array($card['fields'] ?? null)) {
            return '';
        }
        $lang = isset(self::T[$lang]) ? $lang : 'en';
        $t = self::T[$lang];
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id = (preg_replace('/[^a-z0-9-]/i', '', $idPrefix) ?: 'dkrefcard') . '-sc';
        $json = json_encode($card, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $boxes = '';
        foreach ($card['fields'] as $f) {
            $boxes .= '<label style="display:inline-block;margin:0 14px 4px 0"><input type="checkbox" data-key="' . $e((string) $f['key']) . '"' . ($f['on'] === true ? ' checked' : '') . '/> ' . $e((string) $f['label']) . '</label>';
        }
        if (is_string($card['shop'] ?? null) && $card['shop'] !== '') {
            $boxes .= '<label style="display:inline-block;margin:0 14px 4px 0"><input type="checkbox" data-key="shop"/> ' . $e($t['shop']) . '</label>';
        }

        return '<div class="dk-referral-sharecard" id="' . $id . '" data-gdf-card="' . $e($json) . '" data-done="' . $e($t['done']) . '" data-copied="' . $e($t['copied']) . '" data-nocopy="' . $e($t['nocopy']) . '" data-fail="' . $e($t['fail']) . '" style="margin:10px 0 4px;padding-top:8px;border-top:1px solid #e3e3e3">'
            . '<p><strong>' . $e($t['h']) . '</strong></p><p class="dk-referral-note">' . $e($t['p']) . '</p>'
            . '<p><span class="dk-referral-label">' . $e($t['show']) . ':</span> ' . $boxes . '</p>'
            . '<p><label>' . $e($t['fmt']) . ' <select data-gdf="ratio"><option value="1:1">' . $e($t['sq']) . '</option><option value="9:16">' . $e($t['st']) . '</option></select></label></p>'
            . '<p><img data-gdf="preview" alt="' . $e($t['alt']) . '" style="max-width:min(100%,300px);height:auto;border-radius:6px;display:block"/></p>'
            . '<p><button type="button" class="action-default" data-gdf="download">' . $e($t['dl']) . '</button> <button type="button" class="action-default" data-gdf="copy">' . $e($t['cp']) . '</button> <span data-gdf="msg" class="dk-referral-note" role="status"></span></p>'
            . '<script>' . $js . "\n" . "GdfShareCard.attach(document.getElementById('" . $id . "'));" . '</script></div>';
    }

    /**
     * The one-time, closable prompt for a new milestone (first order, 10th, 50th ...): shown once per milestone in this browser (localStorage dkRefMile), never together with the
     * "share it with a friend" prompt of web/186, gone for good when closed. "Make my card" opens the card and scrolls to the block.
     *
     * @param array<string,mixed> $card
     */
    public static function prompt(string $lang, array $card, string $idPrefix = 'dkrefcard'): string
    {
        $m = $card['milestone'] ?? null;
        if (!is_array($m) || !is_string($m['id'] ?? null) || !is_string($m['prompt'] ?? null) || $m['prompt'] === '') {
            return '';
        }
        $lang = isset(self::T[$lang]) ? $lang : 'en';
        $t = self::T[$lang];
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $base = preg_replace('/[^a-z0-9-]/i', '', $idPrefix) ?: 'dkrefcard';
        $pid = $base . '-mile';
        $mid = (string) $m['id'];
        $key = 'dkRefMile';
        $close = "var d=document.getElementById('" . $pid . "');d.style.display='none';try{window.localStorage.setItem('" . $key . "','" . $mid . "')}catch(e){}";
        $open = $close . ";var c=document.getElementById('" . $base . "');if(c){c.setAttribute('open','');var s=document.getElementById('" . $base . "-sc');if(s&&s.scrollIntoView){s.scrollIntoView({behavior:'smooth',block:'center'})}}";

        return '<div id="' . $pid . '" class="dk-referral-mile" style="display:none;margin:0 0 12px;padding:8px 12px;border:1px solid #d6d6d6;border-radius:6px;background:#fbf8ef;max-width:900px;box-sizing:border-box" role="status">'
            . '<p>' . $e($m['prompt']) . '</p>'
            . '<p><button type="button" class="action-default" onclick="' . $e($open . ';return false') . '">' . $e($t['now']) . '</button> '
            . '<button type="button" class="action-default" onclick="' . $e($close . ';return false') . '">' . $e($t['later']) . '</button></p></div>'
            . '<script>' . "(function(){var d=document.getElementById('" . $pid . "');if(!d){return}var seen='';try{seen=window.localStorage.getItem('" . $key . "')||''}catch(e){return}"
            . "if(seen==='" . $mid . "'){return}var o=document.getElementById('" . $base . "-share');if(o&&o.style.display==='block'){return}d.style.display='block'})();" . '</script>';
    }
}

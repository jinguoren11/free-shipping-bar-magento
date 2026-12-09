<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

// COPY of dropshipkit src/Referral/ReferralBox.php (namespace line and one use line differ only). Change the original, then copy again.

namespace GetDropFlow\FreeShippingBar\Model\Network\Referral;

/**
 * web/133: the "Referral code" box and the "Invite friends" block of every plugin license page, rendered once here (HTML string, every value escaped) in zh / en / es.
 * The numbers (hours, months) come from the website; nothing is written into the text. The plugin template only echoes {@see render()} and keeps its own look through the CSS classes.
 */
final class ReferralBox
{
    private const T = [
        'en' => [
            'h' => 'Referral code', 'lbl' => 'Referral code or partner ID', 'btn' => 'Use code',
            'p' => 'New here? Enter a friend\'s referral code within {h} hours after you signed up on the website; you both get free months. It cannot be combined with a partner link.',
            'p_nohours' => 'New here? Enter a friend\'s referral code soon after you sign up on the website; you both get free months. It cannot be combined with a partner link.',
            'invite' => 'Invite friends', 'mine' => 'Your code', 'link' => 'Link with your code', 'copy' => 'Copy the message', 'copied' => 'Copied',
            'gets' => 'When a friend enters your code in time, you get {a} free and your friend gets {b} free.', 'terms' => 'Terms of the merchant referral code',
            'share' => "Try GetDropFlow. Enter my referral code within {h} hours after you join and we each get free months: {a} for me, {b} for you.\nCode: {c}\n{u}",
            'share_nohours' => "Try GetDropFlow. Enter my referral code after you join and we each get free months: {a} for me, {b} for you.\nCode: {c}\n{u}",
        ],
        'zh' => [
            'h' => '推荐码', 'lbl' => '推荐码或推广者 ID', 'btn' => '使用推荐码',
            'p' => '新用户？请在官网注册后 {h} 小时内填写朋友的推荐码，你们两位都能得到免费月数。不能和推广链接同时享受。',
            'p_nohours' => '新用户？请在官网注册后尽快填写朋友的推荐码，你们两位都能得到免费月数。不能和推广链接同时享受。',
            'invite' => '邀请好友', 'mine' => '你的推荐码', 'link' => '带你推荐码的链接', 'copy' => '复制分享文案', 'copied' => '已复制',
            'gets' => '朋友及时填了你的码：你得 {a} 个月免费，朋友得 {b} 个月免费。', 'terms' => '商家推荐码条款',
            'share' => "快来试试 GetDropFlow。加入后 {h} 小时内兑现我的推荐码，我们都能得到免费月数：我得 {a} 个月，你得 {b} 个月。\n推荐码：{c}\n{u}",
            'share_nohours' => "快来试试 GetDropFlow。加入后兑现我的推荐码，我们都能得到免费月数：我得 {a} 个月，你得 {b} 个月。\n推荐码：{c}\n{u}",
        ],
        'es' => [
            'h' => 'Código de recomendación', 'lbl' => 'Código de recomendación o ID de socio', 'btn' => 'Usar código',
            'p' => '¿Es nuevo? Introduzca el código de recomendación de un amigo dentro de las {h} horas siguientes a su registro en la web; ambos reciben meses gratis. No se puede combinar con un enlace de socio.',
            'p_nohours' => '¿Es nuevo? Introduzca el código de recomendación de un amigo poco después de registrarse en la web; ambos reciben meses gratis. No se puede combinar con un enlace de socio.',
            'invite' => 'Invitar a amigos', 'mine' => 'Su código', 'link' => 'Enlace con su código', 'copy' => 'Copiar el mensaje', 'copied' => 'Copiado',
            'gets' => 'Cuando un amigo introduce su código a tiempo, usted recibe {a} gratis y su amigo {b} gratis.', 'terms' => 'Términos del código de recomendación',
            'share' => "Pruebe GetDropFlow. Canjee mi código dentro de las {h} horas tras unirse y ambos recibimos meses gratis: {a} yo, {b} usted.\nCódigo: {c}\n{u}",
            'share_nohours' => "Pruebe GetDropFlow. Canjee mi código tras unirse y ambos recibimos meses gratis: {a} yo, {b} usted.\nCódigo: {c}\n{u}",
        ],
    ];

    /** N506-1: Spanish needs "1 mes" / "N meses" (never "mes(es)"); the other languages keep the bare number their texts already put a unit after. */
    private static function monthsLabel(string $lang, int $n): string
    {
        if ($lang === 'es') {
            return $n . ' ' . ($n === 1 ? 'mes' : 'meses');
        }
        if ($lang === 'en') {
            return $n . ' ' . ($n === 1 ? 'month' : 'months');
        }

        return (string) $n;
    }

    /** The message people copy and send, in the language asked for (numbers from the website). */
    public static function shareText(string $lang, array $info): string
    {
        $t = self::T[$lang] ?? self::T['en'];
        $key = $info['windowHours'] > 0 ? 'share' : 'share_nohours';

        return strtr($t[$key], ['{h}' => (string) $info['windowHours'], '{a}' => self::monthsLabel($lang, (int) $info['referrerMonths']), '{b}' => self::monthsLabel($lang, (int) $info['refereeMonths']), '{c}' => $info['code'], '{u}' => ReferralApi::signupUrl($lang, $info['code'])]);
    }

    /**
     * @param array{formAction:string,formKey:string,lang:string,idPrefix?:string,hours?:int,info?:array|null} $o formAction = the plugin's own POST address that calls ReferralClient::redeem
     */
    public static function render(array $o): string
    {
        $lang = isset(self::T[$o['lang']]) ? $o['lang'] : 'en';
        $t = self::T[$lang];
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id = preg_replace('/[^a-z0-9-]/i', '', (string) ($o['idPrefix'] ?? 'dkref')) ?: 'dkref';
        $info = $o['info'] ?? null;
        $hours = $info['windowHours'] ?? ($o['hours'] ?? 0);
        $blurb = $hours > 0 ? str_replace('{h}', (string) $hours, $t['p']) : $t['p_nohours'];
        $terms = '<a href="' . $e(ReferralApi::termsUrl($lang)) . '" target="_blank" rel="noopener noreferrer">' . $e($t['terms']) . '</a>';

        $html = '<div class="dk-referral" data-dk-referral="redeem"><form method="post" action="' . $e($o['formAction']) . '" autocomplete="off">'
            . '<input type="hidden" name="form_key" value="' . $e($o['formKey']) . '"/>'
            . '<label for="' . $id . '-code">' . $e($t['lbl']) . '</label> '
            . '<input type="text" id="' . $id . '-code" name="referral_code" maxlength="40" size="16" autocomplete="off"/> '
            . '<button type="submit" class="action-default">' . $e($t['btn']) . '</button>'
            . '<p class="dk-referral-note">' . $e($blurb) . ' ' . $terms . '</p></form></div>';

        if (is_array($info)) {
            $html .= self::renderInvite($lang, $info, $id);
        }

        return $html;
    }

    /**
     * The "Invite friends" block alone: my code, the link with it, what each side gets, and the copy-the-message button. Numbers come from the website.
     *
     * @param array{code:string,windowHours:int,referrerMonths:int,refereeMonths:int} $info
     */
    public static function renderInvite(string $lang, array $info, string $idPrefix = 'dkref'): string
    {
        $lang = isset(self::T[$lang]) ? $lang : 'en';
        $t = self::T[$lang];
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id = preg_replace('/[^a-z0-9-]/i', '', $idPrefix) ?: 'dkref';
        $terms = '<a href="' . $e(ReferralApi::termsUrl($lang)) . '" target="_blank" rel="noopener noreferrer">' . $e($t['terms']) . '</a>';
        $html = '';
        {
            $share = self::shareText($lang, $info);
            $link = ReferralApi::signupUrl($lang, $info['code']);
            $copy = "var b=this,t=document.getElementById('" . $id . "-share');t.select();"
                . "if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t.value).then(function(){var o=b.textContent;b.textContent=b.getAttribute('data-done');setTimeout(function(){b.textContent=o},2000)})}else{document.execCommand('copy')}return false;";
            $html .= '<div class="dk-referral" data-dk-referral="invite"><h3>' . $e($t['invite']) . '</h3>'
                . '<p>' . $e($t['mine']) . ': <strong class="dk-referral-code">' . $e($info['code']) . '</strong></p>'
                . '<p>' . $e($t['link']) . ': <a href="' . $e($link) . '" target="_blank" rel="noopener noreferrer">' . $e($link) . '</a></p>'
                . '<p class="dk-referral-note">' . $e(strtr($t['gets'], ['{a}' => self::monthsLabel($lang, (int) $info['referrerMonths']), '{b}' => self::monthsLabel($lang, (int) $info['refereeMonths'])])) . ' ' . $terms . '</p>'
                . '<textarea id="' . $id . '-share" readonly rows="4" cols="60" onclick="this.select()">' . $e($share) . '</textarea> '
                . '<button type="button" class="action-default" data-done="' . $e($t['copied']) . '" onclick="' . $e($copy) . '">' . $e($t['copy']) . '</button></div>';
        }

        return $html;
    }

    private const CARD = [
        'en' => ['h' => 'Invite friends and earn', 'code' => 'Your invite code', 'link' => 'Your invite link', 'promo' => 'Your promoter link', 'copy' => 'Copy', 'copied' => 'Copied', 'apply' => 'Become a promoter', 'pending' => 'Your promoter application is waiting for approval.', 'fold' => 'Show or hide', 'lvInvite' => 'Your invite level: %d of 3', 'lvPromo' => 'Your promoter level: %d', 'prog' => 'Friends invited: %d. %d more to reach level %d.', 'life' => 'Invite %2$d paying friends (paid %3$d+ months, second plan or higher) = free for life. Now %1$d of %2$d, %4$d to go.', 'lifeDone' => 'Level 4 reached: free for life.', 'shareH' => 'Share it with a friend', 'shareClose' => 'Close', 'msgL' => 'Message you can send to a friend', 'msg' => 'I use GetDropFlow for my store. Join with my invite code {c} and you get the level 1 benefit too: {u}', 'rules' => 'Promoter commission: a one-time (buy-out) plan earns a commission on the first payment only, renewals earn 0. For subscription plans, level 1 starts at 1 paying customer you bring.'],
        'zh' => ['h' => '邀请好友，得好处', 'code' => '你的邀请码', 'link' => '你的邀请链接', 'promo' => '你的推广链接', 'copy' => '复制', 'copied' => '已复制', 'apply' => '申请成为推广者', 'pending' => '你的推广者申请正在等待审核。', 'fold' => '展开或收起', 'lvInvite' => '你的邀请等级：第 %d 级（共 3 级）', 'lvPromo' => '你的推广等级：第 %d 级', 'prog' => '已邀请 %d 位，再邀请 %d 位解锁第 %d 级。', 'life' => '邀请 %2$d 位付费好友（付满 %3$d 个月、第二档及以上套餐）= 终身免费。目前 %1$d / %2$d 位，还差 %4$d 位。', 'lifeDone' => '已达第 4 档：终身免费。', 'shareH' => '分享给朋友', 'shareClose' => '关闭', 'msgL' => '可以直接发给朋友的话', 'msg' => '我的店铺在用 GetDropFlow。用我的邀请码 {c} 加入，你也能得到第 1 级的好处：{u}', 'rules' => '推广者佣金：买断套餐只在首次付款拿佣金，续费为 0；订阅套餐的起始等级门槛是 1（带来第 1 位付费客户即进第 1 级）。'],
        'es' => ['h' => 'Invite a amigos y gana', 'code' => 'Su código de invitación', 'link' => 'Su enlace de invitación', 'promo' => 'Su enlace de promotor', 'copy' => 'Copiar', 'copied' => 'Copiado', 'apply' => 'Hacerse promotor', 'pending' => 'Su solicitud de promotor está pendiente de aprobación.', 'fold' => 'Mostrar u ocultar', 'lvInvite' => 'Su nivel de invitación: %d de 3', 'lvPromo' => 'Su nivel de promotor: %d', 'prog' => 'Amigos invitados: %d. Faltan %d para el nivel %d.', 'life' => 'Invite a %2$d amigos de pago (con %3$d+ meses pagados, segundo plan o superior) = gratis de por vida. Ahora %1$d de %2$d, faltan %4$d.', 'lifeDone' => 'Nivel 4 logrado: gratis de por vida.', 'shareH' => 'Compártalo con un amigo', 'shareClose' => 'Cerrar', 'msgL' => 'Mensaje que puede enviar a un amigo', 'msg' => 'Uso GetDropFlow en mi tienda. Únete con mi código de invitación {c} y recibes también el beneficio del nivel 1: {u}', 'rules' => 'Comisión de promotor: un plan de pago único (compra definitiva) paga comisión solo en el primer pago; las renovaciones pagan 0. En los planes de suscripción, el nivel 1 empieza con 1 cliente de pago que usted traiga.'],
    ];

    /**
     * web/153: the small card at the top of a plugin's main pages: my invite code and link, the promoter link (or "apply" / "waiting"), each with a copy button, and under each the
     * "what you get" text the owner wrote on the website. Folded by default (one line + arrow); opens on click, the choice is remembered in this browser (localStorage dkRefCard); links follow the admin language, never a pop-up, never over a button. Every value is escaped.
     * '' when there is nothing to show.
     *
     * @param array{invite:array{code:string,url:string,benefit:array<string,string>},promoter:array{state:string,link:string,applyUrl:string,benefit:array<string,string>}|null}|null $cards from {@see ReferralClient::cards()}
     */
    public static function renderCard(string $lang, ?array $cards, string $idPrefix = 'dkrefcard', bool $happyMoment = false): string
    {
        if ($cards === null) {
            return '';
        }
        // web/393: zh / en / es words live here, the other 33 languages in ReferralCardWords; an unknown language shows English. The website only has zh / en / es pages, so links follow $ul, never the 33.
        $t = self::CARD[$lang] ?? ReferralCardWords::for($lang);
        if ($t === null) {
            $lang = 'en';
            $t = self::CARD['en'];
        }
        $ul = in_array($lang, ['zh', 'es'], true) ? $lang : 'en';
        $dir = in_array($lang, ReferralCardWords::RTL, true) ? ' dir="rtl"' : '';
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id = preg_replace('/[^a-z0-9-]/i', '', $idPrefix) ?: 'dkrefcard';
        $text = static fn (array $b): string => ($b[$lang] ?? '') !== '' ? $b[$lang] : ($b['en'] ?? '');
        $copyJs = static fn (string $target): string => "var b=this,t=document.getElementById('" . $target . "');t.select();if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t.value).then(function(){var o=b.textContent;b.textContent=b.getAttribute('data-done');setTimeout(function(){b.textContent=o},2000)})}else{document.execCommand('copy')}return false;";
        // N168-2: the website answers with /en/ links; show the page of the language of the admin (zh / en / es exist on the website), nothing else is touched
        $loc = static fn (string $u): string => preg_replace('#^(https://' . preg_quote(ReferralApi::HOST, '#') . ')/(?:en|zh|es)/#', '$1/' . $ul . '/', $u) ?? $u;
        // web/243: the same for every sentence that carries the server's /en/ link (the message box, the hidden "share it with a friend" box)
        $locText = static fn (string $s): string => preg_replace('#(https://' . preg_quote(ReferralApi::HOST, '#') . ')/(?:en|zh|es)/#', '$1/' . $ul . '/', $s) ?? $s;
        $row = function (string $label, string $value, string $field) use ($e, $t, $id, $copyJs): string {
            return '<p class="dk-referral-row" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px"><span class="dk-referral-label">' . $e($label) . '</span> '
                . '<input type="text" readonly id="' . $id . '-' . $field . '" value="' . $e($value) . '" size="34" style="min-width:0;max-width:100%;flex:1 1 180px;box-sizing:border-box" onclick="this.select()"/> '
                . '<button type="button" class="action-default" data-done="' . $e($t['copied']) . '" onclick="' . $e($copyJs($id . '-' . $field)) . '">' . $e($t['copy']) . '</button></p>';
        };
        $body = $row($t['code'], $cards['invite']['code'], 'code') . $row($t['link'], $loc($cards['invite']['url']), 'link');
        // web/187: the ready-made message for a friend (the server's words when it sends them, else the built-in one with the code and the link), always on the card, with a copy button
        $msgText = $text($cards['invite']['sharePrompt'] ?? []);
        // web/241: the server's words carry the /en/ link inside the sentence too; point that link at the admin's language like the link row above
        $msgText = $locText($msgText);
        if ($msgText === '') {
            $msgText = strtr($t['msg'], ['{c}' => $cards['invite']['code'], '{u}' => $loc($cards['invite']['url'])]);
        }
        $body .= '<p class="dk-referral-row dk-referral-msg" style="margin-bottom:2px"><span class="dk-referral-label">' . $e($t['msgL']) . '</span></p>'
            . '<p class="dk-referral-row"><textarea readonly id="' . $id . '-msg" rows="3" style="width:100%;max-width:100%;box-sizing:border-box" onclick="this.select()">' . $e($msgText) . '</textarea> '
            . '<button type="button" class="action-default" data-done="' . $e($t['copied']) . '" onclick="' . $e($copyJs($id . '-msg')) . '">' . $e($t['copy']) . '</button></p>';
        $lv = (int) ($cards['invite']['level'] ?? 0);
        if ($lv >= 1 && $lv <= 3) {
            $body .= '<p class="dk-referral-level"><strong>' . $e(sprintf($t['lvInvite'], $lv)) . '</strong></p>';
        }
        $pg = $cards['invite']['progress'] ?? null;
        if (is_array($pg)) {
            $body .= '<p class="dk-referral-progress">' . $e(sprintf($t['prog'], (int) $pg['invited'], (int) $pg['remaining'], (int) $pg['nextLevel'])) . '</p>';
        }
        $lf = $cards['invite']['lifetime'] ?? null;
        if (is_array($lf)) {
            $body .= '<p class="dk-referral-lifetime">' . $e($lf['granted'] === true ? $t['lifeDone'] : sprintf($t['life'], (int) $lf['count'], (int) $lf['threshold'], (int) $lf['months'], (int) $lf['remaining'])) . '</p>';
        }
        $b = $text($cards['invite']['benefit']);
        if ($b !== '') {
            $body .= '<p class="dk-referral-note">' . $e($b) . '</p>';
        }
        // web/188: the "share your result" card (only when the server made a card spec from the plugin's own numbers) and the one-time milestone prompt
        $mile = '';
        $sc = $cards['invite']['shareCard'] ?? null;
        if (is_array($sc)) {
            $body .= ShareCardBox::render($ul, $sc, $id);
            $mile = ShareCardBox::prompt($ul, $sc, $id);
        }
        $p = $cards['promoter'];
        if ($p !== null) {
            if ($p['state'] === 'active') {
                $body .= $row($t['promo'], $loc($p['link']), 'promo');
                $plv = (int) ($p['level'] ?? 0);
                if ($plv >= 1 && $plv <= 3) {
                    $body .= '<p class="dk-referral-level"><strong>' . $e(sprintf($t['lvPromo'], $plv)) . '</strong></p>';
                }
            } elseif ($p['state'] === 'pending') {
                $body .= '<p class="dk-referral-row">' . $e($t['pending']) . '</p>';
            } elseif ($p['applyUrl'] !== '') {
                $body .= '<p class="dk-referral-row"><a href="' . $e($loc($p['applyUrl'])) . '" target="_blank" rel="noopener noreferrer">' . $e($t['apply']) . '</a></p>';
            }
            $pb = $text($p['benefit']);
            if ($pb !== '') {
                $body .= '<p class="dk-referral-note">' . $e($pb) . '</p>';
            }
            $body .= '<p class="dk-referral-note dk-referral-rules">' . $e($t['rules']) . '</p>';
        }
        $key = 'dkRefCard';
        $restore = "(function(){var d=document.getElementById('" . $id . "');if(!d){return}try{if(window.localStorage&&window.localStorage.getItem('" . $key . "')==='open'){d.setAttribute('open','')}}catch(e){}d.addEventListener('toggle',function(){try{window.localStorage.setItem('" . $key . "',d.open?'open':'closed')}catch(e){}})})();";

        // web/186: the one-time "share it with a friend" prompt. The page says when a happy moment has just happened ($happyMoment: first sync, first profit worked out ...); it is shown once per browser, can be closed, and carries a copy button.
        $share = '';
        $sp = $cards['invite']['sharePrompt'] ?? null;
        if ($happyMoment && is_array($sp) && $text($sp) !== '') {
            $sid = $id . '-share';
            $skey = 'dkRefShare';
            $share = '<div id="' . $sid . '" class="dk-referral-share" style="display:none;margin:0 0 12px;padding:8px 12px;border:1px solid #d6d6d6;border-radius:6px;background:#f3f8ff;max-width:900px;box-sizing:border-box;overflow-wrap:anywhere"><p><strong>' . $e($t['shareH']) . '</strong></p>'
                . '<p><textarea readonly id="' . $sid . '-t" rows="3" style="width:100%;box-sizing:border-box" onclick="this.select()">' . $e($locText($text($sp))) . '</textarea></p>'
                . '<p><button type="button" class="action-default" data-done="' . $e($t['copied']) . '" onclick="' . $e($copyJs($sid . '-t')) . '">' . $e($t['copy']) . '</button> '
                . '<button type="button" class="action-default" onclick="' . $e("var d=document.getElementById('" . $sid . "');d.style.display='none';try{window.localStorage.setItem('" . $skey . "','seen')}catch(e){}return false;") . '">' . $e($t['shareClose']) . '</button></p></div>'
                . '<script>' . "(function(){var d=document.getElementById('" . $sid . "');if(!d){return}var seen=false;try{seen=window.localStorage.getItem('" . $skey . "')==='seen'}catch(e){}if(!seen){d.style.display='block';try{window.localStorage.setItem('" . $skey . "','seen')}catch(e){}}})();" . '</script>';
        }

        return $share . $mile . '<details class="dk-referral-card" id="' . $id . '"' . $dir . ' data-dk-referral="card" style="margin:0 0 12px;padding:8px 12px;border:1px solid #d6d6d6;border-radius:6px;background:#fafafa;box-sizing:border-box;width:100%;max-width:900px;overflow-wrap:anywhere">'
            . '<summary style="cursor:pointer;font-size:18px;line-height:1.4;font-weight:700;color:#1a1a1a;max-width:100%;overflow-wrap:anywhere" title="' . $e($t['fold']) . '">' . $e($t['h']) . '</summary>' . $body . '</details>'
            . '<script>' . $restore . '</script>';
    }
}

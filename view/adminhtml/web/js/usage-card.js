/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 * The "Usage statistics" card on the settings page (download edition only). Talks only to the shop's own admin.
 */
define(['jquery'], function ($) {
    'use strict';

    return function (config, element) {
        var $root = $(element),
            t = config.texts,
            preview = config.preview,
            message = '',
            busy = false,
            render,
            run;

        /**
         * Draws the card.
         */
        render = function () {
            var $pre = $('<pre></pre>').text(preview),
                $details = $('<details></details>')
                    .append($('<summary></summary>').text(t.view))
                    .append($pre),
                $button = $('<button type="button" class="action-default scalable"></button>')
                    .text(busy ? t.working : t.checkNow).prop('disabled', busy).on('click', function () {
                        run();
                    });

            $root.empty()
                .append($('<p></p>').text(t.blurb))
                .append($('<p></p>').text(t.switch))
                .append($details)
                .append($('<p></p>').append($button))
                .append($('<p class="gdf-fsb-result"></p>').text(message));
        };

        /**
         * Sends one check-in now and shows the answer.
         */
        run = function () {
            busy = true;
            message = '';
            render();
            $.ajax({
                url: config.url,
                type: 'POST',
                dataType: 'json',
                data: {op: 'usage', 'form_key': config.formKey}
            }).done(function (data) {
                message = t['r_' + data.result] || '';
                preview = data.preview || preview;
            }).fail(function () {
                message = t['r_failed'];
            }).always(function () {
                busy = false;
                render();
            });
        };

        render();
    };
});

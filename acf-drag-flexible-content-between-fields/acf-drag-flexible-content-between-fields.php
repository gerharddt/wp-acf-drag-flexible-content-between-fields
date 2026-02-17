<?php
/**
 * ACF Drag Flexible Content Between Fields
 *
 * Plugin Name: ACF Drag Flexible Content Between Fields
 * Plugin URI:  https://wordpress.org/plugins/acf-drag-flexible-content-between-fields/
 * Description: Adds the ability to drag and drop flexible content layouts between fields.
 * Version:     1.0.0
 * Author:      Gerhard
 * Author URI:  https://github.com/gerharddt
 * License:     GPLv2 or later
 * License URI: http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: acf-drag-flexible-content-between-fields
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU
 * General Public License version 2, as published by the Free Software Foundation. You may NOT assume
 * that you can use any other version of the GPL.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without
 * even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * 
 * Tested on:
 * WordPress Version: 6.9.1
 * ACF Pro Version: 6.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Invalid request.' );
}

add_action('acf/input/admin_footer', function () { ?>
    <script type="text/javascript">

        (function($) {

            acf.add_action('ready', function($el){
                $(".acf-flexible-content .values").sortable({
                    connectWith: ".acf-flexible-content .values",
                    start: function(event, ui) {
                        acf.do_action('sortstart', ui.item, ui.placeholder);
                    },
                    stop: function(event, ui) {
                        acf.do_action('sortstop', ui.item, ui.placeholder);
                        $(this).find('.mce-tinymce').each(function() {
                            tinyMCE.execCommand('mceRemoveControl', true, $(this).attr('id'));
                            tinyMCE.execCommand('mceAddControl', true, $(this).attr('id'));
                        });
                    }
                });

                $(".acf-repeater .acf-flexible-content").sortable({
                    connectWith: ".acf-repeater .acf-flexible-content",
                    start: function(event, ui) {
                        acf.do_action('sortstart', ui.item, ui.placeholder);
                    },
                    stop: function(event, ui) {
                        acf.do_action('sortstop', ui.item, ui.placeholder);
                    }
                });
            });

            acf.add_action('sortstop', function ($el) {
                // $el is the dragged layout element (.layout)

                // 1. Identify context
                var $flexFieldWrapper = $el.closest('.acf-field'); 
                var $repeaterRow = $el.closest('.acf-row');
                var $repeaterWrapper = $repeaterRow.closest('.acf-field');

                if ($repeaterWrapper.length && $flexFieldWrapper.length) {
                    var column_num = $repeaterRow.attr('data-id');

                    // Keys to identify in the name attribute path
                    var repeaterKey = $repeaterWrapper.attr('data-key'); 
                    var repeaterName = $repeaterWrapper.attr('data-name'); 
                    
                    var flexKey = $flexFieldWrapper.attr('data-key');
                    var flexName = $flexFieldWrapper.attr('data-name');

                    // Helper to replace the index followiing a key segment
                    var replaceIndexAfterKey = function(currentName, key, newIndex) {
                        if (!key || !currentName) return currentName;
                        // Escape key for regex
                        var safeKey = key.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
                        // Regex: look for [key] followed by [old_index]
                        // We replace [old_index] with [newIndex]
                        var regex = new RegExp('(\\[' + safeKey + '\\])(\\[[^\\]]+\\])');
                        if (currentName.match(regex)) {
                            return currentName.replace(regex, '$1[' + newIndex + ']');
                        }
                        return currentName;
                    };

                    // Loop through layouts within the flexible content field to update indices
                    // We target the immediate child .values > .layout to avoid nested flexible contents
                    $flexFieldWrapper.find('.acf-flexible-content').first().children('.values').children('.layout').each(function(layoutIndex) {
                        var $layout = $(this);
                        
                        // Update layout order number display
                        $layout.find('.acf-fc-layout-order').first().html(layoutIndex + 1);

                        // Loop through input fields within each layout
                        $layout.find('[name^="acf[field_"]').each(function() {
                            var $input = $(this);
                            var name = $input.attr('name');
                            if (!name) return;

                            var newName = name;

                            // 1. Update Repeater Row Index
                            if (repeaterKey && newName.indexOf('[' + repeaterKey + ']') !== -1) {
                                newName = replaceIndexAfterKey(newName, repeaterKey, column_num);
                            } else if (repeaterName && newName.indexOf('[' + repeaterName + ']') !== -1) {
                                newName = replaceIndexAfterKey(newName, repeaterName, column_num);
                            }
                            
                            // 2. Update Layout Index
                            if (flexKey && newName.indexOf('[' + flexKey + ']') !== -1) {
                                newName = replaceIndexAfterKey(newName, flexKey, layoutIndex);
                            } else if (flexName && newName.indexOf('[' + flexName + ']') !== -1) {
                                newName = replaceIndexAfterKey(newName, flexName, layoutIndex);
                            }

                            if (newName !== name) {
                                $input.attr('name', newName);
                            }
                        });
                        
                        // Trigger click on selected buttons to activate conditional logic
                        $layout.find('.acf-button-group label.selected').trigger('click');
                    });
                }
            });

        })(jQuery);

        function GetSubstringIndex(str, substring, n) {
            var times = 0, index = null;
            while (times < n && index !== -1) {
                index = str.indexOf(substring, index + 1);
                times++;
            }
            return index;
        }

    </script>
    <?php
});
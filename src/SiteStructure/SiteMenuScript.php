<?php

namespace Hexa\PluginCore\SiteStructure;

/** The script functions that draw the menus on the page screen; SiteStructureScriptRenderer prints them inside its own script. */
final class SiteMenuScript {
    /** The functions as script text. */
    public static function functions(): string {
        return <<<'JS'
            function parentOptions(menus) {
                var html = '<option value="0" data-menu-id="0">Top level</option>';
                $.each(menus || [], function(_, row) {
                    var menu = row.menu || {};
                    $.each(row.items || [], function(__, item) {
                        html += '<option value="' + escapeHtml(item.id) + '" data-menu-id="' + escapeHtml(menu.id) + '">' + escapeHtml((menu.name || "") + ': ' + (item.label || item.title || "")) + '</option>';
                    });
                });
                return html;
            }

            function menuOptions(menus) {
                if (!menus || !menus.length) return '<option value="">No menus found</option>';
                var html = "";
                $.each(menus, function(_, row) {
                    var menu = row.menu || {};
                    html += '<option value="' + escapeHtml(menu.id) + '">' + escapeHtml(menu.name || "") + '</option>';
                });
                return html;
            }

            function inventoryTable(menus) {
                if (!menus || !menus.length) {
                    return '<p class="hpc-menu-inventory-empty" style="color:#666;margin:0;">No WordPress menus exist yet. Create the required menus above.</p>';
                }
                var tableClass = escapeHtml(cfg.tableClass || "widefat striped");
                var html = '<table class="' + tableClass + ' hpc-menu-inventory-table"><thead><tr><th style="width:24%;">Menu</th><th>Items</th><th style="width:20%;">Actions</th></tr></thead><tbody>';
                $.each(menus, function(_, row) {
                    var menu = row.menu || {};
                    html += '<tr><td><strong>' + escapeHtml(menu.name || "") + '</strong><div><code>' + escapeHtml(menu.slug || "") + '</code></div></td><td>';
                    if (!row.items || !row.items.length) {
                        html += '<span style="color:#6b7280;">No items</span>';
                    } else {
                        $.each(row.items, function(__, item) {
                            html += '<div style="margin-bottom:3px;"><code>#' + escapeHtml(item.id) + '</code> ' + escapeHtml(item.label || item.title || "") + '</div>';
                        });
                    }
                    html += '</td><td><a class="button button-small" href="' + escapeHtml(menu.edit_url || "#") + '" target="_blank" rel="noopener">Edit</a> ';
                    html += '<button type="button" class="button button-small hpc-delete-navigation-menu" data-menu-id="' + escapeHtml(menu.id) + '" data-menu-name="' + escapeHtml(menu.name || "") + '">Delete</button></td></tr>';
                });
                html += '</tbody></table>';
                return html;
            }

            function renderMenuInventory(data) {
                var menus = data && data.menus ? data.menus : [];
                var hasMenus = menus.length > 0;
                $root.find(".hpc-menu-inventory-wrap").html(inventoryTable(menus));
                $root.find(".hpc-custom-item-menu,.hpc-attach-menu,.hpc-structure-menu").each(function() {
                    var $select = $(this);
                    var oldValue = $select.val();
                    $select.html(menuOptions(menus));
                    if (oldValue && $select.find('option[value="' + oldValue + '"]').length) $select.val(oldValue);
                    $select.prop("disabled", !hasMenus);
                });
                $root.find(".hpc-custom-item-parent,.hpc-attach-parent-item,.hpc-structure-parent").each(function() {
                    var $select = $(this);
                    var oldValue = $select.val() || "0";
                    $select.html(parentOptions(menus));
                    if ($select.find('option[value="' + oldValue + '"]').length) $select.val(oldValue);
                    $select.prop("disabled", !hasMenus);
                });
                $root.find(".hpc-create-menu-item,.hpc-attach-menu-structure,.hpc-attach-page-to-menu-item,.hpc-custom-item-title,.hpc-custom-item-url").prop("disabled", !hasMenus);
                $root.find(".hpc-attach-menu,.hpc-custom-item-menu,.hpc-structure-menu").trigger("change");
            }

JS;
    }
}

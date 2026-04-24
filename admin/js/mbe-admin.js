/**
 * Market Behavior Engine – Admin JavaScript
 * Version: 1.0.0
 */
(function ($) {
    'use strict';

    /* ================================================================
       ONGLET PRODUIT – Comportement
    ================================================================ */
    var MbeAdmin = {

        init: function () {
            this.bindBehaviorSwitch();
            this.bindPriceModeSwitch();
            this.bindUnitToggle();
            this.bindIngredientsManager();
            this.bindStrategies();
            this.initColorPreviews();
            this.initTemplateSelector();
        },

        /**
         * Gestion des interactions UI pour les stratégies de tarification
         */
        bindStrategies: function () {
            // Afficher / Masquer les paramètres de la stratégie quand on coche
            $(document).on('change', '.mbe-strategy-toggle', function () {
                var targetId = $(this).data('target');
                if ($(this).is(':checked')) {
                    $('#' + targetId).slideDown(200);
                } else {
                    $('#' + targetId).slideUp(200);
                }
            });

            // Ajouter un palier
            $(document).on('click', '.mbe-add-tier', function () {
                var $list = $(this).siblings('.mbe-tiers-list');
                var prefix = $(this).data('prefix');
                var idx = $list.find('.mbe-tier-row').length;
                var $row = $('\
                    <div class="mbe-tier-row">\
                        <input type="number" name="' + prefix + '[tiers][' + idx + '][qty]" value="1" step="0.01" placeholder="Qté" style="flex:1; min-width:0;" />\
                        <input type="number" name="' + prefix + '[tiers][' + idx + '][price]" value="" step="1" placeholder="Prix" style="width:100px; flex-shrink:0;" />\
                        <button type="button" class="button mbe-remove-tier" title="Supprimer" style="flex-shrink:0; padding:0 8px;">✕</button>\
                    </div>\
                ');
                $list.append($row);
            });

            // Supprimer un palier ou une variante
            $(document).on('click', '.mbe-remove-tier, .mbe-remove-variant', function () {
                $(this).closest('.mbe-tier-row, .mbe-variant-row, tr').remove();
            });

            // Ajouter une variante
            $(document).on('click', '.mbe-add-variant', function () {
                var $list = $(this).siblings('.mbe-variants-list');
                var prefix = $(this).data('prefix');
                var idx = $list.find('.mbe-variant-row').length;
                var $row = $('\
                    <div class="mbe-variant-row">\
                        <input type="hidden" name="' + prefix + '[' + idx + '][id]" value="" />\
                        <input type="text" list="mbe_variant_presets" name="' + prefix + '[' + idx + '][label]" value="" placeholder="Libellé (ex: 1 Tas)" style="flex:1; min-width:0;" />\
                        <input type="number" name="' + prefix + '[' + idx + '][price]" value="" step="1" placeholder="Prix" style="width:100px; flex-shrink:0;" />\
                        <button type="button" class="button mbe-remove-variant" title="Supprimer" style="flex-shrink:0; padding:0 8px;">✕</button>\
                    </div>\
                ');
                $list.append($row);
            });
        },

        /**
         * Toggle les champs units selon la checkbox "Activer la vente par unité".
         */
        bindUnitToggle: function () {
            var $checkbox = $('#mbe_unit_enabled');
            var $fields   = $('#mbe_unit_fields');

            function toggle() {
                if ($checkbox.is(':checked')) {
                    $fields.slideDown(200);
                } else {
                    $fields.slideUp(200);
                }
            }

            $checkbox.on('change', toggle);
        },

        /**
         * Affiche / cache les sections selon le comportement sélectionné.
         */
        bindBehaviorSwitch: function () {
            var $select = $('#mbe_behavior');

            function toggle() {
                var val = $select.val();
                $('#mbe_section_strategies').hide();
                $('#mbe_section_meal').hide();
                if (val === 'market') {
                    $('#mbe_section_strategies').slideDown(220);
                } else if (val === 'meal') {
                    $('#mbe_section_meal').slideDown(220);
                }
            }

            $select.on('change', toggle);
        },

        /**
         * Affiche / cache les champs selon le mode de prix.
         */
        bindPriceModeSwitch: function () {
            var $modeSelect = $('#mbe_price_mode');

            function toggle() {
                if ($modeSelect.val() === 'presets') {
                    $('.mbe-presets-row').slideDown(180);
                } else {
                    $('.mbe-presets-row').slideUp(180);
                }
            }

            $modeSelect.on('change', toggle);
        },

        /* ================================================================
           GESTION DES INGRÉDIENTS
        ================================================================ */
        bindIngredientsManager: function () {
            var self = this;
            var $table = $('#mbe_ingredients_table');
            var $body  = $('#mbe_ingredients_body');
            var $addBtn = $('#mbe_add_ingredient');

            // Ajouter une ligne
            $addBtn.on('click', function () {
                var idx   = 'new_' + Date.now();
                var tmpl  = $('#tmpl-mbe-ingredient-row').html();
                
                // Si le template n'existe pas, on abandonne
                if (!tmpl) return;
                
                // Remplacer le placeholder par le véritable index
                var html  = tmpl.replace(/MBE_INDEX_PLACEHOLDER/g, idx);
                var $row  = $(html);
                
                $body.append($row);
                self.initrowSearch($row, idx);
                $row.hide().slideDown(220);
            });

            // Supprimer une ligne
            $body.on('click', '.mbe-remove-ingredient', function () {
                $(this).closest('.mbe-ingredient-row').slideUp(180, function () {
                    $(this).remove();
                    self.reindexRows();
                });
            });

            // Changer de produit
            $body.on('click', '.mbe-pick-product', function () {
                var $row = $(this).closest('.mbe-ingredient-row');
                self.openProductPicker($row);
            });

            // Init: charger le picker sur les lignes existantes
            $body.find('.mbe-ingredient-row').each(function (idx) {
                self.initrowSearch($(this), idx);
            });
        },

        /**
         * Réindexe les noms des champs du tableau.
         */
        reindexRows: function () {
            $('#mbe_ingredients_body .mbe-ingredient-row').each(function (newIdx) {
                var $row = $(this);
                // Update names
                $row.find('[name]').each(function () {
                    var name = $(this).attr('name');
                    if (name) {
                        $(this).attr('name', name.replace(/mbe_ingredients\[[^\]]+\]/, 'mbe_ingredients[' + newIdx + ']'));
                    }
                });
                // Update strategy prefixes for the add-variant buttons
                $row.find('.mbe-add-variant').each(function() {
                    var prefix = $(this).data('prefix');
                    if (prefix) {
                        $(this).data('prefix', prefix.replace(/mbe_ingredients\[[^\]]+\]/, 'mbe_ingredients[' + newIdx + ']'));
                        $(this).attr('data-prefix', prefix.replace(/mbe_ingredients\[[^\]]+\]/, 'mbe_ingredients[' + newIdx + ']'));
                    }
                });
            });
        },

        /**
         * Ouvre un mini-picker produit (recherche AJAX).
         */
        openProductPicker: function ($row) {
            var self = this;

            // Si un picker existe déjà, le fermer
            $('.mbe-product-picker-popup').remove();

            var $popup = $('\
                <div class="mbe-product-picker-popup">\
                    <h4>Rechercher un produit</h4>\
                    <input type="text" class="mbe-search-input" placeholder="Nom du produit..." />\
                    <div class="mbe-search-results"></div>\
                    <button type="button" class="mbe-close-picker button" style="margin-top:12px; width:100%;">Annuler</button>\
                </div>\
                <div class="mbe-backdrop"></div>\
            ');

            $('body').append($popup);

            var $input   = $popup.find('.mbe-search-input');
            var $results = $popup.find('.mbe-search-results');
            var searchTimer;

            $input.focus();

            $input.on('input', function () {
                clearTimeout(searchTimer);
                var q = $(this).val().trim();
                if (q.length < 2) { $results.empty(); return; }

                searchTimer = setTimeout(function () {
                    $.get(mbeAdminData.ajax_url, {
                        action: 'mbe_search_ingredients',
                        nonce:  mbeAdminData.nonce,
                        q:      q
                    }, function (res) {
                        $results.empty();
                        if (res.results && res.results.length) {
                            res.results.forEach(function (item) {
                                $('<div class="mbe-result-item">\
                                    <strong>' + item.name + '</strong>\
                                    <small>' + item.price.toFixed(0) + ' ' + (mbeAdminData.currency || '') + '</small>\
                                </div>').on('click', function () {
                                    $row.find('.mbe-ingredient-id').val(item.id);
                                    $row.find('.mbe-ingredient-name').val(item.name);
                                    $row.find('.mbe-ingredient-display').html('<strong>' + item.name + '</strong>');
                                    $popup.remove();
                                    $('.mbe-backdrop').remove();
                                }).appendTo($results);
                            });
                        } else {
                            $results.html('<p style="padding:12px; color:#9ca3af; font-size:13px; text-align:center;">Aucun résultat</p>');
                        }
                    });
                }, 350);
            });

            $popup.find('.mbe-close-picker, .mbe-backdrop').on('click', function () {
                $popup.remove();
                $('.mbe-backdrop').remove();
            });
        },

        /**
         * Initialise la recherche sur une ligne existante (placeholder).
         */
        initrowSearch: function ($row, idx) {
            // La logique picker est déjà gérée par bindIngredientsManager
        },

        /* ================================================================
           COLOR PREVIEWS – Page de réglages
        ================================================================ */
        initColorPreviews: function () {
            $('input[type="color"]').each(function () {
                var $input = $(this);
                var $preview = $input.next('.mbe-color-preview');
                $input.on('input change', function () {
                    $preview.css('background', $(this).val());
                    // Mettre à jour l'aperçu live
                    MbeAdmin.updateLivePreview();
                });
            });
        },

        /**
         * Met à jour l'aperçu en direct depuis les réglages.
         */
        updateLivePreview: function () {
            var primary = $('#mbe_primary_color').val() || '#f59e0b';
            var font    = $('#mbe_font_family').val() || 'Inter';
            var currency = mbeAdminData.currency || '';

            $('#mbePreviewBtn').css('background', primary);
            $('#mbePreviewCurrency').text(currency);

            $('<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=' + font.replace(/ /g, '+') + '&display=swap">')
                .appendTo('head');
        },

        initTemplateSelector: function() {
            $(document).on('click', '.mbe-template-option', function() {
                $('.mbe-template-option').removeClass('is-selected');
                $(this).addClass('is-selected');
                $(this).find('input[type="radio"]').prop('checked', true);
            });
        }
    };

    // Initialisation
    $(document).ready(function () {
        MbeAdmin.init();
    });

})(jQuery);

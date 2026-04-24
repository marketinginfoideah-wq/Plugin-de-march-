/**
 * Market Behavior Engine – Public JavaScript
 * Version: 1.0.0
 */
(function ($) {
    'use strict';

    var MBE = {

        init: function () {
            this.initTabs();
            this.initLinearStrategy();
            this.initFreeBudgetStrategy();
            this.initTieredAndVariantsStrategy();
            this.initMarketUI();
            this.initMealUI();
            this.initWizard();
            this.hookAddToCart();
        },

        /* ================================================================
           TABS STRATEGIES
        ================================================================ */
        initTabs: function () {
            var self = this;

            // Tabs pour Produit Marché
            $('.mbe-market-ui').on('click', '.mbe-tab-btn', function () {
                var $btn = $(this);
                if ($btn.hasClass('mbe-tab-active')) return;
                
                var $ui = $btn.closest('.mbe-market-ui');
                $ui.find('.mbe-tab-btn').removeClass('mbe-tab-active');
                $btn.addClass('mbe-tab-active');
                
                var targetId = $btn.data('target');
                var stratId = $btn.data('strategy-id');
                
                $ui.find('.mbe-strategy-panel').hide();
                $ui.find('#' + targetId).fadeIn(250);
                $ui.find('#mbe_strategy_id').val(stratId);
                
                $(document).trigger('mbe_strategy_changed', [stratId, $ui]);
            });

            // Tabs pour Ingrédients (Repas)
            $('.mbe-meal-ui').on('click', '.mbe-ing-tab-btn', function () {
                var $btn = $(this);
                var $parent = $btn.closest('.mbe-ingredient-strategies');
                if ($btn.hasClass('mbe-tab-active')) return;
                
                $parent.find('.mbe-ing-tab-btn').removeClass('mbe-tab-active');
                $btn.addClass('mbe-tab-active');
                
                var targetId = $btn.data('target');
                var stratId = $btn.data('strategy-id');
                
                $parent.find('.mbe-ing-strategy-panel').hide();
                $parent.find('#' + targetId).fadeIn(250);
                $parent.find('.mbe-ing-active-strategy').val(stratId);
                
                var $ui = $btn.closest('.mbe-meal-ui');
                self.updateMealTotal($ui, parseInt($('#mbe_persons').val()) || 1);
            });
        },

        /* ================================================================
           STRATÉGIE LINÉAIRE (Vente par unité)
        ================================================================ */
        initLinearStrategy: function () {
            var self = this;
            $(document).on('click', '.mbe-linear-minus', function () {
                var $input = $(this).siblings('.mbe-unit-qty-wrapper').find('.mbe-linear-input');
                var step   = parseFloat($input.attr('step'))  || 1;
                var min    = parseFloat($input.attr('min'))   || 0;
                var cur    = parseFloat($input.val())         || 0;
                var next   = Math.max( min, parseFloat( (cur - step).toFixed(4) ) );
                $input.val(next).trigger('input');
            });

            $(document).on('click', '.mbe-linear-plus', function () {
                var $input = $(this).siblings('.mbe-unit-qty-wrapper').find('.mbe-linear-input');
                var step   = parseFloat($input.attr('step'))  || 1;
                var max    = parseFloat($input.attr('max'))   || 9999;
                var cur    = parseFloat($input.val())         || 0;
                var next   = Math.min( max, parseFloat( (cur + step).toFixed(4) ) );
                $input.val(next).trigger('input');
            });

            $(document).on('input change', '.mbe-linear-input', function () {
                self.triggerMealCalculation($(this));
            });
        },

        /* ================================================================
           STRATÉGIE BUDGET LIBRE
        ================================================================ */
        initFreeBudgetStrategy: function () {
            var self = this;

            $(document).on('click', '.mbe-budget-minus', function () {
                var $input = $(this).siblings('.mbe-input-container').find('.mbe-budget-input');
                var step   = parseFloat($input.attr('step'))  || 1;
                var min    = parseFloat($input.attr('min'))   || 0;
                var cur    = parseFloat($input.val())         || 0;
                var next   = Math.max( min, parseFloat( (cur - step).toFixed(4) ) );
                $input.val(next).trigger('input');
            });

            $(document).on('click', '.mbe-budget-plus', function () {
                var $input = $(this).siblings('.mbe-input-container').find('.mbe-budget-input');
                var step   = parseFloat($input.attr('step'))  || 1;
                var cur    = parseFloat($input.val())         || 0;
                var next   = parseFloat( (cur + step).toFixed(4) );
                $input.val(next).trigger('input');
            });

            $(document).on('click', '.mbe-strategy-ui-free-budget .mbe-preset-btn', function () {
                var val = parseFloat($(this).data('value'));
                var $input = $(this).closest('.mbe-strategy-ui-free-budget').find('.mbe-budget-input');
                $input.val(val).trigger('input');
            });

            $(document).on('input change', '.mbe-budget-input', function () {
                var $valDiv = $(this).closest('.mbe-strategy-ui-free-budget').find('.mbe-budget-validation');
                var minPrice = parseFloat($(this).attr('min')) || 0;
                var priceStep = parseFloat($(this).attr('step')) || 0;
                self.validateMarketPrice($(this), $valDiv, minPrice, priceStep);
                self.triggerMealCalculation($(this));
            });
        },

        validateMarketPrice: function ($input, $val, minPrice, priceStep) {
            var price  = parseFloat($input.val()) || 0;
            var error  = '';

            if (price <= 0) {
                error = mbeData.i18n.amount_required;
            } else if (minPrice > 0 && price < minPrice) {
                error = mbeData.i18n.min_price_error + ' (Min: ' + minPrice.toLocaleString('fr-FR') + ' ' + mbeData.currency + ')';
            } else if (priceStep > 0) {
                var reminder = (price - (minPrice || 0)) % priceStep;
                if (reminder > 0.001) {
                    error = 'Le montant doit être un multiple de ' + priceStep.toLocaleString('fr-FR') + ' ' + mbeData.currency;
                }
            }

            $val.stop(true);
            if (error) {
                $input.addClass('mbe-error');
                $val.removeClass('mbe-success').addClass('mbe-error').text('⚠ ' + error).fadeIn(180);
            } else if (price > 0) {
                $input.removeClass('mbe-error');
                $val.removeClass('mbe-error').addClass('mbe-success')
                    .text('✓ ' + price.toLocaleString('fr-FR') + ' ' + mbeData.currency).fadeIn(180);
            } else {
                $input.removeClass('mbe-error');
                $val.fadeOut(180);
            }
        },

        /* ================================================================
           PALIERS & VARIANTES STRATEGY
        ================================================================ */
        initTieredAndVariantsStrategy: function() {
            var self = this;
            $(document).on('change', '.mbe-strategy-ui-tiered input[type="radio"], .mbe-strategy-ui-variants input[type="radio"]', function () {
                self.triggerMealCalculation($(this));
            });
        },

        updateMarketPrice: function ($ui) {
            var stratId = $ui.find('#mbe_strategy_id').val();
            var $stratPanel = $ui.find('#mbe_strat_ui_' + stratId);
            var price = 0;

            if (stratId === 'free_budget') {
                price = parseFloat($stratPanel.find('.mbe-budget-input').val()) || 0;
            } else if (stratId === 'linear') {
                var basePrice = parseFloat($stratPanel.find('.mbe-strategy-ui-linear').data('base-price')) || 0;
                var qty = parseFloat($stratPanel.find('.mbe-linear-input').val()) || 1;
                price = basePrice * qty;
            } else if (stratId === 'tiered' || stratId === 'variants') {
                price = parseFloat($stratPanel.find('input[type="radio"]:checked').data('price')) || 0;
            }

            // Sync WC price
            var $wcPrice = $('.summary .price .woocommerce-Price-amount bdi');
            if (!$wcPrice.length) $wcPrice = $('.summary .price .woocommerce-Price-amount');
            if ($wcPrice.length && price > 0) {
                var formatted = this.formatPrice(price);
                $wcPrice.contents().filter(function() {
                    return this.nodeType === 3 && this.nodeValue.trim() !== '';
                }).each(function() {
                    this.nodeValue = this.nodeValue.match(/^\s/) ? ' ' + formatted : formatted + ' ';
                });
            }
        },

        triggerMealCalculation: function($el) {
            var $mealUi = $el.closest('.mbe-meal-ui');
            if ($mealUi.length) {
                var $item = $el.closest('.mbe-ingredient-item');
                this.updateIngredientLinePrice($item);
                this.updateMealTotal($mealUi, parseInt($('#mbe_persons').val()) || 1);
            } else {
                var $marketUi = $el.closest('.mbe-market-ui');
                if ($marketUi.length) {
                    this.updateMarketPrice($marketUi);
                }
            }
        },

        /* ================================================================
           GENERAL MARKET UI
        ================================================================ */
        initMarketUI: function () {
            // Pas de script spécial car la logique est gérée par tab & strat
        },

        /* ================================================================
           PRODUIT REPAS – Sélecteur personnes + ingrédients
        ================================================================ */
        initMealUI: function () {
            var $ui = $('.mbe-meal-ui');
            if (!$ui.length) return;

            var self       = this;
            var maxPersons = parseInt($ui.data('max-persons')) || 10;
            var $personsVal = $('#mbe_persons_value');
            var $personsInput = $('#mbe_persons');

            // Stepper personnes
            $ui.find('.mbe-persons-minus').on('click', function () {
                var current = parseInt($personsInput.val()) || 1;
                if (current > 1) {
                    var next = current - 1;
                    $personsInput.val(next);
                    $personsVal.text(next);
                    self.updateMealTotal($ui, next);
                    self.animateValue($personsVal);
                }
                $(this).prop('disabled', parseInt($personsInput.val()) <= 1);
                $ui.find('.mbe-persons-plus').prop('disabled', false);
            });

            $ui.find('.mbe-persons-plus').on('click', function () {
                var current = parseInt($personsInput.val()) || 1;
                if (current < maxPersons) {
                    var next = current + 1;
                    $personsInput.val(next);
                    $personsVal.text(next);
                    self.updateMealTotal($ui, next);
                    self.animateValue($personsVal);
                }
                $(this).prop('disabled', parseInt($personsInput.val()) >= maxPersons);
                $ui.find('.mbe-persons-minus').prop('disabled', false);
            });

            // Changement d'ingrédient coché/décoché
            $ui.on('change', '.mbe-ingredient-checkbox', function () {
                var $item = $(this).closest('.mbe-ingredient-item');
                if ($(this).is(':checked')) {
                    $item.removeClass('mbe-ingredient--unchecked');
                } else {
                    $item.addClass('mbe-ingredient--unchecked');
                }
                var persons = parseInt($personsInput.val()) || 1;
                self.updateMealTotal($ui, persons);
            });

            // Init state
            $ui.find('.mbe-ingredient-checkbox').each(function () {
                if (!$(this).is(':checked')) {
                    $(this).closest('.mbe-ingredient-item').addClass('mbe-ingredient--unchecked');
                }
            });

            // Cocher par défaut la première option (radio) des paliers et variantes
            $ui.find('.mbe-strategy-ui-tiered, .mbe-strategy-ui-variants').each(function() {
                var $radios = $(this).find('input[type="radio"]');
                if ($radios.length && !$radios.filter(':checked').length) {
                    $radios.first().prop('checked', true);
                }
            });

            // Calcul initial des lignes
            $ui.find('.mbe-ingredient-item').each(function() {
                self.updateIngredientLinePrice($(this));
            });

            self.updateMealTotal($ui, parseInt($personsInput.val()) || 1);
        },

        updateIngredientLinePrice: function($item) {
            var stratId = $item.find('.mbe-ing-active-strategy').val();
            var pid = $item.data('product-id');
            var qtyPP = parseFloat($item.data('qty-per-person')) || 1;
            var persons = parseInt($('#mbe_persons').val()) || 1;
            var $stratPanel = $item.find('#mbe_ing_' + pid + '_strat_' + stratId);
            var baseLinePrice = 0;

            if (stratId === 'linear') {
                var basePrice = parseFloat($stratPanel.find('.mbe-strategy-ui-linear').data('base-price')) || 0;
                var qty = parseFloat($stratPanel.find('.mbe-linear-input').val()) || 0;
                baseLinePrice = basePrice * qty;
            } else if (stratId === 'free_budget') {
                baseLinePrice = parseFloat($stratPanel.find('.mbe-budget-input').val()) || 0;
            } else if (stratId === 'tiered' || stratId === 'variants') {
                baseLinePrice = parseFloat($stratPanel.find('input[type="radio"]:checked').data('price')) || 0; 
            }

            var finalLinePrice = baseLinePrice * qtyPP * persons;
            $item.find('.mbe-ing-line-price-display').text( this.formatPrice(finalLinePrice) );
            return finalLinePrice;
        },

        updateMealTotal: function ($ui, persons) {
            var self = this;
            var total = 0;

            $ui.find('.mbe-ingredient-item').each(function () {
                var $item = $(this);
                var isChecked = $item.find('.mbe-ingredient-checkbox').is(':checked');
                if ( !isChecked ) return;

                total += self.updateIngredientLinePrice($item);
            });

            var $totalEl = $('#mbe_meal_total');
            var prevVal  = parseFloat($totalEl.text().replace(/\s/g, '')) || 0;

            if (prevVal !== total) {
                this.animateCounter($totalEl, prevVal, total, 300);
            }
        },

        animateCounter: function ($el, from, to, duration) {
            var start  = null;
            var step   = function (timestamp) {
                if (!start) start = timestamp;
                var progress = Math.min((timestamp - start) / duration, 1);
                var eased    = 1 - Math.pow(1 - progress, 3); // easeOutCubic
                var current  = from + (to - from) * eased;
                var formatted = MBE.formatPrice(current);
                $el.text(formatted);
                
                // Synchroniser le prix standard WooCommerce
                var $wcPrice = $('.summary .price .woocommerce-Price-amount bdi');
                if (!$wcPrice.length) $wcPrice = $('.summary .price .woocommerce-Price-amount');
                if ($wcPrice.length) {
                    $wcPrice.contents().filter(function() {
                        return this.nodeType === 3 && this.nodeValue.trim() !== '';
                    }).each(function() {
                        this.nodeValue = this.nodeValue.match(/^\s/) ? ' ' + formatted : formatted + ' ';
                    });
                }
                
                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    $el.text(MBE.formatPrice(to));
                    if ($wcPrice.length) {
                        $wcPrice.contents().filter(function() {
                            return this.nodeType === 3 && this.nodeValue.trim() !== '';
                        }).each(function() {
                            this.nodeValue = this.nodeValue.match(/^\s/) ? ' ' + MBE.formatPrice(to) : MBE.formatPrice(to) + ' ';
                        });
                    }
                }
            };
            requestAnimationFrame(step);
        },

        animateValue: function ($el) {
            $el.addClass('mbe-price-changed');
            setTimeout(function () { $el.removeClass('mbe-price-changed'); }, 350);
        },

        formatPrice: function (num) {
            return Math.round(num).toLocaleString('fr-FR');
        },

        /* ================================================================
           HOOK BOUTON AJOUTER AU PANIER
        ================================================================ */
        hookAddToCart: function () {
            $('form.cart').on('submit', function (e) {
                var isMarket = $('.mbe-market-ui').length > 0;
                var isMeal   = $('.mbe-meal-ui').length > 0;

                if (!isMarket && !isMeal) return;

                if (isMarket) {
                    var stratId = $('#mbe_strategy_id').val();
                    var $validContainer = $('#mbe_strat_ui_' + stratId);
                    
                    if (stratId === 'free_budget') {
                        var price = parseFloat($validContainer.find('.mbe-budget-input').val());
                        if (!price || price <= 0) {
                            e.preventDefault();
                            MBE.showFormError(mbeData.i18n.amount_required);
                            return false;
                        }
                    } else if (stratId === 'linear') {
                         var qty = parseFloat($validContainer.find('.mbe-linear-input').val());
                         if (!qty || qty <= 0) {
                            e.preventDefault();
                            MBE.showFormError('Quantité obligatoire.');
                            return false;
                        }
                    } else if (stratId === 'tiered' || stratId === 'variants') {
                        var selected = $validContainer.find('input[type="radio"]:checked').length;
                        if (!selected) {
                            e.preventDefault();
                            MBE.showFormError('Veuillez sélectionner une option.');
                            return false;
                        }
                    }
                }

                if (isMeal) {
                    var hasChecked = $('.mbe-ingredient-checkbox:checked').length > 0;
                    if (!hasChecked) {
                        e.preventDefault();
                        MBE.showFormError(mbeData.i18n.ingredient_error);
                        return false;
                    }
                }
            });
        },

        showFormError: function (message) {
            $('.mbe-form-error').remove();
            var $err = $('<div class="mbe-form-error woocommerce-error" style="\
                background:#fee2e2; border:1px solid #fca5a5; border-radius:10px;\
                padding:12px 16px; color:#dc2626; font-weight:600; font-size:14px;\
                margin-bottom:16px; animation:mbeFadeIn .2s;">' +
                '⚠ ' + message + '</div>');
            $('form.cart .mbe-market-ui, form.cart .mbe-meal-ui').first().before($err);
            $err[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(function () { $err.fadeOut(300, function () { $(this).remove(); }); }, 5000);
        },

        /* ================================================================
           LOGIQUE WIZARD (STEP-BY-STEP)
        ================================================================ */
        initWizard: function() {
            var self = this;
            
            $('.mbe-template-wizard-step').each(function() {
                var $ui = $(this);
                
                // Cacher toutes les étapes sauf la 1
                $ui.find('.mbe-step-block').hide();
                $ui.find('.mbe-step-block[data-step="1"]').show();
                
                // Gérer le clic "Suivant"
                $ui.on('click', '.mbe-wizard-next', function(e) {
                    e.preventDefault();
                    var $current = $(this).closest('.mbe-step-block');
                    var step = parseInt($current.data('step'));
                    
                    $current.fadeOut(250, function() {
                        var $next = $ui.find('.mbe-step-block[data-step="' + (step + 1) + '"]');
                        $next.fadeIn(250);
                        
                        // Update progress bar
                        var progress = ((step + 1) / 3) * 100;
                        $ui.find('.mbe-progress-bar').css('width', progress + '%');
                        $ui.find('.mbe-step-indicator').text('Étape ' + (step + 1) + '/3');
                    });
                });
                
                // Gérer le clic "Précédent"
                $ui.on('click', '.mbe-wizard-prev', function(e) {
                    e.preventDefault();
                    var $current = $(this).closest('.mbe-step-block');
                    var step = parseInt($current.data('step'));
                    
                    $current.fadeOut(250, function() {
                        var $prev = $ui.find('.mbe-step-block[data-step="' + (step - 1) + '"]');
                        $prev.fadeIn(250);
                        
                        // Update progress bar
                        var progress = ((step - 1) / 3) * 100;
                        $ui.find('.mbe-progress-bar').css('width', progress + '%');
                        $ui.find('.mbe-step-indicator').text('Étape ' + (step - 1) + '/3');
                    });
                });
            });
        }
    };

    $(document).ready(function () {
        MBE.init();
    });

})(jQuery);

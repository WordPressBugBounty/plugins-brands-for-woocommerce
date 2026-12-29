var br_saved_timeout;
var br_savin_ajax = false;

// function brand_widget_init() {
//     jQuery('.colorpicker_field_brand').each(function (i,o){
//         jQuery(o).css('backgroundColor', '#'+jQuery(o).data('color'));
//         jQuery(o).colpick({
//             layout: 'hex',
//             submit: 0,
//             color: '#'+jQuery(o).data('color'),
//             onChange: function(hsb,hex,rgb,el,bySetColor) {
//                 jQuery(el).css('backgroundColor', '#'+hex).next().val(hex).trigger('change');
//             }
//         })
//     });
// }

(function ($){
    function setColorPicker() {
        $('.br_brand_colorpicker').wpColorPicker( {
            change: function (event, ui) {
                var element = event.target;
                var color = ui.color.toString();
                $(event.target).val(color).trigger('change');
            }
        } );
    }

    $(document).ajaxComplete( setColorPicker );

    function show_depending_options( checkbox ) {
        let depending_options = checkbox.closest('.widget').find( '.' + checkbox.attr('id') );
        let isChecked = checkbox.find('[type="checkbox"]').prop('checked');
        let isInversed = checkbox.hasClass('br_brand_inverse');

        if ( isChecked && !isInversed || !isChecked && isInversed ) {
            depending_options.show();
        } else {
            depending_options.hide();
        }
    }

    $(document).ready( function () {
        // brand_widget_init();
        setColorPicker();

        $(document).ajaxComplete( function() {
            $('.br_brand_show_more_options').each( function() {
                show_depending_options( $(this) );
            });
        } );

        $(document).on('click', '.toggle-indicator', function() {
            $(this).closest('.widget').find('.br_brand_show_more_options').each( function() {
                show_depending_options( $(this) );
            });
        });

        $(document).on('click', '.wp-block-legacy-widget', function() {
            $(this).find('.br_brand_show_more_options').each( function() {
                show_depending_options( $(this) );
            });
        });

        $(document).on('click', '.br_brand_show_more_options', function() {
            show_depending_options( $(this) );
        });

        $(document).on('click', '.br_brand_image', function() {
            $(this).closest('.form-field').find('.berocket_aapf_upload_icon').trigger('focus');
        });

        $(document).on('click', '.br_brand_category_checklist', function() {
            $(this).closest('.form-field').find('.br_brand_product_categories > li:first-of-type input').trigger('focus');
        });

        $(document).on('click', '.br_shortcode_title', function() {
            $(this).closest('li').find('.br_shortcode_attributes').slideToggle();
            $(this).find('i').toggleClass('arrow-rotate');
        });

        $(document).on('click', '.br_crosssign', function() {
            $(this).closest('p.ui-widget').find('input').val('');
            // $('.edit-widgets-header__actions .components-button.is-primary').removeAttr('disabled');
        });

        $(document).on('change', '.br_has_dependent_options', function() {
            var self = $(this),
                dependent_element = $( '.' + self.attr('id') + '_dependent' );

            if ( self.prop('checked') ) {
                dependent_element.closest('tr').show();
            } else {
                dependent_element.closest('tr').hide();
            }
        });
        $('.br_has_dependent_options').trigger('change');

        var brandList = $('.br-brands-term-list #the-list');
        var usesListV2 = $('body').hasClass('br-settings-v2-post-list');

        brandList.on('click', '.br_brand_order', function(event) {
            event.preventDefault();
            // The shared control classes also match the framework's post-order handler.
            event.stopPropagation();
            var input = $(this).closest('td').find('.br_brand_order_input');
            var order = parseInt(input.val(), 10) || 0;
            input.val($(this).attr('href') === '#order-up' ? order + 1 : Math.max(0, order - 1));
        });

        brandList.on('click', '.br_brand_order_save', function(event) {
            event.preventDefault();
            event.stopPropagation();
            var saveButton = $(this);
            var group = saveButton.closest('.berocket_tax_set_new_sortable_input');
            var waitingTitle = group.find('.br_brand_order_wait');

            waitingTitle.show();
            saveButton.hide();
            $.ajax({
                type: 'POST',
                url: brandsHelper.ajax_url,
                data: {
                    action: 'br_brands_save_order',
                    term_id: saveButton.data('term_id'),
                    order: group.find('.br_brand_order_input').val(),
                    nonce: saveButton.data('nonce')
                },
                complete: function() {
                    waitingTitle.hide();
                    saveButton.show();
                }
            });
        });

        if (usesListV2 && brandList.length) {
            var placeBrandHandles = function() {
                brandList.find('.column-order .br-brands-sortable-handler').each(function() {
                    $(this).prependTo($(this).closest('tr').children('.column-name'));
                });
            };
            placeBrandHandles();
            // WordPress inserts or replaces term rows when adding or quick-editing brands.
            new MutationObserver(placeBrandHandles).observe(brandList[0], { childList: true });
        }

        brandList.sortable({
            items: '> tr[id^="tag-"]',
            cursor: usesListV2 ? 'grabbing' : 'move',
            axis: usesListV2 ? 'y' : false,
            handle: usesListV2 ? '.br-brands-sortable-handler' : '.column-order',
            placeholder: 'brand-sortable-placeholder',
            start: function(event, ui) {
                ui.item.addClass('br-sortable-placeholder');
            },
            stop: function(event, ui) {
                ui.item.removeClass('br-sortable-placeholder');
            },
            update: function() {
                var termIds = brandList.sortable('toArray');
                var positions = termIds.map(function(id, index) { return index; });
                if ($('body').hasClass('taxonomy-product_brand')) {
                    // Reuse the visible WooCommerce positions on filtered and paginated lists.
                    positions = termIds.map(function(id) {
                        return parseInt(brandList.find('#' + id + ' .br_brand_order_input').val(), 10) || 0;
                    }).sort(function(a, b) { return a - b; });
                    for (var i = 1; i < positions.length; i++) {
                        positions[i] = Math.max(positions[i], positions[i - 1] + 1);
                    }
                    if ($('thead .column-order.sorted.desc').length) {
                        positions.reverse();
                    }
                }
                var byPosition = {};
                termIds.forEach(function(id, index) { byPosition[positions[index]] = id; });
                brandList.sortable('disable');
                $('html, body').css('cursor', 'wait');
                $.ajax({
                    type: 'POST',
                    url: brandsHelper.ajax_url,
                    data: {
                        action: 'br_brands_save_all_orders',
                        term_ids: byPosition,
                        nonce: brandsHelper.nonce
                    },
                    success: function(result) {
                        if (!result.success) {
                            brandList.sortable('cancel');
                            return;
                        }
                        termIds.forEach(function(id, index) {
                            brandList.find('#' + id + ' .br_brand_order_input').val(positions[index]);
                        });
                    },
                    error: function() {
                        brandList.sortable('cancel');
                    },
                    complete: function() {
                        brandList.sortable('enable');
                        $('html, body').css('cursor', '');
                    }
                });
            }
        });
        $(document).on('change', '#br_brand_list_image', function(e) {
            var 
                self = $(this),
                options = self.closest('fieldset').find('p:not(:first)');

            if ( self.prop('checked') ) {
                console.log('show image options');
                options.removeClass('br_brand_hide_option');
            } else {
                console.log('hide image options');
                options.addClass('br_brand_hide_option');
            }
        });
        $('#br_brand_list_image').trigger('change');

        $(document).on('click', '#br_brands_clear_cache', function(e) {
            let self = $('#br_brands_clear_cache');
            let label = self.val();
            let process = self.data('process');
            let done = self.data('done');
            let nonce = self.data('nonce');

            self.addClass('active').val(process);
            $.ajax({
                type: 'GET',
                url: brandsHelper.ajax_url,
                data: {
                    'action': 'br_brands_clear_cache',
                    'nonce': nonce
                },
                success: function(result){
                    self.removeClass('active').val(done);
                    // setTimeout(function(){ self.val(label) }, 1000);
                    // console.log(result);
                },
            });
        });

        $('.br-settings-v2 .br_image_options .br_brands_units').each(function() {
            var units = $(this).closest('label');
            var dimension = units.prev('.br_line_delimiter').prev('.br_field_settlabel_number');
            dimension.add(units).wrapAll('<div class="br_brand_image_dimension"></div>');
        });

        $(document).on('change', '.br_brands_display_options', function() {
            var self = $(this);
            var field = self.closest('.br_field');
            var options = field.closest('.br-settings-v2 .br_image_options').length
                ? field.children('label, .br_brand_image_dimension').slice(1)
                : self.closest('td').find('label:not(:first), .br_line_delimiter');

            options.toggle(self.prop('checked'));
        });
        $('.br_brands_display_options').trigger('change');

        $(document).on('change', '.br_brand_display_options', function(){
            var 
                self = $(this),
                option_class = self.data('option_class');

            if ( self.prop('checked') ) {
                $(option_class).removeClass('br_brand_hide_option');
            } else {
                $(option_class).addClass('br_brand_hide_option');
            }
        });
        $('.br_brand_display_options').trigger('change');

        $(document).on('click', '.br_brands_image .berocket_aapf_upload_icon', function(e) {
            e.preventDefault();
            $p = $(this);
            var custom_uploader = wp.media({
                title: 'Select custom Icon',
                button: {
                    text: 'Set Icon'
                },
                multiple: false 
            }).on('select', function() {
                var attachment = custom_uploader.state().get('selection').first().toJSON();
                $p.prevAll(".berocket_aapf_selected_icon_show").html('<i class="fa"><image src="'+attachment.url+'" alt=""></i>');
                $p.prevAll(".berocket_aapf_icon_text_value").val(attachment.url);
            }).open();
        });

        $(document).on('click', '.br_brands_image .berocket_aapf_remove_icon',function(event) {
            event.preventDefault();
            $(this).prevAll(".berocket_aapf_icon_text_value").val("");
            $(this).prevAll(".berocket_aapf_selected_icon_show").html("");
        });

        $(document).on('click', '.theme_default', function (event) {
            event.preventDefault();
            $(this).prev().prev().css('backgroundColor', '#000000').colpickSetColor('#000000');
            $(this).prev().val('');
        });

        $(document).on('change', '.br_brandw_perrow, .br_brandw_count', function() {
            var $parent = $(this).parents('.br_brandw_js');
            if( $parent.find('.br_brandw_count').val() && $parent.find('.br_brandw_perrow').val() ) {
                var count = parseInt($parent.find('.br_brandw_count').val());
                var perrow = parseInt($parent.find('.br_brandw_perrow').val());
                if( perrow > count ) {
                    $parent.find('.br_brandw_perrow').val(count);
                }
            }
        });

        function shop_display_brand() {
            if( $('.shop_display_brand').prop('checked') ) {
                $('.shop_display_brand_enabled').show();
            } else {
                $('.shop_display_brand_enabled').hide();
            }
        }
        $(document).on('change', '.shop_display_brand', shop_display_brand);
        shop_display_brand();

        function product_display_brand() {
            if( $('.product_display_brand').prop('checked') ) {
                $('.product_display_brand_enabled').show();
            } else {
                $('.product_display_brand_enabled').hide();
            }
        }
        $(document).on('change', '.product_display_brand', product_display_brand);
        product_display_brand();
    });

    function split( val ) {
        return val.split( /,\s*/ );
    }
    function extractLast( term ) {
        return split( term ).pop();
    }

    $(document).on('keyup', ".br_brand_autocomplete", function(e){
        let target = $(e.target);
        let selected_brands = target.val().split(',').filter(function (el) { return el.length; });
        let search = target.val().split(',');
        let nonce = target.data('nonce');
        search = search[search.length - 1];

        if( search.length >= 1 ) {
            $(this).autocomplete({
                classes: {
                    "ui-autocomplete": "br-brands-ui-autocomplete"
                },
                source: function( request, response ) {
                    // response( $.ui.autocomplete.filter( brands, extractLast( request.term ) ) );
                    $.ajax( {
                        type: 'GET',
                        url: brandsHelper.ajax_url,
                        data: {
                            'action': target.data('callback'),
                            'value': search,
                            'nonce': nonce
                        },
                        success: function( data ) {
                            let brands = JSON.parse(data).filter((item) => !selected_brands.includes(item));
                            response( brands );
                        }
                    } );
                },
                focus: function() {
                    return false;
                },
                select: function( event, ui ) {
                    if ( target.data('multiselect') ) {
                        var terms = split( this.value );
                        terms.pop();
                        terms.push( ui.item.value );
                        terms.push( "" );
                        jQuery(this).val(terms.join( "," ));
                    } else {
                        this.value = ui.item.value;
                    }
                    jQuery(this).trigger('change');
                    return false;
                }
            });
        }
    });


})(jQuery);

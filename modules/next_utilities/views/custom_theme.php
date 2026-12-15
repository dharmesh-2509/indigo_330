<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-3 picker">
                <ul class="nav navbar-pills navbar-pills-flat nav-tabs nav-stacked" id="theme_styling_areas">
                    <li role="presentation" class="active">
                        <a href="#system_font_tab" aria-controls="system_font_tab" role="tab" data-toggle="tab">
                            <?php echo _l('system_font_menu'); ?>
                        </a>
                    </li>
                    <li role="presentation" class="">
                        <a href="#sidebar_width_tab" aria-controls="sidebar_width_tab" role="tab" data-toggle="tab">
                            <?php echo _l('sidebar_width_menu'); ?>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="col-md-9">
                <div class="panel_s">
                    <div class="panel-body pickers">
                        <div class="tab-content">
                            <div role="tabpanel" class="tab-pane ptop10 active" id="system_font_tab">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group select-placeholder">
                                            <label for="custom_theme_system_font" class="control-label"><?php echo _l('custom_theme_system_font'); ?></label>
                                            <select name="custom_theme_system_font" id="custom_theme_system_font" class="form-control selectpicker" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>" data-live-search="true">
                                                <option value=""></option>
                                                <?php foreach (get_default_system_fonts() as $key => $value) {
                                                    $selected = '';
                                                    $custom_theme_system_font_option = get_option('custom_theme_system_font');
                                                    if (isset($custom_theme_system_font_option) && $custom_theme_system_font_option != '' && $custom_theme_system_font_option == $key) {
                                                        $selected = 'selected';
                                                    } ?>
                                                    <option style="font-family: <?php echo $value; ?>;" value="<?php echo $key; ?>" <?php echo $selected; ?>><?php echo $value; ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div role="tabpanel" class="tab-pane ptop10" id="sidebar_width_tab">
                                <div class="row">
                                    <div class="col-md-12">
                                        <?php foreach (get_custom_theme_styling_areas('sidebar_width') as $area) { ?>
                                            <label class="bold mbot10 inline-block"><?php echo $area['name']; ?></label>
                                            <div class="input-group mbot15" data-target="<?php echo $area['target']; ?>" data-css="<?php echo $area['css']; ?>" data-additional="<?php echo $area['additional_selectors']; ?>">
                                                <input type="number" id="sidebar_width" value="<?php echo get_custom_theme_sidebar_width_style_values('sidebar_width', $area['id']); ?>" data-id="<?php echo $area['id']; ?>" class="form-control" />
                                                <span class="input-group-addon">px</span>
                                            </div>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="btn-bottom-pusher"></div>
        <div class="btn-bottom-toolbar text-right">
            <a href="<?php echo admin_url('next_utilities/reset_custom_theme'); ?>" data-toggle="tooltip" data-title="<?php echo _l('theme_style_reset_info'); ?>" class="btn btn-default">
                <?php echo _l('reset_btn'); ?>
            </a>
            <a href="#" onclick="save_theme_style(); return false;" class="btn btn-primary">
                <?php echo _l('save_btn'); ?>
            </a>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
    var pickers = $('.colorpicker-component');
    $(function() {
        $.each(pickers, function() {
            $(this).colorpicker({
                format: "hex"
            });

            $(this).colorpicker().on('changeColor', function(e) {
                var color = e.color.toHex();

                var _class = 'custom_theme_style_' + $(this).find('input').data('id');
                var val = $(this).find('input').val();
                if (val == '') {
                    $('.' + _class).remove();
                    return false;
                }
                var append_data = '';
                var additional = $(this).data('additional');
                additional = additional.split('+');
                if (additional.length > 0 && additional[0] != '') {
                    $.each(additional, function(i, add) {
                        add = add.split('|');
                        append_data += add[0] + '{' + add[1] + ':' + color + ';}';
                    });
                }
                append_data += $(this).data('target') + '{' + $(this).data('css') + ':' + color +
                    ';}';
                console.log(append_data);
                if ($('head').find('.' + _class).length > 0) {
                    $('head').find('.' + _class).html(append_data);
                } else {
                    $("<style />", {
                        class: _class,
                        type: 'text/css',
                        html: append_data
                    }).appendTo("head");
                }
            });
        });
    });

    function save_theme_style() {
        var data = [];

        $.each(pickers, function() {
            var color = $(this).find('input').val();
            if (color != '') {
                var _data = {};
                _data.id = $(this).find('input').data('id');
                _data.color = color;
                data.push(_data);
            }
        });

        if ($('#sidebar_width').val() != '') {
            var _data = {};
            _data.id = $('#sidebar_width').data('id');
            _data.width = $('#sidebar_width').val();
            data.push(_data);
        }

        $.post(admin_url + 'next_utilities/save_custom_theme', {
            data: JSON.stringify(data),
            custom_theme_system_font: $('#custom_theme_system_font').val(),
        }).done(function() {
            var tab = $('#theme_styling_areas').find('li.active > a:eq(0)').attr('href');
            tab = tab.substring(1, tab.length)
            window.location = admin_url + 'next_utilities/custom_theme?tab=' + tab;
        });
    }
</script>
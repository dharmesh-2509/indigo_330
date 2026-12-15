<?php defined('BASEPATH') or exit('No direct script access allowed');

function get_custom_theme_styling_areas($type = 'admin')
{
    $areas = [
        'admin' => [
            [
                'name'                 => _l('logo_background_color'),
                'id'                   => 'admin',
                'target'               => '.main_logo_background',
                'css'                  => 'background-color',
                'additional_selectors' => '',
            ],
        ],
        'system_font' => [
            [
                'name'                 => _l('system_font_menu'),
                'id'                   => 'system_font',
                'target'               => '.custom_theme ',
                'css'                  => 'font-family',
                'additional_selectors' => '',
            ],
        ],
        'sidebar_width' => [
            [
                'name'                 => _l('sidebar_width_menu'),
                'id'                   => 'sidebar_width',
                'target'               => '.sidebar, #header, #wrapper, .btn-bottom-toolbar',
                'css'                  => 'width',
                'additional_selectors' => '',
            ],
        ],
    ];

    if (!is_array($type)) {
        return $areas[$type];
    }

    $_areas = [];
    foreach ($type as $t) {
        $_areas[] = $areas[$t];
    }

    return $_areas;
}

function render_custom_theme_styling_picker($id, $value, $target, $css, $additional = '')
{
    echo '<div class="input-group mbot15 colorpicker-component" data-target="' . $target . '" data-css="' . $css . '" data-additional="' . $additional . '">
    <input type="text" value="' . $value . '" data-id="' . $id . '" class="form-control" />
    <span class="input-group-addon"><i></i></span>
    </div>';
}

function get_custom_theme_style_values($type, $selector)
{
    $value         = '';
    $theme_style   = get_custom_theme_applied_styling_area();
    $styling_areas = get_custom_theme_styling_areas($type);
    foreach ($styling_areas as $area) {
        if ($area['id'] == $selector) {
            foreach ($theme_style as $applied_style) {
                if ($applied_style->id == $selector) {
                    $value = $applied_style->color;

                    break;
                }
            }
        }
    }

    return $value;
}

function get_custom_theme_sidebar_width_style_values($type, $selector)
{
    $value         = '';
    $theme_style   = get_custom_theme_applied_styling_area();
    $styling_areas = get_custom_theme_styling_areas($type);
    foreach ($styling_areas as $area) {
        if ($area['id'] == $selector) {
            foreach ($theme_style as $applied_style) {
                if ($applied_style->id == $selector) {
                    $value = $applied_style->width;

                    break;
                }
            }
        }
    }

    return $value;
}

function get_custom_theme_applied_styling_area()
{
    $theme_style = get_option('custom_theme_style');
    if ($theme_style == '') {
        return [];
    }
    $theme_style = json_decode($theme_style);

    return $theme_style;
}

function custom_theme_style_render($type)
{
    $theme_style   = get_custom_theme_applied_styling_area();
    $styling_areas = get_custom_theme_styling_areas($type);

    foreach ($styling_areas as $type => $area) {
        foreach ($area as $_area) {
            foreach ($theme_style as $applied_style) {
                if ($applied_style->id == 'sidebar_width') {
                    if ($applied_style->width > 0) {
                        echo '<style class="custom_theme_style_' . $_area['id'] . '">' . PHP_EOL;
                        echo '.sidebar {' . PHP_EOL;
                        echo 'width:' . $applied_style->width . 'px !important;' . PHP_EOL;
                        echo '}' . PHP_EOL;
                        echo '#wrapper {' . PHP_EOL;
                        echo 'margin:0 0 0 ' . $applied_style->width . 'px !important;' . PHP_EOL;
                        echo '}' . PHP_EOL;
                        echo '.btn-bottom-toolbar {' . PHP_EOL;
                        echo 'margin-left:' . $applied_style->width . 'px !important;' . PHP_EOL;
                        echo 'width: calc(100% - ' . $applied_style->width . 'px) !important;' . PHP_EOL;
                        echo '}' . PHP_EOL;
                        echo '</style>' . PHP_EOL;
                    }
                } else {
                    if ($applied_style->id == $_area['id']) {
                        echo '<style class="custom_theme_style_' . $_area['id'] . '">' . PHP_EOL;
                        echo $_area['target'] . '{' . PHP_EOL;
                        echo $_area['css'] . ':' . $applied_style->color . ';' . PHP_EOL;
                        echo '}' . PHP_EOL;
                        if (startsWith($_area['target'], '.btn')) {
                            echo '
                            ' . $_area['target'] . ':focus,' . $_area['target'] . '.focus,' . $_area['target'] . ':hover,' . $_area['target'] . ':active,
                            ' . $_area['target'] . '.active,
                            .open > .dropdown-toggle' . $_area['target'] . ',' . $_area['target'] . ':active:hover,
                            ' . $_area['target'] . '.active:hover,
                            .open > .dropdown-toggle' . $_area['target'] . ':hover,
                            ' . $_area['target'] . ':active:focus,
                            ' . $_area['target'] . '.active:focus,
                            .open > .dropdown-toggle' . $_area['target'] . ':focus,
                            ' . $_area['target'] . ':active.focus,
                            ' . $_area['target'] . '.active.focus,
                            .open > .dropdown-toggle' . $_area['target'] . '.focus,
                            ' . $_area['target'] . ':active,
                            ' . $_area['target'] . '.active,
                            .open > .dropdown-toggle' . $_area['target'] . '{background-color:' . adjust_color_brightness($applied_style->color, -50) . ';color:#fff;border-color:' . adjust_color_brightness($applied_style->color, -50) . ';--tw-ring-shadow: var(--tw-ring-inset) 0 0 0 calc(2px + var(--tw-ring-offset-width)) ' . $applied_style->color . ';}';
                            echo '
                            ' . $_area['target'] . '.disabled,
                            ' . $_area['target'] . '[disabled],
                            fieldset[disabled] ' . $_area['target'] . ',
                            ' . $_area['target'] . '.disabled:hover,
                            ' . $_area['target'] . '[disabled]:hover,
                            fieldset[disabled] ' . $_area['target'] . ':hover,
                            ' . $_area['target'] . '.disabled:focus,
                            ' . $_area['target'] . '[disabled]:focus,
                            fieldset[disabled] ' . $_area['target'] . ':focus,
                            ' . $_area['target'] . '.disabled.focus,
                            ' . $_area['target'] . '[disabled].focus,
                            fieldset[disabled] ' . $_area['target'] . '.focus,
                            ' . $_area['target'] . '.disabled:active,
                            ' . $_area['target'] . '[disabled]:active,
                            fieldset[disabled] ' . $_area['target'] . ':active,
                            ' . $_area['target'] . '.disabled.active,
                            ' . $_area['target'] . '[disabled].active,
                            fieldset[disabled] ' . $_area['target'] . '.active {
                                background-color: ' . adjust_color_brightness($applied_style->color, 50) . ';color:#fff;border-color:' . adjust_color_brightness($applied_style->color, 50) . ';}';
                        }
                        if ($_area['additional_selectors'] != '') {
                            $additional_selectors = explode('+', $_area['additional_selectors']);
                            foreach ($additional_selectors as $as) {
                                $_temp = explode('|', $as);
                                echo $_temp[0] . ' {' . PHP_EOL;
                                echo $_temp[1] . ':' . $applied_style->color . ';' . PHP_EOL;
                                echo '}' . PHP_EOL;
                            }
                        }
                        echo '</style>' . PHP_EOL;
                    }
                }
            }
        }
    }
}

function get_default_system_fonts()
{
    $data['arial_helvetica_sans_serif'] = 'Arial, Helvetica, sans-serif';
    $data['arial_black_gadget_sans_serif'] = 'Arial Black, Gadget, sans-serif';
    $data['brush_script_mt_cursive'] = 'Brush Script MT, cursive';
    $data['comic_sans_ms_cursive_sans_serif'] = 'Comic Sans MS, cursive, sans-serif';
    $data['courier_new_courier_monospace'] = 'Courier New, Courier, monospace';
    $data['georgia_serif'] = 'Georgia, serif';
    $data['garamond_serif'] = 'Garamond, serif';
    $data['inter_sans_serif'] = 'Inter, sans-serif';
    $data['impact_charcoal_sans_serif'] = 'Impact, Charcoal, sans-serif';
    $data['lucida_console_monaco_monospace'] = 'Lucida Console, Monaco, monospace';
    $data['lucida_sans_unicode_lucida_grande_sans_serif'] = 'Lucida Sans Unicode, Lucida Grande, sans-serif';
    $data['montserrat_sans_serif'] = 'Montserrat, sans-serif';
    $data['palatino_linotype_book_antiqua_palatino_serif'] = 'Palatino Linotype, Book Antiqua, Palatino, serif';
    $data['tahoma_geneva_sans_serif'] = 'Tahoma, Geneva, sans-serif';
    $data['times_new_roman_times_serif'] = 'Times New Roman, Times, serif';
    $data['trebuchet_ms_helvetica_sans_serif'] = 'Trebuchet MS, Helvetica, sans-serif';
    $data['verdana_geneva_sans_serif'] = 'Verdana, Geneva, sans-serif';
    return $data;
}

function get_system_fonts($font)
{
    if ($font == 'arial_helvetica_sans_serif') {
        return 'Arial, Helvetica, sans-serif';
    } elseif ($font == 'arial_black_gadget_sans_serif') {
        return 'Arial Black, Gadget, sans-serif';
    } elseif ($font == 'comic_sans_ms_cursive_sans_serif') {
        return 'Comic Sans MS, cursive, sans-serif';
    } elseif ($font == 'courier_new_courier_monospace') {
        return 'Courier New, Courier, monospace';
    } elseif ($font == 'georgia_serif') {
        return 'Georgia, serif';
    } elseif ($font == 'impact_charcoal_sans_serif') {
        return 'Impact, Charcoal, sans-serif';
    } elseif ($font == 'lucida_console_monaco_monospace') {
        return 'Lucida Console, Monaco, monospace';
    } elseif ($font == 'lucida_sans_unicode_lucida_grande_sans_serif') {
        return 'Lucida Sans Unicode, Lucida Grande, sans-serif';
    } elseif ($font == 'montserrat_sans_serif') {
        return 'Montserrat, sans-serif';
    } elseif ($font == 'palatino_linotype_book_antiqua_palatino_serif') {
        return 'Palatino Linotype, Book Antiqua, Palatino, serif';
    } elseif ($font == 'tahoma_geneva_sans_serif') {
        return 'Tahoma, Geneva, sans-serif';
    } elseif ($font == 'times_new_roman_times_serif') {
        return 'Times New Roman, Times, serif';
    } elseif ($font == 'trebuchet_ms_helvetica_sans_serif') {
        return 'Trebuchet MS, Helvetica, sans-serif';
    } elseif ($font == 'verdana_geneva_sans_serif') {
        return 'Verdana, Geneva, sans-serif';
    } elseif ($font == 'garamond_serif') {
        return 'Garamond, serif';
    } elseif ($font == 'brush_script_mt_cursive') {
        return 'Brush Script MT, cursive';
    }

    return '';
}

function get_department_name($id)
{
    $CI = &get_instance();
    $CI->db->where('departmentid', $id);
    $department = $CI->db->get('departments')->row_array();
    if (!empty($department)) {
        return $department['name'];
    }

    return '';
}

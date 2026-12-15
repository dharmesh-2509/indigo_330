<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <h4 style="margin-top: 0px;font-weight: 500;"><?php echo _l('pmd_report'); ?></h4>
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="row _buttons">
                            <div class="col-md-4">
                                <?php echo render_select('client_id', $customers, ['userid', 'company'], 'client'); ?>
                            </div>
                            <div class="col-md-4"></div>
                            <div class="col-md-4">
                                <div class="btn-group pull-right mleft4 btn-with-tooltip-group _filter_data" data-toggle="tooltip" data-title="<?php echo _l('filter_by'); ?>">
                                    <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fa fa-filter" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right width300">
                                        <li>
                                            <a href="#" onclick="pmd_quick_filter('today'); return false;">Today</a>
                                        </li>
                                        <li>
                                            <a href="#" onclick="pmd_quick_filter('this_week'); return false;">This week</a>
                                        </li>
                                        <li>
                                            <a href="#" onclick="pmd_quick_filter('this_month'); return false;">This month</a>
                                        </li>
                                        <li>
                                            <a href="#" onclick="pmd_quick_filter('ytd'); return false;">YTD</a>
                                        </li>
                                        <li class="divider"></li>
                                        <p style="margin: 0px 0px 0px 15px;">Custom Dates</p>
                                        <li>
                                            <div class="input-group date" style="margin: 5px 15px 5px 15px;">
                                                <input type="text" id="start_date" name="start_date" data-cview="start_date" placeholder="Start Date" class="form-control datepicker" value="" autocomplete="off" aria-invalid="false">
                                                <div class="input-group-addon">
                                                    <i class="fa fa-calendar calendar-icon"></i>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="input-group date" style="margin: 5px 15px 5px 15px;">
                                                <input type="text" id="end_date" name="end_date" data-cview="end_date" placeholder="End Date" class="form-control datepicker" value="" autocomplete="off" aria-invalid="false">
                                                <div class="input-group-addon">
                                                    <i class="fa fa-calendar calendar-icon"></i>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="input-group date" style="margin: 5px 15px 5px 15px;">
                                                <input type="submit" id="pmd_custom_date_btn" class="btn btn-success" value="Search">
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <hr class="hr-panel-heading hr-10" />
                        <div class="clearfix"></div>
                        <div class="_hidden_inputs _filters _pmd_report_filters">
                            <?php echo form_hidden('client_id');
                            echo form_hidden('today');
                            echo form_hidden('this_week');
                            echo form_hidden('this_month');
                            echo form_hidden('ytd');
                            echo form_hidden('start_date');
                            echo form_hidden('end_date');
                            echo form_hidden('custome_date'); ?>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <?php render_datatable([
                                    _l('service'),
                                    _l('customer'),
                                    _l('date'),
                                    _l('ticket_id'),
                                    _l('customer_contact_information_full_name'),
                                    _l('customer_contact_information_primary_address'),
                                    _l('customer_contact_information_landline'),
                                    _l('customer_contact_information_mobile'),
                                    _l('customer_contact_information_province'),
                                    _l('description'),
                                    _l('sub_category'),
                                    _l('subject'),
                                ], 'pmd_report'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>

<script>
    var pmdReportServerParams = {
        client_id:    '#client_id',
        today:        '._pmd_report_filters input[name="today"]',
        this_week:    '._pmd_report_filters input[name="this_week"]',
        this_month:   '._pmd_report_filters input[name="this_month"]',
        ytd:          '._pmd_report_filters input[name="ytd"]',
        start_date:   '._pmd_report_filters input[name="start_date"]',
        end_date:     '._pmd_report_filters input[name="end_date"]',
        custome_date: '._pmd_report_filters input[name="custome_date"]',
    };

    function pmd_clear_date_filters() {
        $('._pmd_report_filters input[name="today"]').val('');
        $('._pmd_report_filters input[name="this_week"]').val('');
        $('._pmd_report_filters input[name="this_month"]').val('');
        $('._pmd_report_filters input[name="ytd"]').val('');
        $('._pmd_report_filters input[name="custome_date"]').val('');
        $('._pmd_report_filters input[name="start_date"]').val('');
        $('._pmd_report_filters input[name="end_date"]').val('');
    }

    function pmd_quick_filter(filter) {
        pmd_clear_date_filters();
        $('._pmd_report_filters input[name="' + filter + '"]').val(filter);
        $('.table-pmd_report').DataTable().ajax.reload();
    }

    $(function() {
        initDataTable('.table-pmd_report', admin_url + 'tickets/table_pmd_report', [], [], pmdReportServerParams, [1, "desc"]);

        $('#client_id').on('change', function() {
            $('.table-pmd_report').DataTable().ajax.reload();
        });

        $('#pmd_custom_date_btn').on('click', function() {
            var start = $('#start_date').val();
            var end   = $('#end_date').val();
            if (!start || !end) { return false; }
            pmd_clear_date_filters();
            $('._pmd_report_filters input[name="start_date"]').val(start);
            $('._pmd_report_filters input[name="end_date"]').val(end);
            $('._pmd_report_filters input[name="custome_date"]').val('custome_date');
            $('.table-pmd_report').DataTable().ajax.reload();
            return false;
        });
    });
</script>
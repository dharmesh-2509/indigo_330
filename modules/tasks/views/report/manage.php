<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <?php echo form_open(admin_url('tasks/report/insert_report'), ['id' => 'support-report']); ?>
                        <div class="row _buttons">
                            <div class="col-md-12">
                                <div class="row">
                                    <div class="col-md-12">
                                        <p class="bold"><?php echo _l('filter_by'); ?> : </p>
                                    </div>
                                    <div class="col-md-3 lead_report-filter-column">
                                        <?php echo render_select('assigned', $staff, array('staffid', array('firstname', 'lastname')), '', '', array('data-width' => '100%', 'data-none-selected-text' => _l('leads_dt_assigned')), array(), 'no-mbot'); ?>
                                    </div>
                                    <div class="col-md-3 lead_report-filter-column">
                                        <?php echo render_select('iso_category', $iso_categories, array('id', 'iso_category'), '', '', array('data-width' => '100%', 'data-none-selected-text' => _l('iso_category')), array(), 'no-mbot'); ?>
                                    </div>
                                    <div class="col-md-3 lead_report-filter-column">
                                        <?php echo render_select('iso_classification', $iso_classification, array('id', 'iso_classification'), '', '', array('data-width' => '100%', 'data-none-selected-text' => _l('iso_classification')), array(), 'no-mbot'); ?>
                                    </div>
                                    <div class="col-md-3 lead_report-filter-column">
                                        <?php echo render_select('status', $task_statuses, array('id', 'name'), '', '', array('data-none-selected-text' => _l('report_status'))); ?>
                                    </div>
                                </div>
                                <div class="clearfix"></div>
                                <div class="row" style="padding-top: 1%;">
                                    <div class="col-md-12"></div>
                                    <div class="col-md-3 lead_report-filter-column">
                                        <div class="input-group date">
                                            <input type="text" id="start_date" name="start_date" placeholder="<?php _l('report_start_date'); ?>" class="form-control datepicker" value="" onchange="dt_custom_view('view_start_date', '.table-lead_report', this.value); return false;" autocomplete="off" aria-invalid="false">
                                            <div class="input-group-addon">
                                                <i class="fa fa-calendar calendar-icon"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 lead_report-filter-column">
                                        <div class="input-group date">
                                            <input type="text" id="end_date" name="end_date" placeholder="<?php _l('report_end_date'); ?>" class="form-control datepicker" value="" onchange="dt_custom_view('view_end_date', '.table-lead_report', this.value); return false;" autocomplete="off" aria-invalid="false">
                                            <div class="input-group-addon">
                                                <i class="fa fa-calendar calendar-icon"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 lead_report-filter-column _buttons">
                                        <button id="sm_btn" type="submit" class="btn btn-primary"><?php echo _l('export_to_email'); ?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php echo form_close(); ?>
                        <hr class="hr-panel-heading" />
                        <div class="row">
                            <a href="javascript:void(0);" class="hide bulk-actions-btn mass-delete-record table-btn" data-table=".table-iso_report"><?php echo _l('mass_delete'); ?></a>
                            <div class="col-md-12" id="small-table">
                                <?php render_datatable(array(
                                    '<span class="hide"> - </span><div class="checkbox mass_select_all_wrap"><input type="checkbox" id="mass_select_all" data-to-table="iso_report"><label></label></div>',
                                    _l('id'),
                                    _l('user_email'),
                                    _l('filter_data'),
                                    _l('status'),
                                    _l('action'),
                                ), 'iso_report'); ?>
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
    $(function() {
        _table_api = initDataTable('.table-iso_report', admin_url + 'tasks/report/iso_report_table', [0, 3, 5], [0, 3, 5], undefined, [1, 'desc']);

        $('.mass-delete-record').on('click', function() {
            if (confirm_delete()) {
                var selected = [];

                $.each($("input[name='iso_report_selected']:checked"), function() {
                    selected.push($(this).val());
                });

                $.ajax({
                    type: 'POST',
                    url: admin_url + 'tasks/report/mass_delete_iso_report',
                    data: {
                        selected: selected
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status == '1') {
                            alert_float('success', response.message);
                            _table_api.ajax.reload();
                        } else {
                            alert_float('danger', response.message);
                            return false;
                        }
                    }
                });
            }
        });
    });
</script>
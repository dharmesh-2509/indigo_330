<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <?php echo form_open(admin_url('tickets/report/insert_report'), ['id' => 'support-report']); ?>
                        <div class="row">
                            <div class="col-md-3">
                                <?php $selected = [];
                                // if (!empty($departments)) {
                                //     foreach ($departments as $department) {
                                //         array_push($selected, $department['departmentid']);
                                //     }
                                // }
                                echo render_select('department[]', !empty($departments) ? $departments : [], array('departmentid', 'name'), 'report_department', $selected, array('multiple' => true, 'data-actions-box' => true), array(), 'no-mbot', '', false); ?>
                            </div>
                            <div class="col-md-3">
                                <?php $selected = [];
                                // if (!empty($services)) {
                                //     foreach ($services as $service) {
                                //         array_push($selected, $service['serviceid']);
                                //     }
                                // }
                                echo render_select('service[]', !empty($services) ? $services : [], array('serviceid', 'name'), 'report_service', $selected, array('multiple' => true, 'data-actions-box' => true), array(), 'no-mbot', '', false); ?>
                            </div>
                            <div class="col-md-3">
                                <?php $selected = [];
                                // if (!empty($sub_services)) {
                                //     foreach ($sub_services as $sub_service) {
                                //         array_push($selected, $sub_service['id']);
                                //     }
                                // }
                                echo render_select('sub_service[]', !empty($sub_services) ? $sub_services : [], array('id', 'name'), 'report_sub_service', $selected, array('multiple' => true, 'data-actions-box' => true), array(), 'no-mbot', '', false); ?>
                            </div>
                            <div class="col-md-3">
                                <?php $selected = [];
                                // if (!empty($channels)) {
                                //     foreach ($channels as $channel) {
                                //         array_push($selected, $channel['id']);
                                //     }
                                // }
                                echo render_select('channel[]', !empty($channels) ? $channels : [], array('id', 'name'), 'report_channel', $selected, array('multiple' => true, 'data-actions-box' => true), array(), '', '', false); ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <?php $selected = [];
                                // if (!empty($statuses)) {
                                //     foreach ($statuses as $statuse) {
                                //         array_push($selected, $statuse['ticketstatusid']);
                                //     }
                                // }
                                echo render_select('status[]', !empty($statuses) ? $statuses : [], array('ticketstatusid', 'name'), 'report_status', $selected, array('multiple' => true, 'data-actions-box' => true), array(), '', '', false); ?>
                            </div>
                            <div class="col-md-3">
                                <?php $currentStartDateTime = new DateTime();
                                $currentStartDateTime->modify('-1 day');
                                $currentStartDateTime->setTime(0, 0);
                                $formattedStartDate = $currentStartDateTime->format('d-m-Y H:i'); ?>
                                <?php echo render_datetime_input('start_date', 'report_start_date', $formattedStartDate); ?>
                            </div>
                            <div class="col-md-3">
                                <?php $currentEndDateTime = new DateTime();
                                $currentEndDateTime->modify('-1 day');
                                $currentEndDateTime->setTime(23, 59);
                                $formattedEndDate = $currentEndDateTime->format('d-m-Y H:i'); ?>
                                <?php echo render_datetime_input('end_date', 'report_end_date', $formattedEndDate); ?>
                            </div>
                            <div class="col-md-3" style="margin-top: 30px;">
                                <div class="checkbox checkbox-primary checkbox-inline">
                                    <input type="checkbox" name="disabled_all_filters" id="disabled_all_filters" checked>
                                    <label for="disabled_all_filters"><?php echo _l('disabled_all_filters'); ?></label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3" style="margin-top: 25px;">
                                <button id="sm_btn" type="submit" class="btn btn-primary"><?php echo _l('export_to_email'); ?></button>
                            </div>
                        </div>
                        <?php echo form_close(); ?>
                        <hr class="hr-panel-heading" />
                        <div class="row">
                            <a href="javascript:void(0);" class="hide bulk-actions-btn mass-delete-record table-btn" data-table=".table-support_report"><?php echo _l('mass_delete'); ?></a>
                            <div class="col-md-12" id="small-table">
                                <?php $table_data = [];
                                $table_data = [
                                    '<span class="hide"> - </span><div class="checkbox mass_select_all_wrap"><input type="checkbox" id="mass_select_all" data-to-table="support_report"><label></label></div>',
                                    _l('id'),
                                    _l('user_email'),
                                    _l('filter_data'),
                                    _l('status'),
                                    _l('action'),
                                ];
                                render_datatable($table_data, isset($class) ? $class : 'support_report', [], [
                                    'data-last-order-identifier' => 'support_report',
                                ]); ?>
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
        appValidateForm($('#support-report'), {
            start_date: 'required',
            end_date: 'required',
        });

        _table_api = initDataTable('.table-support_report', admin_url + 'tickets/report/support_report_table', [0, 3, 5], [0, 3, 5], undefined, [1, 'desc']);

        $('.mass-delete-record').on('click', function() {
            if (confirm_delete()) {
                var selected = [];

                $.each($("input[name='support_report_selected']:checked"), function() {
                    selected.push($(this).val());
                });

                $.ajax({
                    type: 'POST',
                    url: admin_url + 'tickets/report/mass_delete_support_report',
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

        $('#disabled_all_filters').on('change', function() {
            if (this.checked) {
                $('select[name="department[]"]').val('');
                $('select[name="department[]"]').selectpicker('refresh');

                $('select[name="service[]"]').val('');
                $('select[name="service[]"]').selectpicker('refresh');

                $('select[name="sub_service[]"]').val('');
                $('select[name="sub_service[]"]').selectpicker('refresh');

                $('select[name="channel[]"]').val('');
                $('select[name="channel[]"]').selectpicker('refresh');

                $('select[name="status[]"]').val('');
                $('select[name="status[]"]').selectpicker('refresh');
            } else {
                $('select[name="department[]"] option').prop('selected', true);
                $('select[name="department[]"]').selectpicker('refresh').trigger('change');

                $('select[name="service[]"] option').prop('selected', true);
                $('select[name="service[]"]').selectpicker('refresh').trigger('change');

                $('select[name="sub_service[]"] option').prop('selected', true);
                $('select[name="sub_service[]"]').selectpicker('refresh');

                $('select[name="channel[]"] option').prop('selected', true);
                $('select[name="channel[]"]').selectpicker('refresh');

                $('select[name="status[]"] option').prop('selected', true);
                $('select[name="status[]"]').selectpicker('refresh');
            }
        });

        $('select[name="department[]').on('change', function() {
            $('select[name="service[]"]').selectpicker('val', '');
            $('select[name="service[]"]').find('option').remove();
            $('select[name="service[]"]').selectpicker("refresh");

            $('select[name="sub_service[]').selectpicker('val', '');
            $('select[name="sub_service[]').find('option').remove();
            $('select[name="sub_service[]').selectpicker("refresh");

            var departments = $(this).val();

            if (departments) {
                $.ajax({
                    url: admin_url + 'tickets/report/get_services_and_sub_services_by_departments',
                    type: 'POST',
                    data: {
                        departments: departments
                    },
                    success: function(response) {
                        response = $.parseJSON(response);
                        if (response?.status == 1) {
                            if (response?.services) {
                                $.each(response?.services, function(key, value) {
                                    $('select[name="service[]"]').append($("<option></option>").attr("value", value?.serviceid).text(value?.name).prop('selected', true));
                                });
                                $('select[name="service[]"]').selectpicker('refresh');
                            }
                            if (response?.sub_services) {
                                $.each(response?.sub_services, function(key, value) {
                                    $('select[name="sub_service[]"]').append($("<option></option>").attr("value", value?.id).text(value?.name).prop('selected', true));
                                });
                                $('select[name="sub_service[]"]').selectpicker('refresh');
                            }
                        }
                    }
                });
            } else {
                $('select[name="service[]"]').selectpicker('val', '');
                $('select[name="service[]"]').find('option').remove();
                $('select[name="service[]"]').selectpicker("refresh");

                $('select[name="sub_service[]').selectpicker('val', '');
                $('select[name="sub_service[]').find('option').remove();
                $('select[name="sub_service[]').selectpicker("refresh");
            }
        });

        $('select[name="service[]').on('change', function() {
            $('select[name="sub_service[]').selectpicker('val', '');
            $('select[name="sub_service[]').find('option').remove();
            $('select[name="sub_service[]').selectpicker("refresh");

            var services = $(this).val();

            if (services) {
                $.ajax({
                    url: admin_url + 'tickets/report/get_sub_services_by_services',
                    type: 'POST',
                    data: {
                        services: services
                    },
                    success: function(response) {
                        response = $.parseJSON(response);
                        if (response?.status == 1) {
                            if (response?.sub_services) {
                                $.each(response?.sub_services, function(key, value) {
                                    $('select[name="sub_service[]').append($("<option></option>").attr("value", value?.id).text(value?.name).prop('selected', true));
                                });
                                $('select[name="sub_service[]').selectpicker('refresh');
                            }
                        }
                    }
                });
            } else {
                $('select[name="sub_service[]').selectpicker('val', '');
                $('select[name="sub_service[]').find('option').remove();
                $('select[name="sub_service[]').selectpicker("refresh");
            }
        });
    });
</script>
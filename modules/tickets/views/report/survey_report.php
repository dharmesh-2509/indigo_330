<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <h4 class="tw-my-0 tw-font-bold tw-text-xl" style="margin-bottom: 10px;"><?php echo _l('surveys_report'); ?></h4>
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-3">
                                <?php echo render_select('dt_survey', !empty($surveys) ? $surveys : [], ['surveyid', 'subject'], 'survey'); ?>
                            </div>
                            <div class="col-md-3">
                                <?php echo render_select('dt_client', !empty($clients) ? $clients : [], ['userid', 'company'], 'client'); ?>
                            </div>
                            <div class="col-md-3">
                                <?php echo render_select('dt_department', !empty($departments) ? $departments : [], ['departmentid', 'name'], 'department'); ?>
                            </div>
                            <div class="col-md-3">
                                <label for="'dt_survey_status"><?php echo _l('survey_status'); ?></label>
                                <select id="dt_survey_status" name="dt_survey_status" class="selectpicker" data-width="100%" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>" data-live-search="true">
                                    <option value=""></option>
                                    <option value="0"><?php echo _l('pending'); ?></option>
                                    <option value="1"><?php echo _l('waiting'); ?></option>
                                    <option value="2"><?php echo _l('completed'); ?></option>
                                </select>
                            </div>
                        </div>
                        <hr style="margin-top: 10px;" />
                        <div class="row">
                            <div class="col-md-12">
                                <div class="_hidden_inputs _filters">
                                    <?php echo form_hidden('survey');
                                    echo form_hidden('client');
                                    echo form_hidden('department');
                                    echo form_hidden('survey_status'); ?>
                                </div>
                                <?php $table_data = [];
                                $table_data = [
                                    _l('id'),
                                    _l('survey_name'),
                                    _l('ticket'),
                                    _l('customer'),
                                    _l('department'),
                                    _l('survey_status'),
                                    _l('date_survey_complete'),
                                    _l('created_date'),
                                ];
                                render_datatable($table_data, isset($class) ?  $class : 'survey_report', [], [
                                    'data-last-order-identifier' => 'survey_report',
                                    'data-default-order'  => get_table_last_order('survey_report'),
                                ]); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row hide">
            <div class="col-md-6">
                <div class="panel_s">
                    <div class="panel-body">
                        <canvas id="survey_report_chart" style="width: 100% !important;height: 400px;"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    $(function() {
        var surveyReportServerParams = {};
        $.each($('._hidden_inputs._filters input'), function() {
            surveyReportServerParams[$(this).attr('name')] = '[name="' + $(this).attr('name') + '"]';
        });
        initDataTable('.table-survey_report', admin_url + 'tickets/table_survey_report', undefined, undefined, surveyReportServerParams);

        $('#dt_survey, #dt_client, #dt_department, #dt_survey_status').on('change', function() {
            $('input[name="survey"]').val($('#dt_survey').val());
            $('input[name="client"').val($('#dt_client').val());
            $('input[name="department"').val($('#dt_department').val());
            $('input[name="survey_status"').val($('#dt_survey_status').val());
            $('.table-survey_report').DataTable().ajax.reload();
        });
    });

    var mySurveyReportChart;

    var surveyReportChart = document.getElementById('survey_report_chart').getContext('2d');

    var surveyReportChartConfig = {
        type: 'bar',
        data: {
            labels: ['Label 1', 'Label 2', 'Label 3'],
            datasets: [{
                label: 'Label 1',
                data: [5, 20, 35],
                borderRadius: 20,
                backgroundColor: '#6c757d',
            }, {
                label: 'Label 2',
                data: [10, 25, 40],
                borderRadius: 20,
                backgroundColor: '#109618',
            }, {
                label: 'Label 3',
                data: [15, 30, 45],
                borderRadius: 20,
                backgroundColor: '#ffa500',

            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
        }
    }

    mySurveyReportChart = new Chart(surveyReportChart, surveyReportChartConfig);
</script>
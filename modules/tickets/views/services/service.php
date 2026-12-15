<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="modal fade" id="ticket-service-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <?= form_open(admin_url('tickets/service'), ['id' => 'ticket-service-form']); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">
                    <span
                        class="edit-title"><?= _l('ticket_service_edit'); ?></span>
                    <span
                        class="add-title"><?= _l('new_service'); ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div id="additional"></div>
                        <?= render_input('name', 'service_add_edit_name'); ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <?php echo render_select('department_id[]', !empty($departments) ? $departments : [], ['departmentid', 'name'], 'department', '', ['multiple' => true, 'data-actions-box' => true], [], '', '', false); ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <?php echo render_select('survey[]', !empty($surveys) ? $surveys : [], ['surveyid', 'subject'], 'survey', '', ['multiple' => true, 'data-actions-box' => true], [], '', '', false); ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default"
                    data-dismiss="modal"><?= _l('close'); ?></button>
                <button type="submit"
                    class="btn btn-primary"><?= _l('submit'); ?></button>
            </div>
        </div><!-- /.modal-content -->
        <?= form_close(); ?>
    </div><!-- /.modal-dialog -->
</div><!-- /.modal -->
<script>
    window.addEventListener('load', function() {
        appValidateForm($('#ticket-service-form'), {
            name: 'required',
            'department_id[]': 'required',
        }, manage_ticket_services);
        $('#ticket-service-modal').on('hidden.bs.modal', function(event) {
            $("#ticket-service-form").validate().resetForm();
            $('#ticket-service-form').trigger("reset");
            $('#additional').html('');
            $('#ticket-service-modal input[name="name"]').val('');
            $('#ticket-service-modal select[name="department_id[]"]').val('');
            $('#ticket-service-modal select[name="department_id[]"]').selectpicker('refresh');
            $('#ticket-service-modal select[name="survey[]"]').val('');
            $('#ticket-service-modal select[name="survey[]"]').selectpicker('refresh');
            $('.add-title').removeClass('hide');
            $('.edit-title').removeClass('hide');
        });
    });

    function manage_ticket_services(form) {
        var data = $(form).serialize();
        var url = form.action;
        var ticketArea = $('body').hasClass('ticket');
        if (ticketArea) {
            data += '&ticket_area=true';
        }
        $.post(url, data).done(function(response) {
            if (ticketArea) {
                response = JSON.parse(response);
                if (response.success == true && typeof(response.id) != 'undefined') {
                    var group = $('select#service');
                    group.find('option:first').after('<option value="' + response.id + '">' + response.name + '</option>');
                    group.selectpicker('val', response.id);
                    group.selectpicker('refresh');
                }
                $('#ticket-service-modal').modal('hide');
            } else {
                window.location.reload();
            }
        });
        return false;
    }

    function new_service() {
        $('#ticket-service-modal').modal('show');
        $('.edit-title').addClass('hide');
    }

    function edit_service(invoker, id) {
        var name = $(invoker).data('name');
        var department_ids = $(invoker).data('department_id');
        var departments = department_ids.toString().split(',');

        var surveys_ids = $(invoker).data('survey');
        var surveys = surveys_ids.toString().split(',');
        
        $('#additional').append(hidden_input('id', id));
        $('#ticket-service-modal input[name="name"]').val(name);
        $('#ticket-service-modal select[name="department_id[]"]').val(departments);
        $('#ticket-service-modal select[name="department_id[]"]').selectpicker('refresh');
        $('#ticket-service-modal select[name="survey[]"]').val(surveys);
        $('#ticket-service-modal select[name="survey[]"]').selectpicker('refresh');
        $('#ticket-service-modal').modal('show');
        $('.add-title').addClass('hide');
    }
</script>
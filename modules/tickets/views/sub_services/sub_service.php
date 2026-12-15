<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="modal fade" id="ticket-sub-service-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <?php echo form_open(admin_url('tickets/sub_service'), ['id' => 'ticket-sub-service-form']); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">
                    <span class="edit-title"><?php echo _l('edit_sub_service'); ?></span>
                    <span class="add-title"><?php echo _l('new_sub_service'); ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="id" value="">
                <div class="row">
                    <div class="col-md-12">
                        <?php echo render_input('name', 'sub_service_name'); ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <?php echo render_select('service_id', !empty($services) ? $services : [], ['serviceid', 'name', 'department_name'], 'service'); ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-primary"><?php echo _l('submit'); ?></button>
            </div>
        </div><!-- /.modal-content -->
        <?php echo form_close(); ?>
    </div><!-- /.modal-dialog -->
</div><!-- /.modal -->
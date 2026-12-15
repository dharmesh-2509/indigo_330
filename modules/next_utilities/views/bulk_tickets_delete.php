<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="no-margin"><?php echo _l('bulk_tickets_delete'); ?></h4>
                        <hr class="hr-panel-heading" />
                        <?php echo form_open_multipart(admin_url('next_utilities/delete_tickets'), array('id' => 'delete-tickets-form')); ?>
                        <div class="row" style="margin-bottom: 10px;">
                            <div class="col-md-4">
                                <?php echo render_date_input('date', 'select_date'); ?>
                                <span><?php echo _l('bulk_tickets_delete_hint'); ?></span>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary pull-left"><?php echo _l('run'); ?></button>
                            </div>
                        </div>
                        <?php echo form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
    appValidateForm("#delete-tickets-form", {
        date: 'required'
    });
</script>
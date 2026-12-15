<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <?php echo form_open_multipart(admin_url('next_utilities/chatgpt'), array('id' => 'chatgpt-form')); ?>
                        <div class="row">
                            <div class="col-md-12">
                                <?php echo render_textarea('chatgpt_api_key', 'chatgpt_api_key', get_option('chatgpt_api_key')); ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary pull-left"><?php echo _l('save'); ?></button>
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
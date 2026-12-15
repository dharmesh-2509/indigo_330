<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="panel_s">
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group select-placeholder">
                                    <label><?php echo _l('filter_by_customer'); ?></label>
                                    <select name="client_id[]" id="client_id[]" class="form-control selectpicker" data-width="100%" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>" multiple data-live-search="true">
                                        <?php foreach ($clients as $client) { ?>
                                            <option value="<?php echo $client['id']; ?>">
                                                <?php echo $client['name']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>

                            <?php if (has_permission('notes', '', 'create')) { ?>
                                <div class="col-md-8">
                                    <a href="javascript:void(0)" class="btn btn-primary pull-right" onclick="open_add_note_modal();return false;"> <i class="fa-regular fa-plus"></i><?php echo _l('add_note'); ?></a>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                <hr />
                <div class="row">
                    <div class="col-md-12" id="small-table">
                        <?php
                        $table_data = [];
                        $table_data = [
                            _l('id'),
                            _l('note_customer'),
                            _l('description'),
                            _l('added_form'),
                            _l('date_added'),
                            _l('note_options'),
                        ];
                        render_datatable($table_data, isset($class) ?  $class : 'note', [], [
                            'data-last-order-identifier' => 'note',
                            'data-default-order'  => get_table_last_order('note'),
                        ]);
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<?php $this->load->view('includes/note_modal'); ?>
<?php $departments = $this->departments_model->get(); ?>
<div class="row">
    <div class="col-md-12">
        <?php echo render_select('settings[customer_contact_department]', $departments, ['departmentid', 'name'], 'customer_contact_department', get_option('customer_contact_department')); ?>
    </div>
</div>
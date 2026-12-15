<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="tw-mb-2 sm:tw-mb-4">
                    <?php if (staff_can('create', 'services')) { ?>
                        <a href="javascript:void(0)" onclick="new_sub_service(); return false;" class="btn btn-primary">
                            <i class="fa-regular fa-plus tw-mr-1"></i>
                            <?php echo _l('new_sub_service'); ?>
                        </a>
                    <?php } ?>
                </div>

                <div class="panel_s">
                    <div class="panel-body panel-table-full">
                        <?php render_datatable([
                            _l('id'),
                            _l('sub_services_dt_name'),
                            _l('services_dt_name'),
                            _l('department'),
                            _l('options'),
                        ], 'sub_services'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $this->load->view('sub_services/sub_service'); ?>
<?php init_tail(); ?>
<script>
    $(function() {
        initDataTable('.table-sub_services', admin_url + 'tickets/table_sub_services', [4], [4], 'undefined', [1, 'asc']);

        $('#ticket-sub-service-modal').on('hidden.bs.modal', function(e) {
            $("#ticket-sub-service-form").validate().resetForm();
            $('#ticket-sub-service-form').trigger("reset");

            $('#id').val('');

            $("#service_id").val("");
            $("#service_id").selectpicker('refresh');
        });
    });

    function new_sub_service() {
        $('#ticket-sub-service-modal').modal('show');
        $('.edit-title').addClass('hide');
        $('.add-title').removeClass('hide');
    }

    appValidateForm($('#ticket-sub-service-form'), {
        name: 'required',
        service_id: 'required',
    });

    function edit_service(id) {
        if (id) {
            $.ajax({
                url: admin_url + 'tickets/get_sub_service_by_id/' + id,
                type: 'GET',
                success: function(response) {
                    response = JSON.parse(response);
                    if (response?.status == 1) {
                        if (response?.sub_service) {
                            $('#id').val(response.sub_service.id);

                            $('#name').val(response.sub_service.name);

                            $('#service_id').val(response.sub_service.service_id);
                            $('#service_id').selectpicker('refresh');

                            $('.edit-title').removeClass('hide');
                            $('.add-title').addClass('hide');

                            $('#ticket-sub-service-modal').modal('show');
                        }
                    }
                }
            });
        }
    }
</script>
</body>

</html>
<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <?php if ($email_exist_as_staff) { ?>
                    <div class="alert alert-danger">
                        Some of the departments email is used as staff member email, according to the docs, the support
                        department email must be unique email in the system, you must change the staff email or the support
                        department email in order all the features to work properly.
                    </div>
                <?php } ?>
                <?php
                if (total_rows('departments', 'password != \'\' AND email LIKE "%gmail.com%"') > 0) { ?>
                    <div class="alert alert-warning">
                        <p class="bold">
                            Starting from May 30, 2022, Google will no longer support sign in to your Google Account using
                            your email/username and account password.
                        </p>
                        <p>
                            If you are using your Google Account password to connect to SMTP, it's highly recommended to
                            <span class="bold">update your password with an App Password</span> to avoid any email sending
                            disruptions, find more information on how to generate App Password for your Google Account at
                            the following link: <a href="https://support.google.com/accounts/answer/185833?hl=en">https://support.google.com/accounts/answer/185833?hl=en</a>
                        </p>
                    </div>
                <?php
                }
                ?>

                <div class="tw-mb-2 sm:tw-mb-4">
                    <a href="#" onclick="new_department(); return false;" class="btn btn-primary">
                        <i class="fa-regular fa-plus tw-mr-1"></i>
                        <?php echo _l('new_department'); ?>
                    </a>
                </div>

                <div class="panel_s">
                    <div class="panel-body panel-table-full">
                        <?php render_datatable([
                            _l('id'),
                            _l('department_list_name'),
                            _l('department_email'),
                            _l('department_calendar_id'),
                            _l('options'),
                        ], 'departments'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="department" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <?php echo form_open(admin_url('departments/department'), ['id' => 'department-form']); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">
                    <span class="edit-title"><?php echo _l('edit_department'); ?></span>
                    <span class="add-title"><?php echo _l('new_department'); ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div id="additional"></div>
                        <!-- fake fields are a workaround for chrome autofill getting the wrong fields -->
                        <input type="text" class="fake-autofill-field" name="fakeusernameremembered" value='' tabindex="-1" />
                        <input type="password" class="fake-autofill-field" name="fakepasswordremembered" value='' tabindex="-1" />
                        <?php echo render_input('name', 'department_name'); ?>
                        <?php if (get_option('google_api_key') != '') { ?>
                            <?php echo render_input('calendar_id', 'department_calendar_id'); ?>
                        <?php } ?>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" name="hidefromclient" id="hidefromclient">
                            <label for="hidefromclient"><?php echo _l('department_hide_from_client'); ?></label>
                        </div>
                        <hr />
                        <?php echo render_input('unique_reference', 'unique_department_reference'); ?>
                        <?php echo render_input('email', 'department_email', '', 'email'); ?>
                        <?php echo render_select('smtp_id', $smtps, ['id', 'smtp_name'], 'smtp'); ?>
                        <br />
                        <h4><?php echo _l('email_to_ticket_config'); ?></h4>
                        <br />
                        <div class="form-group">
                            <label for="imap_protocol"><?php echo _l('imap_protocol'); ?></label><br />
                            <div class="radio radio-inline radio-primary">
                                <input type="radio" name="imap_protocol" id="default" value="default">
                                <label for="default">Default</label>
                            </div>
                            <div class="radio radio-inline radio-primary protocol-microsoft">
                                <input type="radio" name="imap_protocol" id="microsoft" value="microsoft">
                                <label for="microsoft">Microsoft OAuth 2.0</label>
                            </div>
                            <div class="radio radio-inline radio-primary protocol-google">
                                <input type="radio" name="imap_protocol" id="google" value="google">
                                <label for="google">Gmail OAuth 2.0</label>
                            </div>
                        </div>
                        <div class="smtp-fields">
                            <div class="tw-my-8 tw-border tw-border-solid tw-rounded-md tw-border-neutral-200 tw-px-3 tw-py-4 xoauth-microsoft-show">
                                <p>
                                    These details are obtained by setting up an app in your Microsoft Azure <a href="https://portal.azure.com/#view/Microsoft_AAD_RegisteredApps/ApplicationsListBlade" target="_blank">developer portal</a>.
                                </p>
                                <p>
                                    <span class="tw-font-semibold">Redirect URL:</span>
                                    <span class="tw-select-all"><?php echo admin_url('departments/imap_oauth_microsoft/token'); ?></span>
                                </p>
                                <div class="form-group">
                                    <label for="ClientId">Client Id</label>
                                    <input type="text" class="form-control" id="ClientId" name="microsoft_mail_client_id" value="" />
                                </div>
                                <div class="form-group">
                                    <label for="clientSecret">Client Secret</label>
                                    <input type="password" class="form-control" id="clientSecret" name="microsoft_mail_client_secret" value="" />
                                </div>
                                <div class="form-group">
                                    <label for="tenantId">Tenant ID (only relevant for Azure)</label>
                                    <input type="text" class="form-control" id="tenantId" name="microsoft_mail_azure_tenant_id" value="" />
                                </div>
                                <a href="javascript:void(0)" class="btn btn-primary microsoft_authenticate_btn">
                                    Authenticate
                                </a>
                                <div class="alert alert-warning microsoft_authenticate_warning">
                                    To authenticate, first add Client Id and Client Secret and save settings.
                                </div>
                                </form>
                            </div>

                            <div class="tw-my-8 tw-border tw-border-solid tw-rounded-md tw-border-neutral-200 tw-px-3 tw-py-4 xoauth-google-show">
                                <p>
                                    These details are obtained by setting up a project in your <a href="https://console.developers.google.com/" target="_blank">Google API Console</a>.
                                </p>
                                <p>
                                    <span class="tw-font-semibold">Redirect URL:</span>
                                    <span class="tw-select-all"><?php echo admin_url('departments/imap_oauth_google/token'); ?></span>
                                </p>
                                <div class="form-group">
                                    <label for="ClientId">Client Id</label>
                                    <input type="text" class="form-control" id="ClientId" name="google_mail_client_id" value="" />
                                </div>
                                <div class="form-group">
                                    <label for="clientSecret">Client Secret</label>
                                    <input type="password" class="form-control" id="clientSecret" name="google_mail_client_secret" value="" />
                                </div>
                                <a href="javascript:void(0)" class="btn btn-primary google_authenticate_btn">
                                    Authenticate
                                </a>
                                <div class="alert alert-warning google_authenticate_warning">
                                    To authenticate, first add Client Id and Client Secret and save settings.
                                </div>
                                </form>
                            </div>
                        </div>
                        <i class="fa-regular fa-circle-question pull-left tw-mt-0.5 tw-mr-1" data-toggle="tooltip" data-title="<?php echo _l('department_username_help'); ?>"></i>
                        <?php echo render_input('imap_username', 'department_username'); ?>
                        <?php echo render_input('host', 'dept_imap_host'); ?>
                        <div class='password_div'>
                            <?php echo render_input('password', 'dept_email_password', '', 'password'); ?>
                        </div>
                        <div class="form-group">
                            <label for="encryption"><?php echo _l('dept_encryption'); ?></label><br />
                            <div class="radio radio-primary radio-inline">
                                <input type="radio" name="encryption" value="tls" id="tls">
                                <label for="tls">TLS</label>
                            </div>
                            <div class="radio radio-primary radio-inline">
                                <input type="radio" name="encryption" value="ssl" id="ssl">
                                <label for="ssl">SSL</label>
                            </div>
                            <div class="radio radio-primary radio-inline">
                                <input type="radio" name="encryption" value="" id="no_enc" checked>
                                <label for="no_enc"><?php echo _l('dept_email_no_encryption'); ?></label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="folder" class="control-label">
                                <?php echo _l('imap_folder');
                                ?>
                                <a href="#" onclick="retrieve_imap_department_folders(); return false;">
                                    <i class="fa fa-refresh hidden" id="folders-loader"></i>
                                    <?php echo _l('retrieve_folders');
                                    ?>
                                </a>
                            </label>
                            <select name="folder" class="form-control selectpicker" id="folder"></select>
                        </div>
                        <div class="form-group">
                            <div class="checkbox checkbox-primary">
                                <input type="checkbox" name="delete_after_import" id="delete_after_import">
                                <label for="delete_after_import"><?php echo _l('delete_mail_after_import'); ?>
                            </div>
                            <hr />
                            <button onclick="test_dep_imap_connection(); return false;" class="btn btn-default"><?php echo _l('leads_email_integration_test_connection'); ?></button>
                        </div>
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
<?php init_tail(); ?>
<script>
    $(function() {
        initDataTable('.table-departments', window.location.href, [4], [4], undefined, [1, 'asc']);
        appValidateForm($('form'), {
            name: 'required',
            email: {
                email: true,
                remote: {
                    url: admin_url + "departments/email_exists",
                    type: 'post',
                    data: {
                        email: function() {
                            return $('input[name="email"]').val();
                        },
                        departmentid: function() {
                            return $('input[name="id"]').val();
                        }
                    }
                }
            }
        }, manage_departments);

        $('#department').on('hidden.bs.modal', function(event) {
            $('#additional').html('');
            $('#department input[type="text"]').val('');
            $('#department input[type="email"]').val('');
            $('input[name="delete_after_import"]').prop('checked', false);
            $('#smtp_id').val('');
            $('#smtp_id').selectpicker('refresh');
            $('.add-title').removeClass('hide');
            $('.edit-title').removeClass('hide');

            $("#department-form").validate().resetForm();
            $('#department-form').trigger("reset");

            $("#smtp_id").val('');
            $("#smtp_id").selectpicker('refresh');
        });

        $('input[name="imap_protocol"]').on('change', function() {
            var $selectEnc = $('select[name="encryption"]');

            var resetFields = function() {
                if ($selectEnc.hasClass('_modified')) {
                    $selectEnc.selectpicker('val', '');
                    $selectEnc.removeClass('_modified');
                }
            }

            if ($(this).val() === 'microsoft' || $(this).val() === 'google') {
                $('.smtp-fields').removeClass('hide');
                $('.xoauth-hide').addClass('hide');
                $('.xoauth-microsoft-show').addClass('hide');
                $('.xoauth-google-show').addClass('hide');
                $('.password_div').addClass('hide');

                if ($(this).val() === 'microsoft') {
                    $('.xoauth-microsoft-show').removeClass('hide');
                    if ($('input[name="microsoft_mail_client_id"]').val() != '' && $('input[name="microsoft_mail_client_secret"]').val() != '' && $('input[name="microsoft_mail_azure_tenant_id"]').val() != '') {
                        $('.microsoft_authenticate_btn').removeClass('hide');
                        $('.microsoft_authenticate_warning').addClass('hide');
                    } else {
                        $('.microsoft_authenticate_btn').addClass('hide');
                        $('.microsoft_authenticate_warning').removeClass('hide');
                    }
                }

                if ($(this).val() === 'google') {
                    $('.xoauth-google-show').removeClass('hide');
                    if ($('input[name="google_mail_client_id"]').val() != '' && $('input[name="google_mail_client_secret"]').val() != '') {
                        $('.google_authenticate_btn').removeClass('hide');
                        $('.google_authenticate_warning').addClass('hide');
                    } else {
                        $('.google_authenticate_btn').addClass('hide');
                        $('.google_authenticate_warning').removeClass('hide');
                    }
                }
            } else {
                $('.smtp-fields').removeClass('hide');
                $('.xoauth-hide').removeClass('hide');
                $('.xoauth-microsoft-show').addClass('hide');
                $('.xoauth-google-show').addClass('hide');
                $('.password_div').removeClass('hide');
                resetFields();
            }
        });
    });

    function manage_departments(form) {
        var data = $(form).serialize();
        var url = form.action;
        $.post(url, data).done(function(response) {
            response = JSON.parse(response);
            if (response.success == true) {
                alert_float('success', response.message);
            }
            if (response.email_exist_as_staff == true) {
                window.location.reload();
            }
            $('.table-departments').DataTable().ajax.reload();
            $('#department').modal('hide');
        }).fail(function(data) {
            var error = JSON.parse(data.responseText);
            alert_float('danger', error.message);
        });
        return false;
    }

    function new_department() {
        $('#department').modal('show');
        $('.edit-title').addClass('hide');
        $('#folder').html('');
        $('#folder').selectpicker('refresh');
        $('#default').prop('checked', true);
        $('.xoauth-hide').addClass('hide');
        $('.smtp-fields').addClass('hide');
        $('.xoauth-microsoft-show').addClass('hide');
        $('.xoauth-google-show').addClass('hide');
        $('.password_div').removeClass('hide');
    }

    function edit_department(invoker, id) {
        var hide_from_client = $(invoker).data('hide-from-client');
        var delete_after_import = $(invoker).data('delete-after-import');
        var folder = $(invoker).data('folder');
        $('input[name="hidefromclient"]').prop('checked', hide_from_client == 1);
        $('input[name="delete_after_import"]').prop('checked', delete_after_import == 1);

        var encryption = $(invoker).data('encryption');
        var input_enc_selector = encryption == '' ? '#no_enc' : '#' + encryption;
        $(input_enc_selector).prop('checked', true);

        $('#folder').html('<option value="' + folder + '" selected>' + folder + '</option>');
        $('#folder').selectpicker('refresh');

        $('#additional').append(hidden_input('id', id));

        $('#department input[name="name"]').val($(invoker).data('name'));
        $('#department input[name="unique_reference"]').val($(invoker).data('unique_reference'));
        $('#department input[name="email"]').val($(invoker).data('email'));
        $('#department input[name="calendar_id"]').val($(invoker).data('calendar-id'));
        $('#department input[name="password"]').val($(invoker).data('password'));
        $('#department input[name="imap_username"]').val($(invoker).data('imap_username'));
        $('#department input[name="host"]').val($(invoker).data('host'));

        $('#smtp_id').val($(invoker).data('smtp_id'));
        $('#smtp_id').selectpicker('refresh');

        $('#department').modal('show');
        $('.add-title').addClass('hide');

        var imap_protocol = $(invoker).data('imap_protocol');
        var input_imap_protocol_selector;
        if (imap_protocol == '') {
            input_imap_protocol_selector = '#default';
            $(input_imap_protocol_selector).prop('checked', true);
            $('.password_div').removeClass('hide');
            $('.xoauth-hide').addClass('hide');
            $('.smtp-fields').addClass('hide');
            $('.xoauth-microsoft-show').addClass('hide');
            $('.xoauth-google-show').addClass('hide');
        } else {
            input_imap_protocol_selector = '#' + imap_protocol;
            $(input_imap_protocol_selector).prop('checked', true);
        }

        $('input[name="microsoft_mail_client_id"]').val($(invoker).data('microsoft_mail_client_id'));
        $('input[name="microsoft_mail_client_secret"]').val($(invoker).data('microsoft_mail_client_secret'));
        $('input[name="microsoft_mail_azure_tenant_id"]').val($(invoker).data('microsoft_mail_azure_tenant_id'));
        $('input[name="google_mail_client_id"]').val($(invoker).data('google_mail_client_id'));
        $('input[name="google_mail_client_secret"]').val($(invoker).data('google_mail_client_secret'));

        if ($(invoker).data('microsoft_mail_client_id') != '' && $(invoker).data('microsoft_mail_client_secret') != '' && $(invoker).data('microsoft_mail_azure_tenant_id')) {
            $(".microsoft_authenticate_btn").attr("href", admin_url + 'departments/imap_oauth_microsoft/token?imapid=' + id);
        } else {
            $(".microsoft_authenticate_btn").attr("href", 'javascript:void(0)');
        }

        if ($(invoker).data('google_mail_client_id') != '' && $(invoker).data('google_mail_client_secret') != '') {
            $(".google_authenticate_btn").attr("href", admin_url + 'departments/imap_oauth_google/token?imapid=' + id);
        } else {
            $(".google_authenticate_btn").attr("href", 'javascript:void(0)');
        }

        if (imap_protocol == 'default') {
            $('.password_div').removeClass('hide');
            $('.xoauth-hide').addClass('hide');
            $('.smtp-fields').addClass('hide');
            $('.xoauth-microsoft-show').addClass('hide');
            $('.xoauth-google-show').addClass('hide');
        }

        if (imap_protocol == 'microsoft') {
            $('.smtp-fields').removeClass('hide');
            $('.password_div').addClass('hide');
            $('.xoauth-microsoft-show').removeClass('hide');
            $('.xoauth-google-show').addClass('hide');

            if ($(invoker).data('microsoft_mail_client_id') != '' && $(invoker).data('microsoft_mail_client_secret') != '' && $(invoker).data('microsoft_mail_azure_tenant_id')) {
                $('.microsoft_authenticate_btn').removeClass('hide');
                $('.microsoft_authenticate_warning').addClass('hide');
            } else {
                $('.microsoft_authenticate_btn').addClass('hide');
                $('.microsoft_authenticate_warning').removeClass('hide');
            }

            $('.xoauth-hide').addClass('hide');
        }

        if (imap_protocol == 'google') {
            $('.smtp-fields').removeClass('hide');
            $('.password_div').addClass('hide');
            $('.xoauth-google-show').removeClass('hide');
            $('.xoauth-microsoft-show').addClass('hide');

            if ($(invoker).data('google_mail_client_id') != '' && $(invoker).data('google_mail_client_secret') != '') {
                $('.google_authenticate_btn').removeClass('hide');
                $('.google_authenticate_warning').addClass('hide');
            } else {
                $('.google_authenticate_btn').addClass('hide');
                $('.google_authenticate_warning').removeClass('hide');
            }

            $('.xoauth-hide').addClass('hide');
        }
    }

    function retrieve_imap_department_folders() {
        retrieve_imap_folders(admin_url + 'departments/folders', {
            email: $('input[name="email"]').val(),
            password: $('input[name="password"]').val(),
            host: $('input[name="host"]').val(),
            username: $('input[name="imap_username"]').val(),
            encryption: $('input[name="encryption"]:checked').val()
        })
    }

    function test_dep_imap_connection() {
        var imap_protocol = $('input[name="imap_protocol"]:checked').val();

        var data = {};
        data.id = $('input[name="id"]').val();
        data.imap_protocol = $('input[name="imap_protocol"]:checked').val();
        data.email = $('input[name="email"]').val();
        data.host = $('input[name="host"]').val();
        data.username = $('input[name="imap_username"]').val();
        data.encryption = $('input[name="encryption"]:checked').val();
        data.folder = $('#folder').selectpicker('val');
        if (imap_protocol == 'default') {
            data.password = $('input[name="password"]').val();
        } else if (imap_protocol == 'microsoft') {
            data.microsoft_mail_client_id = $('input[name="microsoft_mail_client_id"]').val();
            data.microsoft_mail_client_secret = $('input[name="microsoft_mail_client_secret"]').val();
            data.microsoft_mail_azure_tenant_id = $('input[name="microsoft_mail_azure_tenant_id"]').val();
        } else if (imap_protocol == 'google') {
            data.google_mail_client_id = $('input[name="google_mail_client_id"]').val();
            data.google_mail_client_secret = $('input[name="google_mail_client_secret"]').val();
        }

        $.post(admin_url + 'departments/test_imap_connection', data)
            .done(function(response) {
                response = JSON.parse(response);
                alert_float(response.alert_type, response.message);
            });
    }
</script>
</body>

</html>
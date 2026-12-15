<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="tw-mb-2 sm:tw-mb-4">
                    <a href="#" onclick="new_smtp(); return false;" class="btn btn-primary">
                        <i class="fa-regular fa-plus tw-mr-1"></i>
                        <?php echo _l('new_smtp'); ?>
                    </a>
                </div>
                <div class="panel_s">
                    <div class="panel-body panel-table-full">
                        <?php render_datatable([
                            _l('id'),
                            _l('smtp_name'),
                            _l('smtp_email'),
                            _l('options'),
                        ], 'smtps'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="smtp_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <?php echo form_open(admin_url('departments/smtp'), ['id' => 'smtp-form']); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">
                    <span class="edit-title"><?php echo _l('edit_smtp'); ?></span>
                    <span class="add-title"><?php echo _l('new_smtp'); ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div id="additional"></div>
                        <h4><?php echo _l('settings_smtp_settings_heading'); ?> <small><?php echo _l('settings_smtp_settings_subheading'); ?></small></h4>
                        <hr />
                        <div class="form-group">
                            <?php echo render_input('smtp_name', 'smtp_name', ''); ?>
                            <label for="mail_engine"><?php echo _l('mail_engine'); ?></label><br />
                            <div class="radio radio-inline radio-primary">
                                <input type="radio" name="mail_engine" id="phpmailer" value="phpmailer">
                                <label for="phpmailer">PHPMailer</label>
                            </div>
                            <div class="radio radio-inline radio-primary">
                                <input type="radio" name="mail_engine" id="codeigniter" value="codeigniter">
                                <label for="codeigniter">CodeIgniter</label>
                            </div>
                            <hr />
                            <label for="email_protocol"><?php echo _l('email_protocol'); ?></label><br />
                            <div class="radio radio-inline radio-primary">
                                <input type="radio" name="email_protocol" id="smtp" value="smtp">
                                <label for="smtp">SMTP</label>
                            </div>
                            <div class="radio radio-inline radio-primary protocol-microsoft">
                                <input type="radio" name="email_protocol" id="microsoft" value="microsoft">
                                <label for="microsoft">Microsoft OAuth 2.0</label>
                            </div>
                            <div class="radio radio-inline radio-primary protocol-google">
                                <input type="radio" name="email_protocol" id="google" value="google">
                                <label for="google">Gmail OAuth 2.0</label>
                            </div>
                            <div class="radio radio-inline radio-primary">
                                <input type="radio" name="email_protocol" id="sendmail" value="sendmail">
                                <label for="sendmail">Sendmail</label>
                            </div>
                            <div class="radio radio-inline radio-primary">
                                <input type="radio" name="email_protocol" id="mail" value="mail">
                                <label for="mail">Mail</label>
                            </div>
                        </div>
                        <div class="smtp-fields">
                            <div class="tw-my-8 tw-border tw-border-solid tw-rounded-md tw-border-neutral-200 tw-px-3 tw-py-4 xoauth-microsoft-show">
                                <p>
                                    These details are obtained by setting up an app in your Microsoft Azure <a href="https://portal.azure.com/#view/Microsoft_AAD_RegisteredApps/ApplicationsListBlade" target="_blank">developer portal</a>.
                                </p>
                                <p>
                                    <span class="tw-font-semibold">Redirect URL:</span>
                                    <span class="tw-select-all"><?php echo admin_url('departments/smtp_oauth_microsoft/token'); ?></span>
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
                                    <span class="tw-select-all"><?php echo admin_url('departments/smtp_oauth_google/token'); ?></span>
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
                            <div class="form-group mtop15">
                                <label for="smtp_encryption"><?php echo _l('smtp_encryption'); ?></label><br />
                                <select name="smtp_encryption" id="smtp_encryption" class="selectpicker" data-width="100%">
                                    <option value=""><?php echo _l('smtp_encryption_none'); ?></option>
                                    <option value="ssl">SSL</option>
                                    <option value="tls">TLS</option>
                                </select>
                            </div>
                            <?php echo render_input('smtp_host', 'settings_email_host', ''); ?>
                            <?php echo render_input('smtp_port', 'settings_email_port', ''); ?>
                        </div>
                        <?php echo render_input('smtp_email', 'settings_email', ''); ?>
                        <div class="xoauth-hide smtp-fields">
                            <i class="fa fa-question-circle pull-left" data-toggle="tooltip" data-title="<?php echo _l('smtp_username_help'); ?>"></i>
                            <?php echo render_input('smtp_username', 'smtp_username', ''); ?>
                            <?php echo render_input('smtp_password', 'settings_email_password', '', 'password', array('autocomplete' => 'off')); ?>
                        </div>
                        <?php echo render_input('smtp_email_charset', 'settings_email_charset', ''); ?>
                        <hr />
                        <h4><?php echo _l('settings_send_test_email_heading'); ?></h4>
                        <p class="text-muted"><?php echo _l('settings_send_test_email_subheading'); ?></p>
                        <div class="form-group">
                            <div class="input-group">
                                <input type="email" class="form-control" name="test_email" data-ays-ignore="true" placeholder="<?php echo _l('settings_send_test_email_string'); ?>">
                                <div class="input-group-btn">
                                    <button type="button" class="btn btn-default test_email p7">Test</button>
                                </div>
                            </div>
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
        initDataTable('.table-smtps', window.location.href, [], [], undefined, [0, 'asc']);

        appValidateForm($('form'), {
            smtp_name: 'required',
            // mail_engine: 'required',
            // email_protocol: 'required',
            // smtp_encryption: 'required',
            // smtp_host: 'required',
            // smtp_port: 'required',
            // smtp_email: 'required',
            // smtp_username: 'required',
            // smtp_password: 'required',
            // smtp_email_charset: 'required',
        }, manage_smtps);

        $('.test_email').on('click', function() {
            var email = $('input[name="test_email"]').val();
            if (email != '') {
                $(this).attr('disabled', true);
                $.post(admin_url + 'departments/sent_smtp_test_email', $('#smtp-form').serialize()).done(function(data) {
                    response = JSON.parse(data);
                    console.log(response.message);
                    alert_float(response.alert_type, response.message);
                    $('.test_email').prop("disabled", false);
                });
            }
        });

        $('#smtp_modal').on('hidden.bs.modal', function(event) {
            $('#additional').html('');

            $("#smtp-form").validate().resetForm();
            $('#smtp-form').trigger("reset");

            $("#smtp_encryption").val('');
            $("#smtp_encryption").selectpicker('refresh');

            $('.add-title').removeClass('hide');
            $('.edit-title').removeClass('hide');
        });

        $('input[name="mail_engine"]').on('change', function() {
            if ($(this).val() == 'codeigniter') {
                $('.protocol-microsoft').addClass('hide');
                $('.protocol-google').addClass('hide');

                if ($('input[name="email_protocol"]:checked').val() == 'microsoft') {
                    $('#smtp').prop('checked', true);
                    $('#microsoft').trigger('change');
                    $('.xoauth-microsoft-show').addClass('hide');
                    $('.xoauth-hide').removeClass('hide');
                }

                if ($('input[name="email_protocol"]:checked').val() == 'google') {
                    $('#smtp').prop('checked', true);
                    $('#google').trigger('change');
                    $('.xoauth-google-show').addClass('hide');
                    $('.xoauth-hide').removeClass('hide');
                }
            } else {
                $('.protocol-microsoft').removeClass('hide');
                $('.protocol-google').removeClass('hide');
            }
        });

        $('input[name="email_protocol"]').on('change', function() {
            var $inputHost = $('input[name="smtp_host"]');
            var $inputPort = $('input[name="smtp_port"]');
            var $selectEnc = $('select[name="smtp_encryption"]');

            var resetFields = function() {
                if ($selectEnc.hasClass('_modified')) {
                    $selectEnc.selectpicker('val', '');
                    $selectEnc.removeClass('_modified');
                }

                if ($inputPort.hasClass('_modified')) {
                    $inputPort.val('');
                    $inputPort.removeClass('_modified');
                }

                if ($inputHost.hasClass('_modified')) {
                    $inputHost.val('');
                    $inputHost.removeClass('_modified');
                }
            }

            if ($(this).val() == 'mail') {
                $('.xoauth-hide').addClass('hide');
                $('.smtp-fields').addClass('hide');
                $('.xoauth-microsoft-show').addClass('hide');
                $('.xoauth-google-show').addClass('hide');
                resetFields();
            } else if ($(this).val() === 'microsoft' || $(this).val() === 'google') {
                $('.smtp-fields').removeClass('hide');
                $('.xoauth-hide').addClass('hide');
                $('.xoauth-microsoft-show').addClass('hide');
                $('.xoauth-google-show').addClass('hide');

                if ($(this).val() === 'microsoft') {
                    $('.xoauth-microsoft-show').removeClass('hide');
                    if ($inputHost.val() == '') {
                        $inputHost.val('smtp.office365.com');
                        $inputHost.addClass('_modified');
                    }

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
                    if ($inputHost.val() == '') {
                        $inputHost.val('smtp.gmail.com');
                        $inputHost.addClass('_modified');
                    }

                    if ($('input[name="google_mail_client_id"]').val() != '' && $('input[name="google_mail_client_secret"]').val() != '') {
                        $('.google_authenticate_btn').removeClass('hide');
                        $('.google_authenticate_warning').addClass('hide');
                    } else {
                        $('.google_authenticate_btn').addClass('hide');
                        $('.google_authenticate_warning').removeClass('hide');
                    }
                }

                if ($inputPort.val() == '') {
                    $inputPort.val('587');
                    $inputPort.addClass('_modified');
                    if ($selectEnc.selectpicker('val') == '') {
                        $selectEnc.selectpicker('val', 'tls');
                        $selectEnc.addClass('_modified');
                    }
                }
            } else {
                $('.smtp-fields').removeClass('hide');
                $('.xoauth-hide').removeClass('hide');
                $('.xoauth-microsoft-show').addClass('hide');
                $('.xoauth-google-show').addClass('hide');
                resetFields();
            }
        });
    });

    function manage_smtps(form) {
        var data = $(form).serialize();
        var url = form.action;
        $.post(url, data).done(function(response) {
            response = JSON.parse(response);
            if (response.success == true) {
                alert_float('success', response.message);
            }
            $('.table-smtps').DataTable().ajax.reload();
            $('#smtp_modal').modal('hide');
        }).fail(function(data) {
            var error = JSON.parse(data.responseText);
            alert_float('danger', error.message);
        });
        return false;
    }

    function new_smtp() {
        $('#smtp_modal').modal('show');
        $('.edit-title').addClass('hide');
        $('#phpmailer').prop('checked', true);
        $('#smtp').prop('checked', true);
        $('.xoauth-microsoft-show').addClass('hide');
        $('.xoauth-google-show').addClass('hide');
        $('.microsoft_authenticate_btn').addClass('hide');
        $('.google_authenticate_btn').addClass('hide');
    }

    function edit_smtp(invoker, id) {
        $('#additional').append(hidden_input('id', id));

        $('#smtp_name').val($(invoker).data('smtp_name'));

        var mail_engine = $(invoker).data('mail_engine');
        var input_mail_engine_selector;
        if (mail_engine == '') {

        } else {
            input_mail_engine_selector = '#' + mail_engine;
            $(input_mail_engine_selector).prop('checked', true);
        }

        var email_protocol = $(invoker).data('email_protocol');
        var input_email_protocol_selector;
        if (email_protocol == '') {
            input_email_protocol_selector = '#no_enc';
        } else {
            input_email_protocol_selector = '#' + email_protocol;
            $(input_email_protocol_selector).prop('checked', true);
        }

        $('#smtp_host').val($(invoker).data('smtp_host'));
        var ctype = $('#smtp_encryption');
        ctype.selectpicker('val', $(invoker).data('smtp_encryption'));
        ctype.selectpicker('refresh');
        $('#smtp_port').val($(invoker).data('smtp_port'));
        $('#smtp_email').val($(invoker).data('smtp_email'));
        $('#smtp_username').val($(invoker).data('smtp_username'));
        $('#smtp_password').val($(invoker).data('smtp_password'));
        $('#smtp_email_charset').val($(invoker).data('smtp_email_charset'));
        $('input[name="microsoft_mail_client_id"]').val($(invoker).data('microsoft_mail_client_id'));
        $('input[name="microsoft_mail_client_secret"]').val($(invoker).data('microsoft_mail_client_secret'));
        $('input[name="microsoft_mail_azure_tenant_id"]').val($(invoker).data('microsoft_mail_azure_tenant_id'));
        $('input[name="google_mail_client_id"]').val($(invoker).data('google_mail_client_id'));
        $('input[name="google_mail_client_secret"]').val($(invoker).data('google_mail_client_secret'));

        if ($(invoker).data('microsoft_mail_client_id') != '' && $(invoker).data('microsoft_mail_client_secret') != '' && $(invoker).data('microsoft_mail_azure_tenant_id')) {
            $(".microsoft_authenticate_btn").attr("href", admin_url + 'departments/smtp_oauth_microsoft/token?smtpid=' + id);
        } else {
            $(".microsoft_authenticate_btn").attr("href", 'javascript:void(0)');
        }

        if ($(invoker).data('google_mail_client_id') != '' && $(invoker).data('google_mail_client_secret') != '') {
            $(".google_authenticate_btn").attr("href", admin_url + 'departments/smtp_oauth_google/token?smtpid=' + id);
        } else {
            $(".google_authenticate_btn").attr("href", 'javascript:void(0)');
        }

        if (email_protocol == 'smtp' || email_protocol == 'sendmail' || email_protocol == 'mail') {
            $('.xoauth-microsoft-show').addClass('hide');
            $('.xoauth-google-show').addClass('hide');
        }

        if (email_protocol == 'microsoft') {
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

        if (email_protocol == 'google') {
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

        $('#smtp_modal').modal('show');
        $('.add-title').addClass('hide');
    }
</script>
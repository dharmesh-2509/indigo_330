<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php if (is_client_logged_in() && $navigationEnabled) {
    $_announcements = get_announcements_for_user(false);
    if (count($_announcements) > 0) { ?>
        <div class="panel_s">
            <?php foreach ($_announcements as $__announcement) { ?>
                <?php if ($__announcement['from_customer_admins'] == 1) { ?>
                    <div class="panel-body announcement tc-content" style="background-color: rgb(234 245 254 / 83%);">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="alert-dismissible" role="alert">
                                    <a href="<?php echo site_url('clients/dismiss_announcement/' . $__announcement['announcementid']); ?>"
                                        class="close">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                            stroke="currentColor" class="tw-w-5 tw-h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </a>
                                    <h4 class="tw-my-0 text-info tw-font-medium">
                                        <?php echo _l('announcement'); ?>
                                        <?php if ($__announcement['showname'] == 1) {
                                            echo _l('announcement_from') . ' ' . $__announcement['userid'];
                                        } ?>!
                                    </h4>
                                    <small>
                                        <?php echo _l('announcement_date', _dt($__announcement['dateadded'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="row mtop20">
                            <div class="col-md-3">
                                <div class="staff_profile_image" style="height: 250px;width: 250px;position: relative;">
                                    <div class="" style="position: absolute;height: 80%;width: 80%;background-color: #cdcce9;transform: translate(-50%, -50%);top: 50%;left: 50%;border-radius: 100%;z-index: 0;"></div>
                                    <?php $customer_admin = _get_customer_admin(get_client_user_id()); ?>
                                    <?php if (!empty($customer_admin) && file_exists(FCPATH . 'uploads/staff_profile_images/' . $customer_admin['staff_id'] . '/' . 'thumb_' . $customer_admin['profile_image'])) { ?>
                                        <img src="<?php echo site_url('uploads/staff_profile_images/' . $customer_admin['staff_id'] . '/' . 'thumb_' . $customer_admin['profile_image']); ?>" alt="<?php echo $customer_admin['firstname'] . ' ' . $customer_admin['lastname']; ?>" style="height: 100%;width: 100%;object-fit: contain;z-index: 1;position: relative;" />
                                    <?php } ?>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <h4 class="announcement-name tw-mb-0 tw-mt-5 tw-font-semibold">
                                    <?php echo $__announcement['name']; ?>
                                </h4>
                                <div class="announcement-message tw-text-neutral-500 [&>p:last-child]:tw-mb-0">
                                    <?php echo check_for_links($__announcement['message']); ?>
                                    <p style="margin: 20px 0 2px;"><?php echo _l('best_regards'); ?></p>
                                    <p><?php echo !empty($customer_admin) ? $customer_admin['firstname'] . ' ' . $customer_admin['lastname'] : ''; ?></p>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="seesa_branding_image" style="height: 250px;width: 150px;">
                                    <?php if (file_exists(module_dir_path(ANNOUNCEMENTS_MODULE_NAME, 'images/seesa branding.png'))) { ?>
                                        <img src="<?php echo module_dir_url(ANNOUNCEMENTS_MODULE_NAME, 'images/seesa branding.png'); ?>" alt="Seesa Branding" style="height: 100%;width: 100%;object-fit: contain;" />
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } else { ?>
                    <div class="panel-body announcement mbot15 tc-content">
                        <div class="alert-dismissible" role="alert">
                            <a href="<?php echo site_url('clients/dismiss_announcement/' . $__announcement['announcementid']); ?>"
                                class="close">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                    stroke="currentColor" class="tw-w-5 tw-h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </a>
                            <h4 class="tw-my-0 text-info tw-font-medium">
                                <?php echo _l('announcement'); ?>
                                <?php if ($__announcement['showname'] == 1) {
                                    echo _l('announcement_from') . ' ' . $__announcement['userid'];
                                } ?>!
                            </h4>
                            <small>
                                <?php echo _l('announcement_date', _dt($__announcement['dateadded'])); ?>
                            </small>
                        </div>
                        <h4 class="announcement-name tw-mb-0 tw-mt-5 tw-font-semibold">
                            <?php echo $__announcement['name']; ?>
                        </h4>
                        <div class="announcement-message tw-text-neutral-500 [&>p:last-child]:tw-mb-0">
                            <?php echo check_for_links($__announcement['message']); ?>
                        </div>
                    </div>
                <?php } ?>
            <?php } ?>
        </div>
    <?php } ?>
<?php } ?>
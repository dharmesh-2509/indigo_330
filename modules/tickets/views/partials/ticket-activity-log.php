<div role="tabpanel" class="tab-pane" id="activity_log">
    <div class="clearfix"></div>
    <div class="panel_s">
        <div class="panel-heading"><?php echo _l('activity_log'); ?></div>
        <div class="panel-body">
            <div class="activity-feed" style="height: 500px;overflow-y: scroll;">
                <?php $activity_log = get_ticket_activity_log($ticket->ticketid); ?>
                <?php if (!empty($activity_log)) { ?>
                    <?php foreach ($activity_log as $log) { ?>
                        <div class="feed-item">
                            <div class="date">
                                <span class="text-has-action" data-toggle="tooltip" data-title="<?php echo _dt($log['date']); ?>">
                                    <?php echo time_ago($log['date']); ?>
                                </span>
                            </div>
                            <div class="text">
                                <?php if ($log['contact_id'] > 0) { ?>
                                    <?php echo get_company_name(get_user_id_by_contact_id($log['contact_id'])) . ' (' . get_contact_full_name($log['contact_id']) . ')'; ?><br />
                                <?php } elseif ($log['staff_id'] > 0) { ?>
                                    <?php echo get_staff_full_name($log['staff_id']); ?><br />
                                <?php } ?>
                                <?php echo $log['description']; ?>
                            </div>
                        </div>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </div>
</div>
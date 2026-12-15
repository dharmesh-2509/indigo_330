<div role="tabpanel" class="tab-pane" id="surveys">
    <div class="clearfix"></div>
    <table class="table dt-table" data-order-col="1" data-order-type="desc">
        <thead>
            <tr>
                <th><?php echo _l('check_box'); ?></th>
                <th><?php echo _l('survey_name'); ?></th>
                <th><?php echo _l('assigned_ticket'); ?></th>
                <th><?php echo _l('survey_status'); ?></th>
                <th><?php echo _l('department_name'); ?></th>
                <th><?php echo _l('date_survey_complete'); ?></th>
                <th><?php echo _l('options'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($surveys)) { ?>
                <?php foreach ($surveys as $survey) { ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="survey_checkbox" value="<?php echo $survey['survey_id']; ?>" data-ticket_id="<?php echo $survey['ticket_id']; ?>" <?php echo $survey['selected'] == 1 ? 'checked' : ''; ?> <?php echo $survey['survey_status'] == 2 ? 'disabled' : ''; ?>>
                        </td>
                        <td>
                            <?php if ($survey['survey_status'] == 2) { ?>
                                <a href="javascript:void(0)" onclick="view_survey_result_onclick(<?php echo $survey['id']; ?>);"><?php echo get_survey_name_by_id($survey['survey_id']); ?></a>
                            <?php } else {
                                echo get_survey_name_by_id($survey['survey_id']);
                            } ?>
                        </td>
                        <td><?php echo get_staff_full_name($ticket->assigned); ?></td>
                        <td>
                            <?php if ($survey['survey_status'] == 0) { ?>
                                <span class="label" style="border:1px solid <?php echo adjust_hex_brightness('#dc3545', 0.4); ?>; color: #dc3545;background: <?php echo adjust_hex_brightness('#dc3545', 0.04); ?>;"><?php echo _l('pending'); ?></span>
                            <?php } elseif ($survey['survey_status'] == 1) { ?>
                                <span class="label" style="border:1px solid <?php echo adjust_hex_brightness('#e0a800', 0.4); ?>; color: #e0a800;background: <?php echo adjust_hex_brightness('#e0a800', 0.04); ?>;"><?php echo _l('waiting'); ?></span>
                            <?php } elseif ($survey['survey_status'] == 2) { ?>
                                <span class="label" style="border:1px solid <?php echo adjust_hex_brightness('#218838', 0.4); ?>; color: #218838;background: <?php echo adjust_hex_brightness('#218838', 0.04); ?>;"><?php echo _l('completed'); ?></span>
                            <?php } ?>
                        </td>
                        <td><?php echo get_department_name_by_id($ticket->department); ?></td>
                        <td><?php echo $survey['complete_date']; ?></td>
                        <td>
                            <?php if ($survey['survey_status'] != 2) { ?>
                                <a href="<?php echo admin_url('tickets/resend_survey/' . $survey['survey_id'] . '/' . $survey['ticket_id']) ?>" data-toggle="tooltip" data-title="<?php echo _l('resend'); ?>"><i class="fa-solid fa-square-arrow-up-right fa-lg"></i></a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            <?php } ?>
        </tbody>
    </table>
</div>
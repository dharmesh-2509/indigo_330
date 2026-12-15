<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="modal fade" id="view_survey_result_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">
                    <?php echo $title ?>
                </h4>
            </div>
            <div class="modal-body">
                <?php if (!empty($survey_result)) { ?>
                    <div class="row">
                        <div class="col-md-6 animated fadeIn">
                            <div class="panel_s">
                                <div class="panel-heading">
                                    <h4 class="panel-title">
                                        <?php echo e($title); ?>
                                    </h4>
                                </div>
                                <div class="panel-body">
                                    <?php $text_questions = []; ?>
                                    <?php if (count($survey->questions) > 0) {
                                        foreach ($survey->questions as $question) {  ?>
                                            <div class="mbot20">
                                                <?php if ($question['boxtype'] == 'checkbox' || $question['boxtype'] == 'radio') { ?>
                                                    <h4 class="bold no-mbot"><?php echo e($question['question']); ?></h4>
                                                    <hr />
                                                    <?php $x = 0;
                                                    foreach ($question['box_descriptions'] as $box_description) { ?>
                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                <div class="row">
                                                                    <div class="col-md-8">
                                                                        <span class="bold"><?php echo e($box_description['description']); ?></span>
                                                                    </div>
                                                                    <div class="col-md-4 text-right">
                                                                        <?php
                                                                        $total_box_description_answers = total_rows(db_prefix() . 'form_results', ['rel_id' => $survey->surveyid, 'boxdescriptionid' => $box_description['questionboxdescriptionid'], 'rel_type' => 'survey', 'resultsetid' => !empty($survey_result) ? $survey_result['resultsetid'] : 0]);
                                                                        $total_box_answers             = total_rows(db_prefix() . 'form_results', ['rel_id' => $survey->surveyid, 'boxid' => $box_description['boxid'], 'rel_type' => 'survey', 'resultsetid' => !empty($survey_result) ? $survey_result['resultsetid'] : 0]);
                                                                        ?>
                                                                        <?php echo e($total_box_description_answers); ?> /
                                                                        <?php echo e($total_box_answers); ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-12">
                                                                <?php
                                                                $percent = ($total_box_description_answers > 0 ? number_format(($total_box_description_answers * 100) / $total_box_answers, 2) : 0);
                                                                ?>
                                                                <div class="progress">
                                                                    <div class="progress-bar progress-bar-info progress-bar-striped"
                                                                        role="progressbar" aria-valuenow="40" aria-valuemin="0" aria-valuemax="100"
                                                                        style="width: <?php echo $percent; ?>%" data-percent="<?php echo e($percent); ?>">
                                                                        <?php echo e($percent); ?>%
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php } ?>
                                                    <!-- End question boxes -->
                                                <?php } elseif ($question['boxtype'] == 'input' || $question['boxtype'] == 'textarea') {
                                                    $text_questions[] = $question;
                                                } ?>
                                                <!-- end if is boxtype || radio -->
                                            </div>
                                        <?php } ?>
                                    <?php
                                    } ?>
                                </div>
                            </div>
                        </div>
                        <?php if (count($text_questions) > 0) { ?>
                            <div class="col-md-6">
                                <div class="panel_s">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">
                                            <?php echo _l('survey_text_questions_results'); ?>
                                        </h4>
                                    </div>
                                    <div class="panel-body">
                                        <?php
                                        $original_questions = $text_questions;
                                        foreach ($text_questions as $question) { ?>
                                            <h4 class="bold no-mbot"><?php echo e($question['question']); ?></h4>
                                            <?php $answer = get_survey_answer($question['questionid'], $question['rel_id'], !empty($survey_result) ? $survey_result['resultsetid'] : 0); ?>
                                            <p><?php echo isset($answer) && $answer['answer'] != '' ? $answer['answer'] : '--'; ?></p>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="panel_s">
                                <div class="panel-body">
                                    <p><?php echo _l('survey_result_not_found'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>
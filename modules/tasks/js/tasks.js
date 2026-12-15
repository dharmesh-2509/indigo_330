$(function () {
  $("body").on("click focus", "#task_root_cause", function (e) {
    init_new_task_root_cause();
  });

  $("body").on("click focus", "#task_corrective_action", function (e) {
    init_new_task_corrective_action();
  });

  $("body").on("click focus", "#task_preventive_action", function (e) {
    init_new_task_preventive_action();
  });

  $("body").on("shown.bs.modal", "#task-modal", function () {
    do_task_checklist_items_height(),
      init_tags_inputs(),
      fix_task_modal_left_col_height(),
      $(document).off("focusin.modal");
    var e = window.location.href;
    if (e.indexOf("#comment_") > -1) {
      var t = e.split("#comment_");
      (t = t[t.length - 1]),
        $('[data-task-comment-href-id="' + t + '"]').click();
    } else if (e.indexOf("#root_cause_") > -1) {
      var t = e.split("#root_cause_");
      (t = t[t.length - 1]),
        $('[data-task-root-cause-href-id="' + t + '"]').click();
    } else if (e.indexOf("#corrective_") > -1) {
      var t = e.split("#corrective_");
      (t = t[t.length - 1]),
        $('[data-task-corrective-href-id="' + t + '"]').click();
    } else if (e.indexOf("#preventive_") > -1) {
      var t = e.split("#preventive_");
      (t = t[t.length - 1]),
        $('[data-task-preventive-href-id="' + t + '"]').click();
    }
  });

  $("body").on(
    "click" + (null != navigator.userAgent.match(/iPad/i) ? " touchstart" : ""),
    ".notifications a.notification-top, .notification_link",
    function (e) {
      e.preventDefault();
      var t,
        a = $(this),
        i = a.hasClass("notification_link")
          ? a.data("link")
          : e.currentTarget.href,
        n = i.split("#"),
        s = !0;
      if (n[1] && n[1].indexOf("=") > -1)
        if (((s = !1), (t = n[1].split("=")[1]), n[1].indexOf("postid") > -1))
          (postid = t),
            $(window).width() > 769
              ? $(".open_newsfeed.desktop").click()
              : $(".open_newsfeed.mobile").click();
        else if (n[1].indexOf("taskid") > -1) {
          var o = void 0;
          if (i.indexOf("#comment_") > -1) {
            var l = i.split("#comment_");
            o = l[l.length - 1];
          } else if (i.indexOf("#root_cause_") > -1) {
            var l = i.split("#root_cause_");
            o = l[l.length - 1];
          }
          init_task_modal(t, o);
        } else
          n[1].indexOf("leadid") > -1
            ? init_lead(t)
            : n[1].indexOf("eventid") > -1 && view_event(t);
      a.hasClass("desktopClick") ||
        a.parent("li").find(".not-mark-as-read-inline").click(),
        s &&
          setTimeout(function () {
            window.location.href = n;
          }, 50);
    }
  );
});

function add_task_root_cause(e) {
  var t = {};
  taskRootCauseAttachmentDropzone.files.length > 0
    ? taskRootCauseAttachmentDropzone.processQueue(e)
    : (tinymce.activeEditor
        ? (t.content = tinyMCE.activeEditor.getContent())
        : ((t.content = $("#task_root_cause").val()), (t.no_editor = !0)),
      (t.taskid = e),
      $.post(admin_url + "tasks/add_task_root_cause", t).done(function (e) {
        _task_append_html((e = JSON.parse(e)).taskHtml),
          tinymce.remove("#task_root_cause");
      }));
}

function add_task_corrective_action(e) {
  var t = {};
  taskCorrectiveActionAttachmentDropzone.files.length > 0
    ? taskCorrectiveActionAttachmentDropzone.processQueue(e)
    : (tinymce.activeEditor
        ? (t.content = tinyMCE.activeEditor.getContent())
        : ((t.content = $("#task_corrective_action").val()),
          (t.no_editor = !0)),
      (t.taskid = e),
      $.post(admin_url + "tasks/add_task_corrective_action", t).done(function (
        e
      ) {
        _task_append_html((e = JSON.parse(e)).taskHtml),
          tinymce.remove("#task_corrective_action");
      }));
}

function add_task_preventive_action(e) {
  var t = {};
  taskPreventiveActionAttachmentDropzone.files.length > 0
    ? taskPreventiveActionAttachmentDropzone.processQueue(e)
    : (tinymce.activeEditor
        ? (t.content = tinyMCE.activeEditor.getContent())
        : ((t.content = $("#task_corrective_action").val()),
          (t.no_editor = !0)),
      (t.taskid = e),
      $.post(admin_url + "tasks/add_task_preventive_action", t).done(function (
        e
      ) {
        _task_append_html((e = JSON.parse(e)).taskHtml),
          tinymce.remove("#task_preventive_action");
      }));
}

function init_new_task_root_cause(e) {
  tinymce.remove("#task_root_cause"),
    "undefined" != typeof taskRootCauseAttachmentDropzone &&
      taskRootCauseAttachmentDropzone.destroy(),
    $("#dropzoneTaskRootCause").removeClass("hide"),
    $("#addTaskRootCauseBtn").removeClass("hide"),
    (taskRootCauseAttachmentDropzone = new Dropzone(
      "#task-root-cause-form",
      appCreateDropzoneOptions({
        uploadMultiple: !0,
        clickable: "#dropzoneTaskRootCause",
        previewsContainer: ".dropzone-task-root-cause-previews",
        autoProcessQueue: !1,
        addRemoveLinks: !0,
        parallelUploads: 20,
        maxFiles: 20,
        paramName: "file",
        sending: function (e, t, a) {
          a.append(
            "taskid",
            $("#addTaskRootCauseBtn").attr("data-root-cause-task-id")
          ),
            tinyMCE.activeEditor
              ? a.append("content", tinyMCE.activeEditor.getContent())
              : a.append("content", $("#task_root_cause").val());
        },
        success: function (e, t) {
          (t = JSON.parse(t)),
            0 === this.getUploadingFiles().length &&
              0 === this.getQueuedFiles().length &&
              (_task_append_html(t.taskHtml),
              tinymce.remove("#task_root_cause"));
        },
      })
    ));
  var t = _simple_editor_config();
  (void 0 !== e && !1 !== e) || (t.auto_focus = !0),
    is_ios() || init_editor("#task_root_cause", t);
}

function init_new_task_corrective_action(e) {
  tinymce.remove("#task_corrective_action"),
    "undefined" != typeof taskCorrectiveActionAttachmentDropzone &&
      taskCorrectiveActionAttachmentDropzone.destroy(),
    $("#dropzoneTaskCorrectiveAction").removeClass("hide"),
    $("#addTaskCorrectiveActionBtn").removeClass("hide"),
    (taskCorrectiveActionAttachmentDropzone = new Dropzone(
      "#task-corrective-action-form",
      appCreateDropzoneOptions({
        uploadMultiple: !0,
        clickable: "#dropzoneTaskCorrectiveAction",
        previewsContainer: ".dropzone-task-corrective-action-previews",
        autoProcessQueue: !1,
        addRemoveLinks: !0,
        parallelUploads: 20,
        maxFiles: 20,
        paramName: "file",
        sending: function (e, t, a) {
          a.append(
            "taskid",
            $("#addTaskCorrectiveActionBtn").attr("data-corrective-task-id")
          ),
            tinyMCE.activeEditor
              ? a.append("content", tinyMCE.activeEditor.getContent())
              : a.append("content", $("#task_corrective_action").val());
        },
        success: function (e, t) {
          (t = JSON.parse(t)),
            0 === this.getUploadingFiles().length &&
              0 === this.getQueuedFiles().length &&
              (_task_append_html(t.taskHtml),
              tinymce.remove("#task_corrective_action"));
        },
      })
    ));
  var t = _simple_editor_config();
  (void 0 !== e && !1 !== e) || (t.auto_focus = !0),
    is_ios() || init_editor("#task_corrective_action", t);
}

function init_new_task_preventive_action(e) {
  tinymce.remove("#task_preventive_action"),
    "undefined" != typeof taskPreventiveActionAttachmentDropzone &&
      taskPreventiveActionAttachmentDropzone.destroy(),
    $("#dropzoneTaskPreventiveAction").removeClass("hide"),
    $("#addTaskPreventiveActionBtn").removeClass("hide"),
    (taskPreventiveActionAttachmentDropzone = new Dropzone(
      "#task-preventive-action-form",
      appCreateDropzoneOptions({
        uploadMultiple: !0,
        clickable: "#dropzoneTaskPreventiveAction",
        previewsContainer: ".dropzone-task-preventive-action-previews",
        autoProcessQueue: !1,
        addRemoveLinks: !0,
        parallelUploads: 20,
        maxFiles: 20,
        paramName: "file",
        sending: function (e, t, a) {
          a.append(
            "taskid",
            $("#addTaskPreventiveActionBtn").attr("data-preventive-task-id")
          ),
            tinyMCE.activeEditor
              ? a.append("content", tinyMCE.activeEditor.getContent())
              : a.append("content", $("#task_preventive_action").val());
        },
        success: function (e, t) {
          (t = JSON.parse(t)),
            0 === this.getUploadingFiles().length &&
              0 === this.getQueuedFiles().length &&
              (_task_append_html(t.taskHtml),
              tinymce.remove("#task_preventive_action"));
        },
      })
    ));
  var t = _simple_editor_config();
  (void 0 !== e && !1 !== e) || (t.auto_focus = !0),
    is_ios() || init_editor("#task_preventive_action", t);
}

function remove_task_root_cause(e) {
  confirm_delete() &&
    requestGetJSON("tasks/remove_root_cause/" + e).done(function (t) {
      (!0 !== t.success && "true" != t.success) ||
        ($('[data-commentid="' + e + '"]').remove(),
        $('[data-comment-attachment="' + e + '"]').remove(),
        _task_attachments_more_and_less_checks());
    });
}

function remove_task_corrective_action(e) {
  confirm_delete() &&
    requestGetJSON("tasks/remove_corrective_action/" + e).done(function (t) {
      (!0 !== t.success && "true" != t.success) ||
        ($('[data-commentid="' + e + '"]').remove(),
        $('[data-comment-attachment="' + e + '"]').remove(),
        _task_attachments_more_and_less_checks());
    });
}

function remove_task_preventive_action(e) {
  confirm_delete() &&
    requestGetJSON("tasks/remove_preventive_action/" + e).done(function (t) {
      (!0 !== t.success && "true" != t.success) ||
        ($('[data-commentid="' + e + '"]').remove(),
        $('[data-comment-attachment="' + e + '"]').remove(),
        _task_attachments_more_and_less_checks());
    });
}

function edit_task_root_cause(e) {
  var t = $('[data-edit-root_cause="' + e + '"]');
  if ((t.next().addClass("hide"), t.removeClass("hide"), !is_ios())) {
    tinymce.remove("#task_root_cause_" + e);
    var a = _simple_editor_config();
    (a.auto_focus = "task_root_cause_" + e),
      init_editor("#task_root_cause_" + e, a),
      tinymce.triggerSave();
  }
}

function edit_task_preventive_action(e) {
  var t = $('[data-edit-preventive="' + e + '"]');
  if ((t.next().addClass("hide"), t.removeClass("hide"), !is_ios())) {
    tinymce.remove("#task_preventive_" + e);
    var a = _simple_editor_config();
    (a.auto_focus = "task_preventive_" + e),
      init_editor("#task_preventive_" + e, a),
      tinymce.triggerSave();
  }
}

function edit_task_corrective_action(e) {
  var t = $('[data-edit-corrective="' + e + '"]');
  if ((t.next().addClass("hide"), t.removeClass("hide"), !is_ios())) {
    tinymce.remove("#task_corrective_" + e);
    var a = _simple_editor_config();
    (a.auto_focus = "task_corrective_" + e),
      init_editor("#task_corrective_" + e, a),
      tinymce.triggerSave();
  }
}

function cancel_edit_root_cause(e) {
  var t = $('[data-edit-root_cause="' + e + '"]');
  tinymce.remove('[data-edit-root_cause="' + e + '"] textarea'),
    t.addClass("hide"),
    t.next().removeClass("hide");
}

function cancel_edit_corrective_action(e) {
  var t = $('[data-edit-corrective="' + e + '"]');
  tinymce.remove('[data-edit-corrective="' + e + '"] textarea'),
    t.addClass("hide"),
    t.next().removeClass("hide");
}

function cancel_edit_preventive_action(e) {
  var t = $('[data-edit-preventive="' + e + '"]');
  tinymce.remove('[data-edit-preventive="' + e + '"] textarea'),
    t.addClass("hide"),
    t.next().removeClass("hide");
}

function save_edited_root_cause(e, t) {
  tinymce.triggerSave();
  var a = {};
  (a.id = e),
    (a.task_id = t),
    (a.content = $('[data-edit-root_cause="' + e + '"]')
      .find("textarea")
      .val()),
    is_ios() && (a.no_editor = !0),
    $.post(admin_url + "tasks/edit_root_cause", a).done(function (t) {
      !0 === (t = JSON.parse(t)).success || "true" == t.success
        ? (alert_float("success", t.message), _task_append_html(t.taskHtml))
        : cancel_edit_comment(e),
        tinymce.remove('[data-edit-root_cause="' + e + '"] textarea');
    });
}

function save_edited_corrective_action(e, t) {
  tinymce.triggerSave();
  var a = {};
  (a.id = e),
    (a.task_id = t),
    (a.content = $('[data-edit-corrective="' + e + '"]')
      .find("textarea")
      .val()),
    is_ios() && (a.no_editor = !0),
    $.post(admin_url + "tasks/edit_corrective_action", a).done(function (t) {
      !0 === (t = JSON.parse(t)).success || "true" == t.success
        ? (alert_float("success", t.message), _task_append_html(t.taskHtml))
        : cancel_edit_comment(e),
        tinymce.remove('[data-edit-corrective="' + e + '"] textarea');
    });
}

function save_edited_preventive_action(e, t) {
  tinymce.triggerSave();
  var a = {};
  (a.id = e),
    (a.task_id = t),
    (a.content = $('[data-edit-preventive="' + e + '"]')
      .find("textarea")
      .val()),
    is_ios() && (a.no_editor = !0),
    $.post(admin_url + "tasks/edit_preventive_action", a).done(function (t) {
      !0 === (t = JSON.parse(t)).success || "true" == t.success
        ? (alert_float("success", t.message), _task_append_html(t.taskHtml))
        : cancel_edit_comment(e),
        tinymce.remove('[data-edit-preventive="' + e + '"] textarea');
    });
}

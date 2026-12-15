var table_note;

$(function () {
  var NoteServerParams = {
    client_id: "[name='client_id[]']",
  };

  table_note = $("table.table-note");

  _table_api = initDataTable(
    table_note,
    admin_url + "next_utilities/table_notes",
    undefined,
    undefined,
    NoteServerParams
  );

  $.each(NoteServerParams, function (i, obj) {
    $("select" + obj).on("change", function () {
      table_note.DataTable().ajax.reload();
    });
  });

  $("#note_modal").on("hidden.bs.modal", function (e) {
    $("#note-form").trigger("reset");
    $(".form-group p").remove();
    $("#note-form .form-group").removeClass("has-error");
    $("#note-form #clientid").selectpicker("val", "");
    $("#note-form #clientid").selectpicker("refresh");
  });

  /** Create New Note **/
  add_hotkey("Shift+N", function () {
    if ($("#_task_modal").is(":visible")) {
      $("#_task_modal").modal("hide");
    }

    if ($("#task-modal").is(":visible")) {
      $("#task-modal").modal("hide");
    }

    if ($("#lead-modal").is(":visible")) {
      $("#lead-modal").modal("hide");
    }

    $("#note_modal").modal("show");
  });

  validate_contact_form();
});

function validate_contact_form() {
  appValidateForm(
    "#note-form",
    {
      clientid: "required",
      description: "required",
    },
    noteFormHandler
  );
}

function noteFormHandler(form) {
  var formURL = $(form).attr("action");
  var formData = new FormData($(form)[0]);

  $.ajax({
    type: "post",
    url: formURL,
    data: formData,
    contentType: false,
    cache: false,
    processData: false,
    success: function (response) {
      response = JSON.parse(response);
      if (response.status == 1) {
        alert_float("success", response.message);
        $("#note_modal").modal("hide");
        $("#note-form").trigger("reset");
        $(".table-note").DataTable().ajax.reload();
        $("#note-form #clientid").selectpicker("val", "");
        $("#note-form #clientid").selectpicker("refresh");
      } else {
        alert_float("danger", response.message);
      }
    },
  });
}

function open_add_note_modal() {
  $("#note_modal").modal("show");
}

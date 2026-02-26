(function ($) {
  $("#popup").dialog({ width: 600, height: 500 });
  function createTNCDialog() {
    $(this).find(".coh-heading").append('<button class="tnc-close">X</button>');
    $(".tnc-close").on("click", () => {
      $(this).dialog("close");
      $("body").removeClass("tnc-overlay");
    });
    $("body").addClass("tnc-overlay");
  }

  const tncDialogConfig = {
    classes: { "ui-dialog": "tnc" },
    closeOnEscape: false,
    create: createTNCDialog,
    buttons: {
      "I agree": function () {
        localStorage.setItem("tncagree", true);
        $(this).dialog("close");
        $("body").removeClass("tnc-overlay");
      },
    },
  };

  $(".terms").click(function (e) {
    e.preventDefault();
    $("#tnc").dialog(tncDialogConfig);
    $("body").addClass("tnc-footer");
  });

  if (!localStorage.getItem("tncagree")) {
    $("#tnc").show();
    $("#tnc").dialog({
      ...tncDialogConfig,
      position: {
        my: "center",
        at: "center",
        of: $(".terms"),
      },
    });
  } else {
    $("#tnc").hide();
  }
})(jQuery);

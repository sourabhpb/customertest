// Group Selector // DSTAP-3888-Unused file: keep file for legacy logic
(function ($) {
    if (!$('body').hasClass('user-logged-in')) {
      localStorage.setItem("redirect", true);
    }
  if ($('body').hasClass('user-logged-in') && localStorage.getItem("redirect") === 'true') {
    const group =  localStorage.getItem("group-selected");
    localStorage.setItem("redirect", false);
    if( group === null || group === undefined ){
      window.location.href = `/home`;
    } else {
      window.location.href = `/${group}/home`;
    }
  }

  const locationPath = window.location.pathname.slice(1).replace("/home", "");

  $(".group-selector")
    .find("option")
    .each(function () {
      const value = $(this).text().trim().toLowerCase().replace(" ", "-");
      $(this).attr("value", value);
      if (locationPath === value) {
        $(".group-selector").val(value);
      } else {
        $(".group-selector").val("select group");
      }
    });

  $(".group-selector").prepend(
    `<option value="select group">Select Group</option>`
  );

  // if $('.group-selector').parent.hasClass('blank') {

  // }

  $(".group-selector").on("change", function () {
    const value = $(this).val();
    if (value === "select group") {
      return;
    }
    localStorage.setItem("group-selected", value);

    if ($(".group-selector").parent().hasClass("blank")) {
      window.open(`${location.href}/${value}/home`);
    }
    window.location.href = `/${value}/home`;
  });
})(jQuery);

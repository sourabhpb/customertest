function printDiv() {
  var browserDetected = detectBrowser();
  // Safari does not render images in print pdf with width and height attributes,
  // so they were left out.
  // If Chrome and Edge need them.  Add attributes.
  if (browserDetected === "Chrome" || browserDetected === "Edge"){
    var headerImg = document.getElementById("header-img");
    var footerImg = document.getElementById("footer-img");
    headerImg.setAttribute("width", "240px");
    headerImg.setAttribute("height", "40px");
    footerImg.setAttribute("width", "140px");
    footerImg.setAttribute("height", "35px");
  }
  var divContents = document.getElementById('edit-maximizer-print').innerHTML;
  var iframe = document.createElement('iframe');
  iframe.style.position = 'absolute';
  iframe.style.width = '0px';
  iframe.style.height = '0px';
  iframe.style.border = 'none';
  document.body.appendChild(iframe);

  var iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
  iframeDoc.open();
  iframeDoc.write('<html><head><title>First Citizens Deferral Maximizer</title>');
  iframeDoc.write('</head><body>');
  iframeDoc.write(divContents);
  iframeDoc.write('</body></html>');
  iframeDoc.close();

  iframe.contentWindow.focus();
  iframe.contentWindow.print();
}

function detectBrowser() {
  var userAgent = navigator.userAgent;
  var browserName = "Unknown";

  if (/chrome|crios|crmo/i.test(userAgent) && !/edg/i.test(userAgent)) {
    browserName = "Chrome";
  } else if (/edg/i.test(userAgent)) {
    browserName = "Edge";
  }

  return browserName;
}

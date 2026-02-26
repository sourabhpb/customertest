/**
 * @file
 * Access unpublished content module js.
 *
 */
(function ($, Drupal, drupalSettings) {
  'use strict';
  Drupal.behaviors.access_unpublished_content = {
    attach: function (context, settings) {
      //code
      let isCookieSet = drupalSettings.isCookieSet;
      let islatestrevisionSet = getParameterByName('latestrevision');
      if(isCookieSet && islatestrevisionSet) {
        let  workflowStateRevokeUrl = window.location.origin + window.location.pathname + '?workflowstaterevoke=true';
        createDynamicWorkflowState(drupalSettings.buttonLabel, workflowStateRevokeUrl);
      }

      var anchor = document.getElementById("workflow-revoke");
      anchor.addEventListener("click", function (event) {
        let cookieValue = getCookie('accessUnpublishedContent');
        if (cookieValue) {
          document.cookie = "accessUnpublishedContent=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
          window.location = window.location.href.split("?")[0];
        }
      });
    }
  };

  function getCookie(cname) {
    let name = cname + "=";
    let decodedCookie = decodeURIComponent(document.cookie);
    let ca = decodedCookie.split(';');
    for (let i = 0; i < ca.length; i++) {
      let c = ca[i];
      while (c.charAt(0) == ' ') {
        c = c.substring(1);
      }
      if (c.indexOf(name) == 0) {
        return c.substring(name.length, c.length);
      }
    }
    return "";
  }

  function generate_token(length){
    //edit the token allowed characters
    var a = "abcdefg$ijklm#nopqrstuvwxyz987654321@ABCDEFGHIJKLMNOPQRSTUVWXYZ^1234567890".split("");
    var b = [];
    for (var i=0; i<length; i++) {
      var j = (Math.random() * (a.length-1)).toFixed(0);
      b[i] = a[j];
    }
    return b.join("");
  }

  function getParameterByName(name, url = window.location.href) {
    name = name.replace(/[\[\]]/g, '\\$&');
    var regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
      results = regex.exec(url);
    if (!results) return null;
    if (!results[2]) return '';
    return decodeURIComponent(results[2].replace(/\+/g, ' '));
  }

  function createDynamicWorkflowState(title, url) {
    //Dynamic create link
    let a = document.createElement('a'); //  create new a
    let linkText = document.createTextNode(title);
    a.appendChild(linkText);
    a.title = title; // set title to the a
    a.href = 'javascript:;' // set href to the a
    a.id = 'workflow-revoke' // set id to the a
    a.setAttribute('class', 'button link'); // set class to the a

    //Dynamic wrapper div
    let workflowState = document.createElement("div"); // create new div
    workflowState.setAttribute("class", "workflowstate-wrapper"); // set class to the div

    //Dynamic get the parent element
    let parentDiv = document.createElement('div'); // create new div
    parentDiv.setAttribute('class', 'workflowstate-link-container'); // set class to the div

    workflowState.appendChild(parentDiv); // append the new parent div to the parent

    parentDiv.appendChild(a); //append the new a to the parent
    document.body.appendChild(workflowState); //append the new parent div to the body
  }
})(jQuery, Drupal, drupalSettings);

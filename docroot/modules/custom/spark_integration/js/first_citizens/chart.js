/**
 * @file
 * JavaScript's between Highcharts and Drupal webform customized.
 */
(($, Drupal, once, drupalSettings) => {
  'use strict';

  Drupal.behaviors.chartsHighcharts = {
    attach: function (context) {

      let dynamicArray = [];
      let token = drupalSettings.spark_integration.csrfToken;

      let elements = once('card-chart', context.querySelectorAll('.chart-hover'));
      dynamicArray = getData(elements);
      for (let key in dynamicArray) {
        drawChart(dynamicArray[key].chartContainerRenderId, dynamicArray[key].subTitle, dynamicArray[key].data);
      }

      $(".select-goal").select2({
        templateResult: formatState
      });

      $(".select2-hide-option").select2({
        templateResult: formatStateHideDefaultOption
      });

      $('.allow-numeric-percentage').keypress(function (e) {
        if (e.which != 8 && e.which != 0 && e.which != 37 && (e.which < 48 || e.which > 57)) {
          return false;
        }
      });

      $(document).on('mouseover', '.select2-results__option--highlighted', function () {
        if ($(this).attr('aria-selected') == 'false') {
          $(this).find(".select2-radio").addClass('select2-radio-hover');
        }
      });
      $(document).on('mouseout', '.select2-results__option--highlighted', function () {
        if ($(this).attr('aria-selected') == 'false') {
          $(this).find(".select2-radio").removeClass('select2-radio-hover');
        }
      });

      //generic webform modal
      $('body').on('click', ".webform-modal", function (e) {
        let targetModal = $(this).attr('data-source-class');
        $("body").addClass("loading");
        $("." + targetModal).find(".modal").show();
        $("." + targetModal).find(".modal-wrapper").show();
      });

      $(".modal-close").on('click', function (e) {
        $("body").removeClass("loading");
        $(this).parent().closest('.modal').hide();
        $(this).parent().closest(".modal-wrapper").hide();
      });

      //Event for on change, call ajax
      $('.select-goal').on('change', function (e) {
        e.preventDefault();
        if ($(this).attr('data-customize') == $('[name=select_your_goal] :selected').val()) {
          $('input:text[name=goal_base_future_deferrals]').removeAttr('readonly');
          $('input:text[name=goal_variable_future_deferrals]').removeAttr('readonly');
          $('input:text[name=goal_base_future_deferrals]').val('');
          $('input:text[name=goal_variable_future_deferrals]').val('');
        } else {
          $('input:text[name=goal_base_future_deferrals]').attr("readonly", "readonly");
          $('input:text[name=goal_variable_future_deferrals]').attr("readonly", "readonly");
        }

        token = ajaxRequest(unserialize($('.input_your_information_page_data').attr('data-default')), token);
        dynamicArray = getData(elements);

        if ($(this).attr('data-customize') == $('[name=select_your_goal] :selected').val()) {
          $('input:text[name=goal_base_future_deferrals]').removeAttr('readonly');
          $('input:text[name=goal_variable_future_deferrals]').removeAttr('readonly');
        } else {
          $('input:text[name=goal_base_future_deferrals]').attr("readonly", "readonly");
          $('input:text[name=goal_variable_future_deferrals]').attr("readonly", "readonly");
        }
      });

      $('.goal-base-future-deferrals-wrapper').on('focusout', function (e) {
        if ($('input:text[name=goal_base_future_deferrals]').prop('readonly')) {
          // The input field is read-only
          return;
        }
        e.preventDefault();
        token = ajaxRequest(unserialize($('.input_your_information_page_data').attr('data-default')), token);
        dynamicArray = getData(elements);
      });

      $('.goal-variable-future-deferrals-wrapper').on('focusout', function (e) {
        if ($('input:text[name=goal_variable_future_deferrals]').prop('readonly')) {
          // The input field is read-only
          return;
        }
        e.preventDefault();
        token = ajaxRequest(unserialize($('.input_your_information_page_data').attr('data-default')), token);
        dynamicArray = getData(elements);
      });

      $('.webform-button--next').on('click', function (e) {
        $('.click-track').val('fromOutput');
      });

      $(document).on({
        click: function (e) {
          if (typeof (event.target.name) !== "undefined" && event.target.name !== null) {
            //if(event.target.name == 'goal_base_future_deferrals')
            //console.log(event.target.name);
          }
        },
        ajaxStart: function () {
          $("body").addClass("loading");// For ajax loading
          $(".webform-modal-loader").show();
          $(".ajax-error").html("");
        },
        ajaxStop: function () {
          setTimeout(function () {
            $(".webform-modal-loader").hide();
            $("body").removeClass("loading"); // For ajax loading stop
          }, 300);
        }
      });

      //On load
      $('#goal-base-future-deferrals-id').replaceWith($('.goal-base-future-deferrals-wrapper'));
      $('#goal-variable-future-deferrals-id').replaceWith($('.goal-variable-future-deferrals-wrapper'));

      if ($('.select-goal').attr('data-customize') == $('[name=select_your_goal] :selected').val()) {
        $('input:text[name=goal_base_future_deferrals]').removeAttr('readonly');
        $('input:text[name=goal_variable_future_deferrals]').removeAttr('readonly');
      } else {
        $('input:text[name=goal_base_future_deferrals]').attr("readonly", "readonly");
        $('input:text[name=goal_variable_future_deferrals]').attr("readonly", "readonly");
        if ($('.click-track').val() == 'fromInput' && $('.select-goal').attr('data-nextlevel-value') != $('.select-goal').val()) {
          $(".select-goal").val($('.select-goal').attr("data-nextlevel-value"));
          token = ajaxRequest(unserialize($('.input_your_information_page_data').attr('data-default')), token);
          dynamicArray = getData(elements);
          $('.select-goal').trigger('change');
        }
      }

      $('.loader').html("");
    }
  };

  // For select2 options to hide the default option
  function formatStateHideDefaultOption(state, container) {
    if (!state.id) {
      $(container).addClass('display-none');
      return state.text;
    }

    let $state = $(
      '<span>' + state.text + '</span>'
    );
    return $state;
  };

  // For select2 options
  function formatState(state, container) {
    if (!state.id) {
      return state.text;
    }
    if (!state.id) {
      return state.text;
    }

    let displayClass = "";
    if ($('.select-goal').attr('data-show2pct-value') == $('.select-goal').attr('data-hidecondition-value')) {
      if ($('.select-goal').attr('data-hide-value') == state.text) {
        state.disabled = true;
        displayClass = "class='display-none'";
        $(container).addClass('display-none');
      }
    }

    let selected = (state.selected == true) ? "checked=checked" : "";
    var $state = $(
      '<span ' + displayClass + '><input class="select2-radio" ' + selected + ' type="radio" name="select_goal" value="' + state.text + '"> <label for="' + state.text + '"> ' + state.text + '</label></span>'
    );
    return $state;
  };

  //collect the values
  function getData(elements) {
    let dynamicArray = [];
    let dataMultipleGoalArray = [];
    let dataMultipleCurrentArray = [];
    elements.forEach(element => {
      let numerator = "", numeratorTotal = "",
        type = "", chartContainerRenderId = "",
        denominatorTotal = "", subTitleFull = "";
      let dataArr = [];
      let dataObject = new Object();

      dataArr.push("");
      type = element.getAttribute('data-type');
      denominatorTotal = element.getAttribute('data-DenominatorTotal');

      if (type == 'goal') {
        numerator = element.getAttribute('data-goalNumerator');
        numeratorTotal = element.getAttribute('data-goalNumeratorTotal');
        chartContainerRenderId = element.getAttribute('data-goalId');

        subTitleFull = '$' + numeratorTotal + ' of <br /> $' + denominatorTotal + ' max'; // Initial sub title
        dataObject.subTitle = subTitleFull;
        dataObject.total = denominatorTotal.replace(/[^0-9.]/g, '') - numeratorTotal.replace(/[^0-9.]/g, '');
      }
      else {
        numerator = element.getAttribute('data-currentNumerator');
        numeratorTotal = element.getAttribute('data-currentNumeratorTotal');
        chartContainerRenderId = element.getAttribute('data-currentId');

        subTitleFull = '$' + numeratorTotal + ' of <br /> $' + denominatorTotal + ' max'; // Initial sub title

        dataObject.subTitle = subTitleFull;
        dataObject.total = denominatorTotal.replace(/[^0-9.]/g, '') - numeratorTotal.replace(/[^0-9.]/g, '');
      }

      dataArr.push(numerator.replace(/[^0-9.]/g, ''));
      dataArr.push(element.getAttribute('data-colorcode'));
      dataObject.chartContainerRenderId = chartContainerRenderId;
      dataObject.defautcolorcode = element.getAttribute('data-defaultcolorcode');

      if (type == 'goal') {
        dataMultipleGoalArray.push(dataArr);
        dataObject.data = dataMultipleGoalArray;

      } else {
        dataMultipleCurrentArray.push(dataArr);
        dataObject.data = dataMultipleCurrentArray;
      }
      type = element.getAttribute('data-type');
      dynamicArray[type] = dataObject;

      element.addEventListener("mouseenter", function (e) {
        e.preventDefault();
        this.classList.add('active-chart');
        let colorcode = e.target.getAttribute('data-colorcode');
        let child = this.querySelector('.legend-title');
        child.style.borderBottom = "1px solid #" + colorcode;
        redrawChartOnHover(e);
      });

      element.addEventListener("mouseleave", function (e) {
        e.preventDefault();
        redrawChartOnOut(e, dynamicArray);
        let child = this.querySelector('.legend-title');
        child.style.borderBottom = "1px solid transparent";
        this.classList.remove('active-chart')
      });

    });

    for (let key in dynamicArray) {
      let dataArr = [];

      dataArr.push("");
      dataArr.push(parseFloat(dynamicArray[key].total));
      dataArr.push(dynamicArray[key].defautcolorcode);

      dynamicArray[key].data.push(dataArr)
    };

    return dynamicArray;
  }

  //serialize to unserialize
  function unserialize(serializedData) {
    let urlParams = new URLSearchParams(serializedData); // get interface / iterator
    let unserializedData = {}; // prepare result object
    for (let [key, value] of urlParams) { // get pair > extract it to key/value
      unserializedData[key.replace("amp;", "")] = value;
    }
    return unserializedData;
  }

  //Ajax request
  function ajaxRequest(data, token) {
    let updateToken = "";
    let sparkObject = new Object();

    sparkObject.AnnualBasePay = data['AnnualBasePay'];
    sparkObject.CurrentPreTaxVar = data['CurrentPreTaxVar'];
    sparkObject.CurrentPTBase = data['CurrentPTBase'];
    sparkObject.CurrentRothBase = data['CurrentRothBase'];
    sparkObject.CurrentRothVar = data['CurrentRothVar'];
    sparkObject.DOB = data['DOB'];
    sparkObject.FutureVariablePay = data['FutureVariablePay'];
    sparkObject.PlanNumber = data['PlanNumber'];
    sparkObject.YTDMatch = data['YTDMatch'];
    sparkObject.YTDPreTax = data['YTDPreTax'];
    sparkObject.YTDRoth = data['YTDRoth'];
    sparkObject.YTDVariablePay = data['YTDVariablePay'];

    // In modeler page we need to pass the SelectGoal, CustomBasePCT, CustomVariablePCT.
    let SelectGoal = $('[name=select_your_goal] :selected').val();
    sparkObject.SelectGoal = SelectGoal;

    if ($('input:text[name=goal_variable_future_deferrals]').prop('readonly')) {
      sparkObject.CustomBasePCT = null;
    } else {
      let CustomBasePCT = $('input:text[name=goal_base_future_deferrals]').val();
      sparkObject.CustomBasePCT = CustomBasePCT.replace("%", "");
    }

    if ($('input:text[name=goal_variable_future_deferrals]').prop('readonly')) {
      sparkObject.CustomVariablePCT = null;
    } else {
      let CustomVariablePCT = $('input:text[name=goal_variable_future_deferrals]').val();
      sparkObject.CustomVariablePCT = CustomVariablePCT.replace("%", "");
    }

    //Loader

    $.ajax({
      type: "POST",
      url: drupalSettings.path.baseUrl + "spark/request" + '?token=' + token,
      data: JSON.stringify(sparkObject),
      async: false, // make ajax request synchronous,
      complete: function (response) {
        if (response.status == 200 && response.responseJSON !== "undefined" && response.responseJSON !== null) {
          updateData(response.responseJSON);
          let elements = document.querySelectorAll('.chart-hover');
          let dynamicArray = getData(elements);
          for (let key in dynamicArray) {
            resetChart(dynamicArray[key].chartContainerRenderId, dynamicArray[key].subTitle, dynamicArray[key].data);
          }
        }
        else if (response.status == 403 && response.responseJSON !== "undefined" && response.responseJSON !== null) {
          $(".ajax-error").html(response.responseJSON.error);
        }
        else if (response.status == 400 && response.responseJSON !== "undefined" && response.responseJSON !== null) {
          $(".ajax-error").html(response.responseJSON.error);
        }
        else {
          $(".ajax-error").html(response.responseText);
        }

        if (response.responseJSON !== "undefined" && response.responseJSON !== null) {
          updateToken = response.responseJSON.csrfToken;
        }
      }
    });

    return updateToken;
  }

  //After Ajax update all the elements value
  function updateData(response) {
    $('.input_your_information_page_data').attr('data-default', response.requestedDataSpark);
    $('.input_your_information_page_data').val(response.requestedDataSpark);
    $('input:text[name=goal_base_future_deferrals]').val(response.GoalBasePCT + "%");
    $('input:text[name=goal_variable_future_deferrals]').val(response.GoalVariablePCT + "%");
    // Current Deferrals
    //For base
    //$('.currentbase').attr('data-currentnumerator', response.CurrentNumeratorBase);
    //$('.currentbase').attr('data-currentdenominatormax', response.DenominatorBaseVariable);
    //$('.currentbase').attr('data-currentnumeratortotal', response.CurrentNumeratorTotal);
    $('.currentbase').attr('data-goalnumerator', response.GoalNumeratorBase);
    $('.currentbase').attr('data-goaldenominatormax', response.DenominatorBaseVariable);
    $('.currentbase').attr('data-goalnumeratortotal', response.GoalNumeratorTotal);
    $('.currentbase').attr('data-denominatortotal', response.DenominatorTotal);
    //For variable
    //$('.currenvariable').attr('data-currentnumerator', response.CurrentNumeratorVariable);
    //$('.currenvariable').attr('data-currentdenominatormax', response.DenominatorBaseVariable);
    //$('.currenvariable').attr('data-currentnumeratortotal', response.CurrentNumeratorTotal);
    $('.currenvariable').attr('data-goalnumerator', response.GoalNumeratorVariable);
    $('.currenvariable').attr('data-goaldenominatormax', response.DenominatorBaseVariable);
    $('.currenvariable').attr('data-goalnumeratortotal', response.GoalNumeratorTotal);
    $('.currenvariable').attr('data-denominatortotal', response.DenominatorTotal);
    //For Match
    //$('.currentmatch').attr('data-currentnumerator', response.CurrentNumeratorMatch);
    //$('.currentmatch').attr('data-currentdenominatormax', response.DenominatorMatch);
    //$('.currentmatch').attr('data-currentnumeratortotal', response.CurrentNumeratorTotal);
    $('.currentmatch').attr('data-goalnumerator', response.GoalNumeratorMatch);
    $('.currentmatch').attr('data-goaldenominatormax', response.DenominatorMatch);
    $('.currentmatch').attr('data-goalnumeratortotal', response.GoalNumeratorTotal);
    $('.currentmatch').attr('data-denominatortotal', response.DenominatorTotal);
    //others
    //$('.currentnumeratorbase').html('$' + response.CurrentNumeratorBase);
    //$('.currentbasepct').html(response.CurrentBasePCT + '%');
    //$('.currentnumeratorvariable').html('$' + response.CurrentNumeratorVariable);
    //$('.currentvariablepct').html(response.CurrentVariablePCT + '%');
    //$('.currentnumeratormatch').html('$' + response.CurrentNumeratorMatch);
    //$('.currentnumeratortotal').html('$' + response.CurrentNumeratorTotal);
    //$('.currentperpaycheck').html('$' + response.CurrentPerPaycheck);
    $('.currentlevel').html(response.CurrentLevel);

    //Goal Deferrals
    //For base
    //$('.goalbase').attr('data-currentnumerator', response.CurrentNumeratorBase);
    //$('.goalbase').attr('data-currentdenominatormax', response.DenominatorBaseVariable);
    //$('.goalbase').attr('data-currentnumeratortotal', response.CurrentNumeratorTotal);
    $('.goalbase').attr('data-goalnumerator', response.GoalNumeratorBase);
    $('.goalbase').attr('data-goaldenominatormax', response.DenominatorBaseVariable);
    $('.goalbase').attr('data-goalnumeratortotal', response.GoalNumeratorTotal);
    $('.goalbase').attr('data-denominatortotal', response.DenominatorTotal);
    //For variable
    //$('.goalvariable').attr('data-currentnumerator', response.CurrentNumeratorVariable);
    //$('.goalvariable').attr('data-currentdenominatormax', response.DenominatorBaseVariable);
    //$('.goalvariable').attr('data-currentnumeratortotal', response.CurrentNumeratorTotal);
    $('.goalvariable').attr('data-goalnumerator', response.GoalNumeratorVariable);
    $('.goalvariable').attr('data-goaldenominatormax', response.DenominatorBaseVariable);
    $('.goalvariable').attr('data-goalnumeratortotal', response.GoalNumeratorTotal);
    $('.goalvariable').attr('data-denominatortotal', response.DenominatorTotal);
    //For Match
    //$('.goalmatch').attr('data-currentnumerator', response.CurrentNumeratorMatch);
    //$('.goalmatch').attr('data-currentdenominatormax', response.DenominatorMatch);
    //$('.goalmatch').attr('data-currentnumeratortotal', response.CurrentNumeratorTotal);
    $('.goalmatch').attr('data-goalnumerator', response.GoalNumeratorMatch);
    $('.goalmatch').attr('data-goaldenominatormax', response.DenominatorMatch);
    $('.goalmatch').attr('data-goalnumeratortotal', response.GoalNumeratorTotal);
    $('.goalmatch').attr('data-denominatortotal', response.DenominatorTotal);

    //others
    $('.nextlevel').html(response.NextLevel);
    $('.goalnumeratorbase').html('$' + response.GoalNumeratorBase);
    $('.goalnumeratorvariable').html('$' + response.GoalNumeratorVariable);
    $('.goalnumeratormatch').html('$' + response.GoalNumeratorMatch);
    $('.goalnumeratortotal').html('$' + response.GoalNumeratorTotal);
    $('.goalperpaycheck').html('$' + response.GoalPerPaycheck);

    //Select goal update
    $('.goal-card-chart').find('.chart-heading').html($('.select-goal').val());
  }

  // Initially draw chart
  function drawChart(chartContainerRenderId, chartSubtitleText, chartRawValue) {
    $('.goal-card-chart').find('.chart-heading').html($('.select-goal').val());
    $('input:text[name=goal_base_future_deferrals]').val($('input:text[name=goal_base_future_deferrals]').attr("data-default"));
    $('input:text[name=goal_variable_future_deferrals]').val($('input:text[name=goal_variable_future_deferrals]').attr("data-default"));

    let chartData = [];
    let chart = "";
    chartRawValue.forEach((i, item) => {
      chartData.push({
        name: chartRawValue[item][0],
        y: parseFloat(chartRawValue[item][1]),
        color: '#' + chartRawValue[item][2]
      });
    });

    //Chart
    let chartrender = {
      type: 'pie',
      plotBackgroundColor: null,
      plotBorderWidth: null,
      plotShadow: false,
      marginBottom: 0,
      margin: 0
    };

    //Chart watermark hide
    let credits = { enabled: false };

    //Chart title
    let title = {
      text: '<p class="chart-description">Hover over labels for chart details</p>',
      useHtml: true,
      align: 'center',
      verticalAlign: 'middle',
      y: 75
    };

    //Chart subtitle
    let subtitle = {
      text: chartSubtitleText,
      align: 'center',
      verticalAlign: 'middle',
      y: 30,
      style: {
        fontSize: '0.75em'
      },
    };

    //Chart tooltip hide
    let tooltip = {
      formatter: function () {
        return false;
      }
    };

    //Chart plotoptions
    let plotoption = {
      series: {
        enableMouseTracking: false
      },
      pie: {
        states: {
          hover: {
            halo: {
              opacity: 0
            },
            enabled: false
          }
        },
        allowPointSelect: true,
        dataLabels: {
          enabled: true,
          distance: -50,
          style: {
            fontWeight: 'bold',
            color: 'white'
          }
        },
        startAngle: -90,
        endAngle: 90,
        showInLegend: true,
        center: ['50%', '75%'],
        size: '110%',
      },
    };

    //Chart series
    let series = [{
      colorByPoint: false,
      data: chartData,
      size: 220,
      innerSize: '50%',
      dataLabels: {
        enabled: false
      },
      showInLegend: false
    }];

    let chatJson = {};
    chatJson.chart = chartrender;
    chatJson.series = series;
    chatJson.plotOptions = plotoption;
    chatJson.credits = credits;
    chatJson.title = title;
    chatJson.subtitle = subtitle;
    chatJson.tooltip = tooltip;

    //Chart draw
    chart = new Highcharts.Chart(chartContainerRenderId, chatJson);
  }

  ///////////Mouse enter section//////////////
  function redrawChartOnHover(e) {
    if (typeof (e.target.getAttribute('data-currentNumerator')) !== "undefined" && e.target.getAttribute('data-currentNumerator') !== null) {
      if (parseInt(e.target.getAttribute('data-currentNumerator')) <= 0) {
        return;
      }

      let chartCurrentId = e.target.getAttribute('data-currentId');
      let chartGoalId = e.target.getAttribute('data-goalId');

      let colorcode = e.target.getAttribute('data-colorcode');
      let defaultcolorcode = e.target.getAttribute('data-defaultcolorcode');

      //
      let currentNumerator = e.target.getAttribute('data-currentNumerator');
      let currentDenominatorMax = e.target.getAttribute('data-currentDenominatorMax');
      let currentNumeratorTotalMax = e.target.getAttribute('data-currentNumeratorTotalMax');

      //
      let goalNumerator = e.target.getAttribute('data-goalNumerator');
      let goalDenominatorMax = e.target.getAttribute('data-goalDenominatorMax');
      let denominatorTotal = e.target.getAttribute('data-DenominatorTotal');

      //
      redrawChart(chartCurrentId, currentNumerator, currentDenominatorMax, denominatorTotal, colorcode, defaultcolorcode);
      redrawChart(chartGoalId, goalNumerator, goalDenominatorMax, denominatorTotal, colorcode, defaultcolorcode);
    }
  }

  // Used in the  redrawChart on mouse enter
  function redrawChart(chartId, min, max, total, colorcode, defaultcolorcode) {
    let chart;
    chart = getChartObject(chartId);
    if (chart.series[0].data.length) {
      chart.series[0].setData([]);
    }

    let hoverState = calculateHoverStateData(min, max, total, colorcode, defaultcolorcode);

    hoverState.forEach((item) => {
      chart.series[0].addPoint({
        name: item.data[0][0],
        y: item.data[0][1],
        color: item.data[0][2]
      }, true);
    });

    //update sub title on hover
    let hoverTitle = '$' + min + ' of <br /> $' + max + ' max';
    chart.setTitle(null, { text: hoverTitle });
    chart.redraw(true);
  }

  // Used in the  redraw
  function calculateHoverStateData(current, outOfValue, total, colorCode, totalColorcode) {

    let outValue = outOfValue.replace(/[^0-9.]/g, '') - current.replace(/[^0-9.]/g, '');
    let totalVal = total.replace(/[^0-9.]/g, '') - outOfValue.replace(/[^0-9.]/g, '');
    return [{
      "data": [
        ['current', parseFloat(current.replace(/[^0-9.]/g, '')), '#' + colorCode]
      ]
    }, {
      "data": [
        ['max', parseFloat(outValue), '#' + colorCode + '40']
      ]
    }, {
      "data": [
        ['total', parseFloat(totalVal), '#' + totalColorcode]
      ]
    }];
  }

  ///////////Mouse out section//////////////
  //
  function redrawChartOnOut(e, dynamicArray) {
    if (typeof (e.target.getAttribute('data-currentNumerator')) !== "undefined" && e.target.getAttribute('data-currentNumerator') !== null) {
      if (parseInt(e.target.getAttribute('data-currentNumerator')) <= 0) {
        return;
      }
    }
    for (let key in dynamicArray) {
      resetChart(dynamicArray[key].chartContainerRenderId, dynamicArray[key].subTitle, dynamicArray[key].data);
    }
  }

  // Used in the  redrawChartOnOut
  function resetChart(chartContainerRenderId, chartSubtitleText, chartRawValue) {
    let chart;
    chart = getChartObject(chartContainerRenderId);
    if (chart.series[0].data.length) {
      chart.series[0].setData([]);
    }
    let chartData = [];

    chartRawValue.forEach((i, item) => {
      chart.series[0].addPoint({
        name: chartRawValue[item][0],
        y: parseFloat(chartRawValue[item][1]),
        color: '#' + chartRawValue[item][2]
      }, true);
    });

    //update sub title on hover
    chart.setTitle(null, { text: chartSubtitleText });
    chart.redraw(true);
  }

  ///Common ///

  //get the chart
  function getChartObject(chartContainerRenderId) {
    let chosenChart;
    let charts = Highcharts.charts;
    charts.forEach(function (chart, index) {
      if (chart.renderTo.id === chartContainerRenderId) {
        chosenChart = chart;
      }
    });
    return chosenChart;
  }

})(jQuery, Drupal, once, drupalSettings);

(function ($, Drupal, once) {
  Drupal.behaviors.combinedCharts = {
    attach: function (context, settings) {
      $('#combined-chart', context).each(function () {
        let sparkResponseData = drupalSettings.spark_integration.sparkResponseData;
        const jsonData = unserialize(sparkResponseData);

        const fields = {
          dzp_stock_price: jsonData.DPZ_Stock_Price,
          estimiated_lti_awards: formatNumber(jsonData.Future_LTI_Award)
        };

        for (const [key, value] of Object.entries(fields)) {
          const input = $(`input[name=${key}]`);
          if (input.val() === "null") {
            input.val(value);
          }
        }

        let flag = 1;
        // Performance data
        if ((jsonData.Performance_Title_YearM2 === '') && (jsonData.Performance_Title_YearM1 === '') && (jsonData.Performance_Title_Year0 === '') && (jsonData.Performance_Title_Year1 === '')) {
          $('.more-details > div:first-child').hide();
          flag = 0;
        } else {
          flag = 1;
          (jsonData.Performance_Title_YearM2 === '') ? $('.js-form-item-performance-1').hide() : $('.js-form-item-performance-1 > label').text(jsonData.Performance_Title_YearM2);
          (jsonData.Performance_Title_YearM1 === '') ? $('.js-form-item-performance-2').hide() : $('.js-form-item-performance-2 > label').text(jsonData.Performance_Title_YearM1);
          (jsonData.Performance_Title_Year0 === '') ? $('.js-form-item-performance-3').hide() : $('.js-form-item-performance-3 > label').text(jsonData.Performance_Title_Year0);
          (jsonData.Performance_Title_Year1 === '') ? $('.js-form-item-performance-4').hide() : $('.js-form-item-performance-4 > label').text(jsonData.Performance_Title_Year1);
        }

        // TSR Modifier data
        let position = $('.js-form-item-position.position input').val();
        if (((jsonData.TSR_Title_YearM2 === '') && (jsonData.TSR_Title_YearM1 === '') && (jsonData.TSR_Title_Year0 === '') && (jsonData.TSR_Title_Year1 === '')) || (jsonData.PSU_Granted <= 0 && jsonData.Position !== position)) {
          $('.more-details > div:last-child').hide();
          flag = 0;
        } else {
          flag = 1;
          (jsonData.TSR_Title_YearM2 === '') ? $('.js-form-item-modifier-1').hide() : $('.js-form-item-modifier-1 > label').text(jsonData.TSR_Title_YearM2);
          (jsonData.TSR_Title_YearM1 === '') ? $('.js-form-item-modifier-2').hide() : $('.js-form-item-modifier-2 > label').text(jsonData.TSR_Title_YearM1);
          (jsonData.TSR_Title_Year0 === '') ? $('.js-form-item-modifier-3').hide() : $('.js-form-item-modifier-3 > label').text(jsonData.TSR_Title_Year0);
          (jsonData.TSR_Title_Year1 === '') ? $('.js-form-item-modifier-4').hide() : $('.js-form-item-modifier-4 > label').text(jsonData.TSR_Title_Year1);
        }

        if (flag == 1 || jsonData.PSU_Granted > 0) {
          $('#edit-viewmore > p a').show();
        }

        // Extract and transform the data
        const chartData = [];
        let i = 0;
        let allZero = true;

        while (jsonData[`Future_Equity_Table[${i}][Hypothetical Future Value of Equity Vesting]`]) {
          const year = jsonData[`Future_Equity_Table[${i}][Hypothetical Future Value of Equity Vesting]`];
          const rsu = parseFloat(jsonData[`Future_Equity_Table[${i}][Restricted Stock Units (RSUs)]`]) || 0;
          const psu = parseFloat(jsonData[`Future_Equity_Table[${i}][Performance Stock Units (PSUs)]`]) || 0;
          const stockOptions = parseFloat(jsonData[`Future_Equity_Table[${i}][Stock Options]`]) || 0;

          if (rsu !== 0 || psu !== 0 || stockOptions !== 0) {
            allZero = false;
          }
          chartData.push({ year, rsu, psu, stockOptions });
          i++;
        }
        // Define formatting functions
        const formatCurrency = function (value) {
          return '$' + Highcharts.numberFormat(value, 0, '.', ',');
        };

        const pointFormatter = function () {
          return '<span style="color:' + this.color + '">\u25CF</span> ' + this.series.name + ': <b>' + formatCurrency(this.y) + '</b><br/>';
        };

        // Extract data for the chart
        const years = chartData.map(item => item.year);
        const rsuData = chartData.map(item => item.rsu);
        const psuData = chartData.map(item => item.psu);
        const stockOptionsData = chartData.map(item => item.stockOptions);

        Highcharts.chart('combined-chart', {
          chart: {
            zoomType: 'xy',
            backgroundColor: '#FAFAFA'
          },
          credits: {
            enabled: false
          },
          title: {
            text: null
          },
          accessibility: {
            enabled: true,
            description: 'This chart shows the distribution of PSUs, RSUs, and Stock Options over the years.'
          },
          xAxis: [{
            categories: years,
            crosshair: true,
            labels: {
              useHTML: true, // Enables HTML formatting
              formatter: function () {
                return `<span>|<br>${this.value}</span>`;
              },
              style: {
                textAlign: 'center', // Align the label text
                color: '#4C4C4C'
              }
            }
          }],
          yAxis: [{ // Primary yAxis
            labels: {
              formatter: function () {
                return formatCurrency(this.value); // Use the formatCurrency function
              },
              align: 'left',
              reserveSpace: true,
              style: {
                color: '#000000', // Make labels black
                fontWeight: 'bold', // Make labels bold
                textAlign: 'left' // Align text to the left
              }
            },
            title: {
              text: null // Hide the title text
            },
            tickInterval: 200000, // Increment by 200,000
          }],
          tooltip: {
            shared: true,
            formatter: function () {
              var total = 0;
              var s = '<b>' + this.x + '</b><br/>';
              $.each(this.points, function (i, point) {
                if (point.y !== 0) { // Only include points with non-zero values
                  s += '<span style="color:' + point.series.color + '">\u25CF</span> ' + point.series.name + ': ' + formatCurrency(point.y) + '<br/>';
                  total += point.y;
                }
              });
              return s + '<b>Total Value: ' + formatCurrency(total) + '</b>';
            },
            positioner: function (labelWidth, labelHeight, point) {
              var tooltipX = point.plotX + this.chart.plotLeft - labelWidth / 2;
              var tooltipY = point.plotY + this.chart.plotTop - labelHeight - 10; // Adjust the Y position to hover above the point

              // Ensure the tooltip doesn't touch the y-axis data and stays within the chart bounds
              tooltipY = Math.max(tooltipY, this.chart.plotTop);
              tooltipX = Math.max(tooltipX, this.chart.plotLeft);
              tooltipX = Math.min(tooltipX, this.chart.chartWidth - labelWidth);

              return {
                x: tooltipX,
                y: tooltipY
              };
            },
            pointFormatter: pointFormatter,
          },
          plotOptions: {
            column: {
              stacking: 'normal', // Enable stacking
              dataLabels: {
                enabled: false // Disable data labels for columns
              }
            },
            line: {
              marker: {
                enabled: false // Disable markers
              },
              lineWidth: 2, // Set the line width
              dataLabels: {
                enabled: false // Disable data labels for lines
              }
            }
          },
          legend: {
            symbolRadius: 0,
            enabled: !allZero,
            itemStyle: {
              color: '#4C4C4C',
              fontWeight: 'bold'
            },
            itemHoverStyle: {
              color: '#000000'
            }
          },
          series: [{
            name: 'PSUs',
            type: 'column',
            data: psuData,
            color: '#000000', // PSU color
            tooltip: {
              valueSuffix: ''
            },
            showInLegend: psuData.some(value => value !== 0),
            stack: 'data',
            visible: psuData.some(value => value !== 0)
          }, {
            name: 'RSUs',
            type: 'column',
            data: rsuData,
            color: '#0d648e', // RSU color
            tooltip: {
              valueSuffix: ''
            },
            showInLegend: rsuData.some(value => value !== 0),
            stack: 'data',
            visible: rsuData.some(value => value !== 0)
          }, {
            name: 'Stock Options',
            type: 'line', // Use 'line' for the line chart
            data: stockOptionsData,
            color: '#e0243b', // Stock Options color
            tooltip: {
              valueSuffix: ''
            },
            showInLegend: stockOptionsData.some(value => value !== 0),
            visible: stockOptionsData.some(value => value !== 0)
          }]
        });
      });

      $('.view-table').on('click', function (e) {
        e.preventDefault(); // Prevent default action on the .view-table element

        // Trigger the click event on the .view-table-main element
        const viewTableMain = jQuery('.view-table-test');
        if (viewTableMain.length) {
          document.querySelector('.view-table-test').click(); // Trigger the click event programmatically
        } else {
          console.warn('.view-table-test element not found.');
        }
      });

      //serialize to unserialize
      function unserialize(serializedData) {
        let urlParams = new URLSearchParams(serializedData); // get interface / iterator
        let unserializedData = {}; // prepare result object
        for (let [key, value] of urlParams) { // get pair > extract it to key/value
          unserializedData[key.replace("amp;", "")] = value;
        }
        return unserializedData;
      }
      function formatNumber(num) {
        // Remove any existing commas
        num = num.toLocaleString().replace(/[,$\s]/g, '');
        // Parse the number and format it
        let parsedNum = Math.floor(parseFloat(num));
        if (isNaN(parsedNum)) {
          return '';
        }
        return '$' + parsedNum.toLocaleString('en-US');
      }
    }
  };
  document.addEventListener("DOMContentLoaded", function () {
    const token = drupalSettings.spark_integration.csrfToken;
    const form = document.getElementById("dominos-equity-modeler");
    const inputFields = form.querySelectorAll("input[name=estimiated_lti_awards],input[name=dzp_stock_price], input[name=annual_stock_price_change], input[name=performance_1], input[name=performance_2], input[name=performance_3], input[name=performance_4], input[name=modifier_1], input[name=modifier_2], input[name=modifier_3], input[name=modifier_4], input[id=annual_stock_price_change__output], input[id=performance_1__output], input[id=performance_2__output], input[id=performance_3__output], input[id=performance_4__output], input[id=modifier_1__output], input[id=modifier_2__output], input[id=modifier_3__output], input[id=modifier_4__output]");

    inputFields.forEach(input => {
      input.addEventListener("change", function (e) {
        // When user changes dpz stock price override, reset the annual stock price change to 0.
        if (input.name == "dzp_stock_price") {
          $('input[name=annual_stock_price_change]').val(0);
          document.getElementById('edit-annual-stock-price-change').value = 0;
          document.getElementById('edit-annual-stock-price-change').style.setProperty('--progress', '0%');
          document.getElementById('annual_stock_price_change__output').value = '0%';
        }
        // When user changes annual stock price change, reset the dpz stock price override to dpz stock price today.
        if (input.name == "annual_stock_price_change" || input.id == "annual_stock_price_change__output") {
          $('input[name=dzp_stock_price]').val(drupalSettings.DPZ_Stock_Price_Today);
        }
        e.preventDefault();
        if ($('.error-message').length === 0) {
          ajaxRequest(token);
        }
      });

      input.addEventListener("keypress", function (event) {
        if (event.key === "Enter") {
          event.preventDefault();
          if ($('.error-message').length === 0) {
            ajaxRequest(token);
          }
        }
      });

      input.addEventListener("blur", function () {
        if ($('.error-message').length === 0) {
          ajaxRequest(token);
        }
      });
    });
  });

  function ajaxRequest(token) {
    const sparkObject = {
      Future_LTI_Award_Override: $('input[name=estimiated_lti_awards]').val().replace(/[,$\s]/g, ''),
      DPZ_Stock_Price_Override: $('input[name=dzp_stock_price]').val().replace(/[,$\s]/g, ''),
      Annual_Stock_Price_Change: $('input[id=annual_stock_price_change__output]').val(),
      Performance_Multiplier_YearM2: $('input[id=performance_1__output]').val(),
      Performance_Multiplier_YearM1: $('input[id=performance_2__output]').val(),
      Performance_Multiplier_Year0: $('input[id=performance_3__output]').val(),
      Performance_Multiplier_Year1: $('input[id=performance_4__output]').val(),
      Kicker_YearM2: $('input[id=modifier_1__output]').val(),
      Kicker_YearM1: $('input[id=modifier_2__output]').val(),
      Kicker_Year0: $('input[id=modifier_3__output]').val(),
      Kicker_Year1: $('input[id=modifier_4__output]').val()
    };

    let updateToken = "";

    $.ajax({
      url: `${drupalSettings.path.baseUrl}spark/request?token=${token}`, // Replace with your API endpoint
      type: 'POST',
      data: JSON.stringify(sparkObject),
      async: false,
      complete: function (response) {
        if (response.status === 200 && response.responseJSON) {
          updateToken = response.responseJSON.csrfToken;
          drupalSettings.spark_integration.sparkResponseData = response.responseJSON.sparkResponseData;
          if (response.responseJSON.Future_Equity_Table_Markup) {
            $('#Future_Equity_Table').html(response.responseJSON.Future_Equity_Table_Markup);
          }
          Drupal.attachBehaviors();
        }
      },
      error: function (error) {
        console.error('Error sending data:', error);
      }
    });

    return updateToken;
  }

  $(document).ready(function () {

    drupalSettings.DPZ_Stock_Price_Today = $('input[name=dzp_stock_price]').val()
    // Debounce function to delay execution
    function debounce(func, wait) {
      let timeout;
      return function () {
        clearTimeout(timeout);
        timeout = setTimeout(func, wait);
      };
    }

    function applyFormatterAndRedraw() {
      Highcharts.charts.forEach(function (chart) {
        if (chart) {
          if (chart.chartWidth <= 616) {
            chart.update({
              xAxis: {
                labels: {
                  formatter: function () {
                    return `<span>${this.value}</span>`;
                  },
                }
              }
            }, false); // Update without redrawing
          } else {
            chart.update({
              xAxis: {
                labels: {
                  formatter: function () {
                    return `<span>|<br>${this.value}</span>`;
                  }
                }
              }
            }, false); // Update without redrawing
          }
          chart.redraw(); // Redraw the chart after updating
        }
      });
    }

    // Apply formatter and redraw on document ready
    applyFormatterAndRedraw();

    // Add media query for mobile version
    $(window).on('resize', debounce(function () {
      applyFormatterAndRedraw();
    }, 200)).trigger('resize'); // Trigger resize to apply changes on load
  });
})(jQuery, Drupal, once);

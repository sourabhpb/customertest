(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.chartsC3 = {
    attach: function (context, settings) {
      const colors = settings.chartsC3.colors;
      const contents = new Drupal.Charts.Contents();
      once("charts-c3", ".charts-c3", context).forEach(function (element) {
        const configurations = {
          ...contents.getData(element.id),
          color: {
            pattern: Object.values(colors),
          },
          legend: {
            show: false,
          },
          tooltip: {
            format: {
              value: function (value) {
                if (isNaN(value)) {
                  return 'N/A';
                }
                return `$${parseInt(value).toLocaleString('en')}`;
              },
            },
          },
          pie: {
            label: {
              format: function (value) {
                if (isNaN(value)) {
                  return 'N/A';
                }
                return `$${value}`;
              },
            },
          },
          size: {
            height: 250,
            width: 600
          }
        };
        const {
          bindto,
          data: { columns },
        } = configurations;
        function toggle(id) {
          chart.toggle(id);
        }

        const chart = c3.generate(configurations);
        d3.select(bindto)
          .insert("div",".chart")
          .attr("class", "chart-custom-legend")
          .selectAll("span")
          .data(columns)
          .enter()
          .append("span")
          .attr("data-id", function (id) {
            return id;
          })
          .html(function (id) {
            let value = parseInt(id[1]);
            if (isNaN(value)) {
              return `${id[0]}: N/A`;
            } else {
              return `${id[0]}: $${value.toLocaleString('en')}`;
            }
          })
          .each(function (id) {
            const block = document.createElement("span");
            block.className = 'chart-custom-block';
            block.style.backgroundColor = chart.color(id[0]);
            /**
             *
             * block styles are in the styles.css file
             */
            const container = document.querySelector(`[data-id="${id}"]`);
            container.className = 'chart-custom-container'
            //container font size is added in styles.css file
            container.insertBefore(block, container.firstChild);
          })
          .on("mouseover", function(id) {
            chart.focus(id);
          })
          .on("mouseout", function(id) {
            chart.revert();
          })
          .on("click", function(id) {
            chart.toggle(id);
          });

        Array.from(document.querySelectorAll(".c3-chart-arc text")).forEach(
          (text) => (text.style.display = "none")
        );
        if (
          element.nextElementSibling &&
          element.nextElementSibling.hasAttribute('data-charts-debug-container')
        ) {
          const id = element.id;
          let config = contents.getData(id);
          element.nextElementSibling.querySelector("code").innerText =
            JSON.stringify(config, null, " ");
        }
      });
    },
  };
}) (Drupal, once);

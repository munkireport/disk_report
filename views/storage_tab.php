<div id="storage-tab"></div>

<h2><i class="fa fa-hdd-o"></i> <span data-i18n="disk_report.storage"></span></h2>

<div id="storage-plot"></div>

<script>
/*!
 * Storageplot for MunkiReport
 * requires nv.d3.js (https://github.com/novus/nvd3)
 *
 * Pie charts are deferred until the Storage tab is visible, use the same
 * donut options as other working widgets, and create SVG via createElementNS
 * (d3.append('svg') under HTML creates a non-SVG node that Safari rejects).
 */
function storageUsageParts(totalsize, freespace, purgeable, freespaceImportant) {
    var total = Math.max(0, Number(totalsize) || 0);
    var free = Math.max(0, Number(freespace) || 0);
    var important = Number(freespaceImportant);
    var hasImportant = isFinite(important) && important > 0;
    if (!hasImportant) {
        important = free + Math.max(0, Number(purgeable) || 0);
    }
    // When ImportantUsage is known, derive purgeable so bar segments fill
    var purge = hasImportant
        ? Math.max(0, important - free)
        : Math.max(0, Number(purgeable) || 0);
    var used = Math.max(0, total - important);
    if (used + purge + free > total && total > 0) {
        purge = Math.max(0, total - used - free);
    }
    if (used + purge + free > total && total > 0) {
        free = Math.max(0, total - used - purge);
    }
    return { total: total, used: used, purgeable: purge, free: free, important: important };
}

function storageUsageBarHtml(totalsize, freespace, percentage, purgeable, freespaceImportant) {
    var parts = storageUsageParts(totalsize, freespace, purgeable, freespaceImportant);
    var usedPct = parts.total ? Math.round(parts.used / parts.total * 100) : percentage;
    var purgePct = parts.total ? Math.round(parts.purgeable / parts.total * 100) : 0;
    var freePct = Math.max(0, 100 - usedPct - purgePct);
    var usedLabel = fileSize(parts.used, 1);
    var tip = i18n.t('disk_report.used') + ': ' + usedLabel
        + ' · ' + i18n.t('disk_report.purgeable') + ': ' + fileSize(parts.purgeable, 1)
        + ' · ' + i18n.t('disk_report.free') + ': ' + fileSize(parts.free, 1)
        + ' · ' + i18n.t('disk_report.available') + ': ' + fileSize(parts.important, 1);
    var html = '<div class="progress mr-disk-usage" style="margin-bottom: 0; position: relative;"'
        + ' data-toggle="tooltip" data-placement="top" data-container="body"'
        + ' title="' + tip.replace(/"/g, '&quot;') + '">'
        + '<div class="progress-bar progress-bar-danger" style="width: ' + usedPct + '%;"></div>';
    if (purgePct > 0) {
        html += '<div class="progress-bar progress-bar-warning" style="width: ' + purgePct + '%;"></div>';
    }
    html += '<div class="progress-bar progress-bar-success" style="width: ' + freePct + '%;"></div>'
        + '<div class="progress-bar-label">'
        + usedLabel + ' (' + usedPct + '%)'
        + '</div></div>';
    return html;
}

function initStorageUsageTooltips(scope) {
    $(scope).find('[data-toggle="tooltip"]').tooltip({
        placement: 'top',
        container: 'body'
    });
}

var drawStoragePlots = function(serialNumber, divid, filters) {
    filters = filters || {};

    var pendingCharts = [];
    var chartsDrawn = false;
    // Match working donut widgets (os_donut / mdm_status)
    var height = 300;
    var siFormat = d3.format('0.2s');
    var format = function(d){ return siFormat(d) + 'B'; };

    function isStorageTabActive() {
        var $tab = $('.tab-content > .tab-pane#storage-tab');
        if (!$tab.length) {
            $tab = $('#storage-tab').first();
        }
        return $tab.hasClass('active') && $tab.is(':visible');
    }

    function renderPieChart(conf) {
        // Same pattern as working pie widgets: showLabels(false) + pie.donut(true).
        // labelsOutside/labelType crash nvd3 here (style.setProperty on undefined).
        var colorMap = conf.colorMap || {};
        nv.addGraph(function() {
            var chart = nv.models.pieChart()
                .x(function(d) { return d.key; })
                .y(function(d) { return d.cnt; })
                .showLabels(false)
                .valueFormat(format)
                .showLegend(true)
                .color(function(d) {
                    var key = (d && d.data && d.data.key) || (d && d.key);
                    return colorMap[key] || '#999999';
                });

            chart.title(format(conf.totalsize));
            chart.pie.donut(true);

            d3.select('#' + conf.id)
                .datum(conf.fill)
                .transition().duration(1200)
                .call(chart);

            return chart;
        });
    }

    function flushPendingCharts() {
        if (chartsDrawn || !pendingCharts.length || !isStorageTabActive()) {
            return;
        }
        chartsDrawn = true;
        $.each(pendingCharts, function(i, conf) {
            renderPieChart(conf);
        });
        pendingCharts = [];
    }

    // Get storage data
    var url = appUrl + '/module/disk_report/get_data/' + serialNumber;
    d3.json(url, function(err, data){
        if (!data || data.length === 0) {
            $('#' + divid).append('<div class="alert alert-info">' + i18n.t('no_data') + '</div>');
            return;
        }

        $.each(data, function(index, obj){

            var id = 'storage-plot-' + index;
            var row = d3.select('#' + divid)
                .append('div')
                .attr('class', 'row');

            d3.select('#' + divid).append('hr');

            var info = row.append('div')
                            .attr('class', 'col-sm-6');

            info.append('h4')
                .text(obj.volumename + ' - ' + fileSize(obj.totalsize, 1));

            var table = info.append('table')
                            .attr('class', 'table table-striped')
                            .append('tbody');

            var escapeHtml = function(value) {
                return $('<div/>').text(value == null ? '' : String(value)).html();
            };
            var detailRowHtml = function(d) {
                var key = escapeHtml(d.key);
                var val = d.html ? d.val : escapeHtml(d.val);
                var tip = d.tip ? String(d.tip).replace(/"/g, '&quot;') : '';
                var th = tip
                    ? '<th><span data-toggle="tooltip" data-placement="top" data-container="body" title="'
                        + tip + '">' + key + '</span></th>'
                    : '<th>' + key + '</th>';
                return th + '<td>' + val + '</td>';
            };

            // get encryption string (i18n labels only — safe HTML)
            var encrypted = obj.encrypted == 1 ?
                '<span class="label label-success">' + escapeHtml(i18n.t('disk_report.encrypted')) + '</span>' :
                '<span class="label label-danger">' + escapeHtml(i18n.t('disk_report.not_encrypted')) + '</span>';
            if (obj.encrypted == -1) {
                encrypted = '<span class="label label-default">' + escapeHtml(i18n.t('unknown')) + '</span>';
            }

            // Format smart status with appropriate label
            var smartStatusLabel = '';
            if (obj.smartstatus === 'Verified') {
                smartStatusLabel = '<span class="label label-success">Verified</span>';
            } else if (obj.smartstatus === 'Failing') {
                smartStatusLabel = '<span class="label label-danger">Failing</span>';
            } else {
                smartStatusLabel = '<span class="label label-default">' + escapeHtml(obj.smartstatus) + '</span>';
            }

            var parts = storageUsageParts(
                obj.totalsize, obj.freespace, obj.purgeable, obj.freespace_important);
            var freePct = parts.total ? Math.round(parts.free / parts.total * 100) : (100 - obj.percentage);
            var availablePct = parts.total ? Math.round(parts.important / parts.total * 100) : freePct;
            var hasImportant = obj.freespace_important != null && obj.freespace_important !== '';

            var props = [
                {
                    key: i18n.t('disk_report.mountpoint'),
                    val: obj.mountpoint
                },
                {
                    key: i18n.t('disk_report.media_type'),
                    val: obj.media_type ? String(obj.media_type).toUpperCase() : ''
                },
                {
                    key: i18n.t('disk_report.used'),
                    val: storageUsageBarHtml(
                        obj.totalsize, obj.freespace, obj.percentage,
                        obj.purgeable, obj.freespace_important),
                    html: true
                },
                {
                    key: i18n.t('disk_report.free'),
                    val: fileSize(parts.free, 1) + ' (' + freePct + '%)',
                    tip: i18n.t('disk_report.free_tooltip')
                }
            ];
            if (hasImportant) {
                props.push(
                    {
                        key: i18n.t('disk_report.purgeable'),
                        val: fileSize(parts.purgeable, 1),
                        tip: i18n.t('disk_report.purgeable_tooltip')
                    },
                    {
                        key: i18n.t('disk_report.available'),
                        val: fileSize(parts.important, 1) + ' (' + availablePct + '%)',
                        tip: i18n.t('disk_report.available_tooltip')
                    }
                );
            }
            props = props.concat([
                {
                    key: i18n.t('disk_report.volume_type'),
                    val: obj.volumetype ? String(obj.volumetype).toUpperCase() : ''
                },
                {
                    key: i18n.t('disk_report.smartstatus'),
                    val: smartStatusLabel,
                    html: true
                },{
                    key: i18n.t('disk_report.bus_protocol'),
                    val: obj.busprotocol
                },{
                    key: i18n.t('disk_report.type'),
                    val: obj.internal == 1 ? i18n.t('disk_report.internal') : i18n.t('disk_report.external')
                },
                {
                    key: i18n.t('disk_report.encryption_status'),
                    val: encrypted,
                    html: true
                }
            ]);

            // Populate detail widget with stats from /
            if (obj.mountpoint == '/') {
                var bootprops = [
                    {
                        key: i18n.t('disk_report.size'),
                        val: fileSize(obj.totalsize, 1)
                    },
                    {
                        key: i18n.t('disk_report.used'),
                        val: storageUsageBarHtml(
                            obj.totalsize, obj.freespace, obj.percentage,
                            obj.purgeable, obj.freespace_important),
                        html: true
                    },
                    {
                        key: i18n.t('disk_report.free'),
                        val: fileSize(parts.free, 1),
                        tip: i18n.t('disk_report.free_tooltip')
                    }
                ];
                if (hasImportant) {
                    bootprops.push(
                        {
                            key: i18n.t('disk_report.purgeable'),
                            val: fileSize(parts.purgeable, 1),
                            tip: i18n.t('disk_report.purgeable_tooltip')
                        },
                        {
                            key: i18n.t('disk_report.available'),
                            val: fileSize(parts.important, 1),
                            tip: i18n.t('disk_report.available_tooltip')
                        }
                    );
                }
                bootprops = bootprops.concat([
                    {
                        key: i18n.t('disk_report.smartstatus'),
                        val: smartStatusLabel,
                        html: true
                    },
                    {
                        key: i18n.t('disk_report.encryption_status'),
                        val: encrypted,
                        html: true
                    }
                ]);
                d3.select('#disk_report_detail')
                    .append('tbody')
                    .selectAll('tr')
                    .data(bootprops)
                    .enter().append('tr')
                    .html(detailRowHtml);

                initStorageUsageTooltips('#disk_report_detail');
            }

            table.selectAll('tr')
                .data(props)
                .enter().append('tr')
                .html(detailRowHtml);

            var fill = [
                {
                    key: i18n.t('disk_report.used'),
                    cnt: parts.used
                },
                {
                    key: i18n.t('disk_report.purgeable'),
                    cnt: parts.purgeable
                },
                {
                    key: i18n.t('disk_report.free'),
                    cnt: parts.free
                }
            ].filter(function(d) { return d.cnt > 0; });

            if (!fill.length) {
                return;
            }

            // Must use the real SVG namespace. d3.append('svg') under an HTML div
            // creates a non-SVG node; Safari then throws on style.setProperty.
            var chartHost = row.append('div')
                .attr('class', 'col-sm-4 text-center');
            var svgNode = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svgNode.setAttribute('id', id);
            svgNode.setAttribute('width', '100%');
            svgNode.setAttribute('height', String(height));
            svgNode.style.width = '100%';
            svgNode.style.height = height + 'px';
            chartHost.node().appendChild(svgNode);

            var colorMap = {};
            colorMap[i18n.t('disk_report.used')] = '#d9534f';
            colorMap[i18n.t('disk_report.purgeable')] = '#f0ad4e';
            colorMap[i18n.t('disk_report.free')] = '#5cb85c';

            var chartConf = {
                id: id,
                totalsize: obj.totalsize,
                fill: fill,
                colorMap: colorMap
            };

            // Defer nvd3 until the Storage tab is measurable
            if (isStorageTabActive()) {
                chartsDrawn = true;
                renderPieChart(chartConf);
            } else {
                pendingCharts.push(chartConf);
            }
        });

        initStorageUsageTooltips('#' + divid);
    });

    $(document)
        .off('shown.bs.tab.storageCharts')
        .on('shown.bs.tab.storageCharts', 'a[data-toggle="tab"]', function() {
            var target = $(this).attr('href') || $(this).data('target');
            if (target !== '#storage-tab') {
                return;
            }
            requestAnimationFrame(function() {
                flushPendingCharts();
            });
        });
};

$(document).on('appReady', function(e, lang) {
    // Get storage data
    var url = appUrl + '/module/disk_report/get_data/' + serialNumber;
    d3.json(url, function(err, data){
        if (err || !data || data.length === 0) {
            // Network/parse error → ?; empty data → --.
            $('#storage-cnt')
                .removeClass('alert-success alert-warning alert-danger alert-info');
            if (err) {
                $('#storage-cnt').text('?').addClass('alert-warning').css('display', '');
            } else {
                $('#storage-cnt').text('--').addClass('alert-info').css('display', '');
            }
            return;
        }

        // Root volume used % — match bar (ImportantUsage) when available
        var rootVolume = data.find(function(vol) { return vol.mountpoint === '/'; });
        if (rootVolume) {
            var parts = storageUsageParts(
                rootVolume.totalsize, rootVolume.freespace,
                rootVolume.purgeable, rootVolume.freespace_important);
            var usedPct = parts.total
                ? Math.round(parts.used / parts.total * 100)
                : rootVolume.percentage;
            var storageClass = usedPct >= 95 ? 'alert-danger' : (usedPct >= 85 ? 'alert-warning' : 'alert-info');
            // Show free size (e.g. "238 GB"); color from used %.
            var freeLabel = (typeof fileSize === 'function')
                ? fileSize(parts.free, 0)
                : (Math.round(parts.free / 1e9) + ' GB');
            $('#storage-cnt').text(freeLabel || '--')
                .removeClass('alert-success alert-warning alert-danger alert-info')
                .addClass(storageClass)
                .css('display', '');
        } else {
            $('#storage-cnt').text('--')
                .removeClass('alert-success alert-warning alert-danger alert-info')
                .addClass('alert-info')
                .css('display', '');
        }

        drawStoragePlots(serialNumber, 'storage-plot');
    });
});
</script>

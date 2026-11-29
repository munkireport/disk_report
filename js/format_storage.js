// Formatters
var formatVolumeType = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        volumeType = col.text();
        volumeType = volumeType == 'bootcamp' ? i18n.t('disk_report.bootcamp') :
        (volumeType === 'fusion' ? i18n.t('disk_report.Fusion') : volumeType)
    col.text(volumeType)
}

var smartStatus = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
    smartstatus = col.text();
    smartstatus = smartstatus == 'Failing' ? '<span class="label label-danger">'+i18n.t('failing')+'</span>' : (smartstatus)
    col.html(smartstatus)
}

var encryptionStatus = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
    encryptionstatus = col.text();
    
    if (encryptionstatus === '1') {
        col.html('<span class="label label-success">'+i18n.t('disk_report.encrypted')+'</span>');
    } else if (encryptionstatus === '0') {
        col.html('<span class="label label-danger">'+i18n.t('disk_report.not_encrypted')+'</span>');
    } else if (encryptionstatus === '-1') {
        col.html('<span class="label label-default">'+i18n.t('unknown')+'</span>');
    } else {
        col.text('');
    }
}

// createdRow runs before the TR is attached, so $(row).closest('table') is empty.
// Resolve colnames from the listing thead (cached) instead.
var diskListingColMap = null;
var diskListingColIndex = function(colname) {
    if (!diskListingColMap) {
        diskListingColMap = {};
        $('.table thead th').each(function(i) {
            var name = $(this).attr('data-colname');
            if (name) {
                diskListingColMap[name] = i;
            }
        });
    }
    return Object.prototype.hasOwnProperty.call(diskListingColMap, colname)
        ? diskListingColMap[colname]
        : -1;
};

var diskListingCellInt = function(row, colname) {
    var idx = diskListingColIndex(colname);
    if (idx < 0) {
        return NaN;
    }
    return parseInt($('td:eq(' + idx + ')', row).text(), 10);
};

var diskUsageParts = function(totalsize, freespace, purgeable, freespaceImportant) {
    var total = Math.max(0, Number(totalsize) || 0);
    var free = Math.max(0, Number(freespace) || 0);
    var important = Number(freespaceImportant);
    var hasImportant = isFinite(important) && important > 0;
    if (!hasImportant) {
        important = free + Math.max(0, Number(purgeable) || 0);
    }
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
};

var formatUsageBar = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        percentage = parseInt(col.text(), 10);

    // Resolve by data-colname so YAML column order can change safely
    var freeSpace = diskListingCellInt(row, 'diskreport.freespace');
    var purgeable = diskListingCellInt(row, 'diskreport.purgeable');
    var important = diskListingCellInt(row, 'diskreport.freespace_important');
    var totalSize = diskListingCellInt(row, 'diskreport.totalsize');
    if (!isFinite(freeSpace)) { freeSpace = 0; }
    if (!isFinite(purgeable)) { purgeable = 0; }
    if (!isFinite(totalSize)) { totalSize = 0; }

    var parts = diskUsageParts(totalSize, freeSpace, purgeable, important);
    var usedPct = parts.total ? Math.round(parts.used / parts.total * 100) : percentage;
    var purgePct = parts.total ? Math.round(parts.purgeable / parts.total * 100) : 0;
    var freePct = Math.max(0, 100 - usedPct - purgePct);

    var tip = i18n.t('disk_report.used') + ': ' + fileSize(parts.used, 1)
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
        + '<div class="progress-bar-label">' + fileSize(parts.used, 1) + '</div>'
        + '</div>';
    col.html(html);
    col.find('[data-toggle="tooltip"]').tooltip({
        placement: 'top',
        container: 'body'
    });
}

// Filters
var freeSpaceFilter = function(colNumber, d){
    
    // Look for 'between' statement todo: make generic
    if(d.search.value.match(/^\d+GB freespace \d+GB$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = d.search.value.replace(/(\d+GB) freespace (\d+GB)/, function(m, from, to){return ' BETWEEN ' + humansizeToBytes(from) + ' AND ' + humansizeToBytes(to)});
        // Clear global search
        d.search.value = '';
    }

    // Look for a bigger/smaller/equal statement
    if(d.search.value.match(/^freespace [<>=] \d+GB$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = d.search.value.replace(/.*([<>=] )(\d+GB)$/, function(m, o, content){return o + humansizeToBytes(content)});
        // Clear global search
        d.search.value = '';
    }
}

// Filter for encryption status
var encryptionStatusFilter = function(colNumber, d){
    // Check for encryption status keywords in search
    if(d.search.value.match(/^(encrypted|not encrypted|unknown encryption)$/i))
    {
        var searchValue = d.search.value.toLowerCase();
        var filterValue = '';
        
        if(searchValue === 'encrypted') {
            filterValue = '1';
        } else if(searchValue === 'not encrypted') {
            filterValue = '0';
        } else if(searchValue === 'unknown encryption') {
            filterValue = '-1';
        }
        
        // Tablequery column search uses = / LIKE; ^…$ anchors are literal, not regex.
        d.columns[colNumber].search.value = filterValue;
        d.search.value = '';
    }
}

// Filter for SMART status (phrase must stay whole — multi-term OR would split "not supported")
var smartStatusFilter = function(colNumber, d){
    if(d.search.value.match(/^(failing|verified|not supported)$/i))
    {
        var searchValue = d.search.value.toLowerCase();
        var filterValue = '';

        if(searchValue === 'failing') {
            filterValue = 'Failing';
        } else if(searchValue === 'verified') {
            filterValue = 'Verified';
        } else if(searchValue === 'not supported') {
            filterValue = 'Not Supported';
        }

        // Exact = match (see encryptionStatusFilter); do not send ^…$ anchors.
        d.columns[colNumber].search.value = filterValue;
        d.search.value = '';
    }
}

// Toggle left of search: system volume only (mountpoint = /)
var DISK_SYSTEM_VOLUME_KEY = 'disk_system_volume';

var systemVolumeFilter = function(colNumber, d){
    if ($('#disk-system-volume').hasClass('active')) {
        d.columns[colNumber].search.value = '/';
    }
}

var installDiskSystemVolumeFilter = function() {
    var $filterHost = $('.dataTables_filter');
    if (!$filterHost.length || $('#disk-system-volume').length) {
        return;
    }
    // Listing-only filter chrome: btn-group-sm + btn-default; .active when on.

    var labelText = i18n.t('disk_report.system_volume');
    var tipText = i18n.t('disk_report.system_volume_tooltip');
    var savedOn = localStorage.getItem(DISK_SYSTEM_VOLUME_KEY) === 'true';

    // Flex row with search field; flex-start so tops match the input (not the
    // taller clear-button addon). Keep Bootstrap input-group intact.
    $filterHost.css({
        display: 'flex',
        alignItems: 'flex-start',
        justifyContent: 'flex-end',
        flexWrap: 'nowrap',
        gap: '8px'
    });
    $filterHost.find('label.input-group').css({ marginBottom: 0 });

    var $group = $(
        '<div class="btn-group btn-group-sm" role="group" ' +
        'aria-label="' + $('<div>').text(labelText).html() + '"></div>'
    );
    var $btn = $('<a href="#" id="disk-system-volume" class="btn btn-default btn-sm"></a>')
        .attr('title', tipText)
        .attr('data-toggle', 'tooltip')
        .attr('data-placement', 'top')
        .text(labelText);

    if (savedOn) {
        $btn.removeClass('btn-default').addClass('active btn-primary');
    }

    $group.append($btn);
    $filterHost.prepend($group);
    $btn.tooltip({
        placement: 'top',
        container: 'body'
    });

    $btn.on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $el = $(this);
        var on = !$el.hasClass('active');
        $el.toggleClass('active btn-primary', on)
            .toggleClass('btn-default', !on)
            .blur();
        localStorage.setItem(DISK_SYSTEM_VOLUME_KEY, on ? 'true' : 'false');
        var table = $('.table').DataTable();
        if (table) {
            table.draw();
        }
    });

    // Re-apply after restore (first ajax may already have run without the filter)
    if (savedOn) {
        var table = $('.table').DataTable();
        if (table) {
            table.draw();
        }
    }
};

// After DataTable (and client_list initComplete search chrome) is ready
$(document).on('init.dt', function() {
    // initComplete in client_list.js customizes .dataTables_filter; wait one tick
    setTimeout(installDiskSystemVolumeFilter, 0);
});

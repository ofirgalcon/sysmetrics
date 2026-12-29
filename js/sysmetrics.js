// Sysmetrics listing formatters + report-widget drill-down filters.
// Thresholds mirror the CASE buckets in sysmetrics_controller.php — keep in sync.
var SYS_THRESHOLDS = {
    cpu: {high: 40, medium: 25},
    gpu: {high: 50, medium: 30},
    load: {high: 2, medium: 1},
    mem_pressure: {high: 80, medium: 65},
    swap: {high: 25, medium: 10},
    coverage_seconds: 172800
};

function sysmetricsCell(colNumber, row) {
    return $('td:eq(' + colNumber + ')', row);
}

function sysmetricsValue(colNumber, row) {
    var value = sysmetricsCell(colNumber, row).text().trim();
    return (value === '' || value === 'null') ? null : value;
}

var formatSysmetricsPercent = function(colNumber, row) {
    var value = sysmetricsValue(colNumber, row);
    var col = sysmetricsCell(colNumber, row);
    if (value === null || !isFinite(Number(value))) {
        col.text('');
        return;
    }
    col.text(Math.round(Number(value)) + '%');
};

var formatSysmetricsCpu = function(colNumber, row) {
    var value = sysmetricsValue(colNumber, row);
    var col = sysmetricsCell(colNumber, row);
    if (value === null || !isFinite(Number(value))) {
        col.text('');
        return;
    }
    col.text(Number(value).toFixed(1) + '%');
};

var formatSysmetricsLoad = function(colNumber, row) {
    var value = sysmetricsValue(colNumber, row);
    var col = sysmetricsCell(colNumber, row);
    if (value === null || !isFinite(Number(value))) {
        col.text('');
        return;
    }
    col.text(Number(value).toFixed(2));
};

var formatSysmetricsMb = function(colNumber, row) {
    var value = sysmetricsValue(colNumber, row);
    var col = sysmetricsCell(colNumber, row);
    if (value === null || !isFinite(Number(value))) {
        col.text('');
        return;
    }
    if (typeof fileSize === 'function') {
        col.text(fileSize(Math.abs(Number(value) * 1048576) || 0, 1));
    } else {
        col.text(Math.round(Number(value)) + ' MB');
    }
};

var formatSysmetricsWatts = function(colNumber, row) {
    var value = sysmetricsValue(colNumber, row);
    var col = sysmetricsCell(colNumber, row);
    if (value === null || !isFinite(Number(value))) {
        col.text('');
        return;
    }
    col.text((Math.round(Number(value) * 10) / 10) + ' W');
};

var formatSysmetricsThermal = function(colNumber, row) {
    var col = sysmetricsCell(colNumber, row);
    var level = sysmetricsValue(colNumber, row);
    if (level === null) {
        col.text('');
        return;
    }
    var classes = {
        Sleeping: 'danger',
        Trapping: 'danger',
        Heavy: 'warning',
        Moderate: 'info',
        Nominal: 'success'
    };
    var key = 'sysmetrics.thermal_' + level.toLowerCase();
    var label = i18n.t(key);
    if (label === key) {
        label = level;
    }
    col.html('<span class="label label-' + (classes[level] || 'default') + '">'
        + $('<div>').text(label).html() + '</span>');
};

var formatSysmetricsTopProc = function(colNumber, row) {
    // Rewrite as text: never let a client-supplied process name reach innerHTML.
    var value = sysmetricsValue(colNumber, row);
    sysmetricsCell(colNumber, row).text(value === null ? '' : value);
};

// Listing filters for report-widget drill-downs. Boundaries must match
// the controller CASE buckets (SYS_THRESHOLDS above).
function sysmetricsRangeFilter(colNumber, d, prefix, high, medium, fullname) {
    if (d.search.value === prefix + '_high') {
        d.columns[colNumber].search.value = '>= ' + high;
        d.search.value = '';
    } else if (d.search.value === prefix + '_medium') {
        d.columns[colNumber].search.value = '>= ' + medium + ' AND ' + fullname + ' < ' + high;
        d.search.value = '';
    } else if (d.search.value === prefix + '_low') {
        d.columns[colNumber].search.value = '< ' + medium;
        d.search.value = '';
    } else if (d.search.value === prefix + '_unknown') {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

var sysmetrics_cpu_filter = function(colNumber, d) {
    sysmetricsRangeFilter(colNumber, d, 'sysmetrics_cpu',
        SYS_THRESHOLDS.cpu.high, SYS_THRESHOLDS.cpu.medium, 'sysmetrics_summary.avg_cpu');
};

var sysmetrics_gpu_filter = function(colNumber, d) {
    sysmetricsRangeFilter(colNumber, d, 'sysmetrics_gpu',
        SYS_THRESHOLDS.gpu.high, SYS_THRESHOLDS.gpu.medium, 'sysmetrics_summary.avg_gpu');
};

var sysmetrics_load_filter = function(colNumber, d) {
    sysmetricsRangeFilter(colNumber, d, 'sysmetrics_load',
        SYS_THRESHOLDS.load.high, SYS_THRESHOLDS.load.medium, 'sysmetrics_summary.load_per_core_avg');
};

var sysmetrics_mem_pressure_filter = function(colNumber, d) {
    sysmetricsRangeFilter(colNumber, d, 'sysmetrics_mem_pressure',
        SYS_THRESHOLDS.mem_pressure.high, SYS_THRESHOLDS.mem_pressure.medium, 'sysmetrics_summary.avg_mem_pressure');
};

var sysmetrics_swap_filter = function(colNumber, d) {
    sysmetricsRangeFilter(colNumber, d, 'sysmetrics_swap',
        SYS_THRESHOLDS.swap.high, SYS_THRESHOLDS.swap.medium, 'sysmetrics_summary.swap_pct_avg');
};

var sysmetrics_thermal_filter = function(colNumber, d) {
    if (d.search.value === 'sysmetrics_thermal_unknown') {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    } else if (['Sleeping', 'Trapping', 'Heavy', 'Moderate', 'Nominal'].indexOf(d.search.value) !== -1) {
        d.columns[colNumber].search.value = d.search.value;
        d.search.value = '';
    }
};

var sysmetrics_latest_ts_filter = function(colNumber, d) {
    var cutoff = Math.floor(Date.now() / 1000) - SYS_THRESHOLDS.coverage_seconds;
    if (d.search.value === 'sysmetrics_coverage_reporting') {
        d.columns[colNumber].search.value = '>= ' + cutoff;
        d.search.value = '';
    } else if (d.search.value === 'sysmetrics_coverage_stale') {
        // Second clause must repeat the column (Tablequery prefixes only the first).
        d.columns[colNumber].search.value = '>= 0 AND sysmetrics_summary.latest_ts < ' + cutoff;
        d.search.value = '';
    } else if (d.search.value === 'sysmetrics_coverage_none') {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
};

var sysmetrics_top_proc_filter = function(colNumber, d) {
    // Scrollbox sends phrase-quoted labels (quote_search). Strip the quotes
    // and escape LIKE wildcards so %/_ in names match literally.
    if (/^".+"$/.test(d.search.value)) {
        var name = d.search.value.slice(1, -1);
        d.columns[colNumber].search.value = name
            .replace(/\\/g, '\\\\')
            .replace(/%/g, '\\%')
            .replace(/_/g, '\\_');
        d.search.value = '';
    }
};

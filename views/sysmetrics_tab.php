<style>
#sysmetrics-chart {
    width: 100%;
    /* Default tall-screen height; fitChartHeight() shrinks to keep procs in view */
    height: 400px;
}
#sysmetrics-chart .nv-axis .tick line {
    stroke-opacity: 0.5;
}
#sysmetrics-chart .nv-group .nv-line {
    stroke-width: 2px;
}
#sysmetrics-latest {
    float: right; /* themes without flex panel-title */
    margin-left: auto; 
    flex-shrink: 0;
    font-size: 11px;
    font-weight: normal;
    opacity: 0.7;
    line-height: 1.4;
}
#sysmetrics-graph.panel-body {
    padding-top: 12px;
    padding-bottom: 12px;
}
#sysmetrics-summary {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 6px 8px;
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px solid rgba(127, 127, 127, 0.2);
    font-size: 12px;
    line-height: 1.3;
}
#sysmetrics-summary .sysmetrics-stat {
    display: inline-flex;
    align-items: baseline;
    gap: 5px;
    padding: 3px 8px 3px 7px;
    border-radius: 999px;
    background: rgba(127, 127, 127, 0.1);
    white-space: nowrap;
}
#sysmetrics-summary .sysmetrics-stat-swatch {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex: 0 0 auto;
    position: relative;
    top: -1px;
}
#sysmetrics-summary .sysmetrics-stat-name {
    font-weight: 600;
}
#sysmetrics-summary .sysmetrics-stat-label {
    opacity: 0.55;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
#sysmetrics-summary .sysmetrics-stat-num {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}
#sysmetrics-summary .sysmetrics-stat-sep {
    opacity: 0.35;
    margin: 0 1px;
}
#sysmetrics-note {
    text-align: center;
    font-size: 12px;
    line-height: 1.3;
    margin: 6px 48px 0;
    white-space: pre-line;
}
#sysmetrics-procs {
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px solid rgba(127, 127, 127, 0.2);
    font-size: 12px;
    line-height: 1.3;
    display: none;
}
#sysmetrics-procs .sysmetrics-procs-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: baseline;
    gap: 6px 8px;
    margin-bottom: 6px;
}
#sysmetrics-procs .sysmetrics-procs-title {
    font-weight: 600;
}
#sysmetrics-procs .sysmetrics-procs-meta {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(127, 127, 127, 0.12);
    opacity: 0.85;
    font-size: 10px;
    letter-spacing: 0.02em;
    font-variant-numeric: tabular-nums;
}
#sysmetrics-procs .sysmetrics-procs-avg-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(93, 173, 226, 0.22);
    color: inherit;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
#sysmetrics-procs .sysmetrics-procs-cols {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
}
#sysmetrics-procs .sysmetrics-procs-col {
    flex: 0 1 360px;
    width: 100%;
    min-width: 220px;
    max-width: 420px;
    padding: 6px 8px;
    border-radius: 6px;
    background: rgba(127, 127, 127, 0.08);
}
#sysmetrics-procs .sysmetrics-procs-heading {
    display: flex;
    align-items: center;
    gap: 6px;
    opacity: 0.7;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin: 0 0 4px;
    font-weight: 600;
}
#sysmetrics-procs .sysmetrics-procs-avg-hint {
    opacity: 0.85;
    font-weight: 700;
    text-transform: none;
    letter-spacing: 0;
}
#sysmetrics-procs .sysmetrics-procs-row {
    display: grid;
    grid-template-columns: 16px minmax(0, 1fr) auto;
    align-items: center;
    gap: 6px;
    padding: 3px 0;
    font-variant-numeric: tabular-nums;
}
#sysmetrics-procs .sysmetrics-procs-row + .sysmetrics-procs-row {
    border-top: 1px solid rgba(127, 127, 127, 0.12);
}
#sysmetrics-procs .sysmetrics-procs-rank {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 9px;
    font-weight: 700;
    background: rgba(127, 127, 127, 0.18);
    opacity: 0.9;
}
#sysmetrics-procs .sysmetrics-procs-main {
    min-width: 0;
}
#sysmetrics-procs .sysmetrics-procs-name {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 600;
}
#sysmetrics-procs .sysmetrics-procs-bar {
    height: 3px;
    margin-top: 3px;
    border-radius: 999px;
    background: rgba(127, 127, 127, 0.15);
    overflow: hidden;
}
#sysmetrics-procs .sysmetrics-procs-bar > span {
    display: block;
    height: 100%;
    border-radius: 999px;
    background: #5dade2;
}
#sysmetrics-procs .sysmetrics-procs-col[data-kind="mem"] .sysmetrics-procs-bar > span {
    background: #58d68d;
}
#sysmetrics-procs .sysmetrics-procs-vals {
    text-align: right;
    white-space: nowrap;
    opacity: 0.9;
}
#sysmetrics-procs .sysmetrics-procs-cpu {
    font-weight: 600;
}
#sysmetrics-procs .sysmetrics-procs-rss {
    opacity: 0.65;
    font-size: 11px;
}
#sysmetrics-procs .sysmetrics-procs-empty {
    opacity: 0.55;
    padding: 4px 0;
}
#sysmetrics-series > .btn,
#sysmetrics-display > .btn,
#sysmetrics-range > .btn {
    box-sizing: border-box;
    width: 48px;
    padding: 5px 0;
    text-align: center;
}
#sysmetrics-series > .btn > .fa,
#sysmetrics-display > .btn > .fa {
    font-size: 1.05em;
}
</style>
<div id="lister" style="font-size: large; float: right;">
    <a href="<?php echo url('show/listing/sysmetrics/sysmetrics'); ?>" title="List">
        <i class="btn btn-default tab-btn fa fa-list-alt"></i>
    </a>
</div>
<div id="report_btn" style="font-size: large; float: right;">
    <a href="<?php echo url('show/report/sysmetrics/sysmetrics'); ?>" title="Report">
        <i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
    </a>
</div>
<div id="usage_stats_btn" style="font-size: large; float: right; display: none; margin-right: 12px;">
    <a id="sysmetrics-live" href="#usage_stats-tab" data-toggle="tab" data-i18n="[title]sysmetrics.live_snapshot">
        <i class="btn btn-default tab-btn fa fa-tachometer"></i>
    </a>
</div>
<h2><i class="fa fa-area-chart"></i> <span data-i18n="sysmetrics.title"></span></h2>

<div id="sysmetrics-msg" data-i18n="listing.loading" class="col-lg-12 text-center"></div>

<div id="sysmetrics-body" style="display: none;">
    <div class="row">
        <div class="col-md-12">
            <div class="btn-group pull-right" id="sysmetrics-range" style="margin-bottom: 8px;">
                <button type="button" class="btn btn-default btn-xs" data-range="1296000" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[title]sysmetrics.range_15d_full;sysmetrics.range_15d"></button>
                <button type="button" class="btn btn-default btn-xs" data-range="604800" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[title]sysmetrics.range_7d_full;sysmetrics.range_7d"></button>
                <button type="button" class="btn btn-default btn-xs" data-range="259200" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[title]sysmetrics.range_3d_full;sysmetrics.range_3d"></button>
                <button type="button" class="btn btn-default btn-xs" data-range="86400" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[title]sysmetrics.range_24h_full;sysmetrics.range_24h"></button>
                <button type="button" class="btn btn-primary btn-xs active" data-range="28800" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[title]sysmetrics.range_8h_full;sysmetrics.range_8h"></button>
            </div>
            <div class="btn-group pull-right" id="sysmetrics-display" style="margin: 0 8px 8px 0;">
                <button type="button" class="btn btn-primary btn-xs active" data-display="raw" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.display_raw;[title]sysmetrics.display_raw">
                    <i class="fa fa-line-chart"></i>
                </button>
                <button type="button" class="btn btn-default btn-xs" data-display="smooth" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.display_smooth;[title]sysmetrics.display_smooth">
                    <i class="fa fa-area-chart"></i>
                </button>
                <button type="button" class="btn btn-default btn-xs" data-display="stacked" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.display_stacked;[title]sysmetrics.tooltips.display">
                    <i class="fa fa-bar-chart"></i>
                </button>
            </div>
            <div class="btn-group" id="sysmetrics-series" style="margin-bottom: 8px;">
                <button type="button" class="btn btn-primary btn-xs active" data-series="cpu_gpu" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.cpu_gpu;[title]sysmetrics.cpu_gpu"><i class="fa fa-cogs"></i></button>
                <button type="button" class="btn btn-default btn-xs" data-series="user_sys" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.user_sys;[title]sysmetrics.user_sys"><i class="fa fa-user"></i></button>
                <button type="button" class="btn btn-default btn-xs" data-series="load" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.load;[title]sysmetrics.load"><i class="fa fa-tachometer"></i></button>
                <button type="button" class="btn btn-default btn-xs" data-series="pressure" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.pressure;[title]sysmetrics.pressure"><i class="fa fa-heartbeat"></i></button>
                <button type="button" class="btn btn-default btn-xs" data-series="memory" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.memory_mb;[title]sysmetrics.memory_mb"><i class="fa fa-tasks"></i></button>
                <button type="button" class="btn btn-default btn-xs" data-series="disk" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.disk;[title]sysmetrics.disk"><i class="fa fa-hdd-o"></i></button>
                <button type="button" class="btn btn-default btn-xs" data-series="network" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.network;[title]sysmetrics.network"><i class="fa fa-wifi"></i></button>
                <button type="button" class="btn btn-default btn-xs" data-series="power" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.power;[title]sysmetrics.power"><i class="fa fa-bolt"></i></button>
                <button type="button" class="btn btn-default btn-xs" data-series="thermal" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[aria-label]sysmetrics.thermal_tab;[title]sysmetrics.tooltips.thermal"><i class="fa fa-thermometer-half"></i></button>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title clearfix">
                        <i class="fa fa-line-chart" data-toggle="tooltip" data-placement="top" data-container="body" data-i18n="[title]sysmetrics.tooltips.graph"></i>
                        <span id="sysmetrics-caption" data-i18n="sysmetrics.cpu_gpu"></span>
                        <span id="sysmetrics-latest"></span>
                    </h3>
                </div>
                <div class="panel-body" id="sysmetrics-graph">
                    <svg id="sysmetrics-chart"></svg>
                    <div id="sysmetrics-summary"></div>
                    <p id="sysmetrics-note" class="text-muted" style="display: none;"></p>
                    <div id="sysmetrics-procs" data-toggle="tooltip" data-placement="top" data-container="body"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).on('appReady', function() {
    // Light colors stay as-is. dark: brighter mid-tones for Cerulean Dark.
    var groups = {
        cpu_gpu: [
            {key: 'cpu_total', sum: ['cpu_user', 'cpu_sys'], name: 'sysmetrics.cpu', color: '#f7f7f7', kind: 'percent'},
            {key: 'gpu_busy', name: 'sysmetrics.gpu', color: '#ff7f0e', dark: '#ff9f40', kind: 'percent'}
        ],
        user_sys: [
            {key: 'cpu_user', name: 'sysmetrics.cpu_user', color: '#1f77b4', dark: '#5dade2', kind: 'percent'},
            {key: 'cpu_sys', name: 'sysmetrics.cpu_sys', color: '#756bb1', dark: '#c39bd3', kind: 'percent'}
        ],
        load: [
            {key: 'load_avg', name: 'sysmetrics.load_1', color: '#e6550d', dark: '#ff7f3a', kind: 'load'},
            {key: 'load_avg_5', name: 'sysmetrics.load_5', color: '#3182bd', dark: '#5dade2', kind: 'load'},
            {key: 'load_avg_15', name: 'sysmetrics.load_15', color: '#31a354', dark: '#58d68d', kind: 'load'}
        ],
        memory: [
            {key: 'compressed_mb', name: 'sysmetrics.compressed', color: '#fd8d3c', dark: '#ffab66', kind: 'mb'},
            {key: 'swap_mb', name: 'sysmetrics.swap', color: '#e31a1c', dark: '#ff6b6b', kind: 'mb'}
        ],
        disk: [
            {key: 'disk_r_bps', name: 'sysmetrics.disk_read', color: '#d62728', dark: '#ff6b6b', kind: 'bytes'},
            {key: 'disk_w_bps', name: 'sysmetrics.disk_write', color: '#9467bd', dark: '#c39bd3', kind: 'bytes'}
        ],
        network: [
            {key: 'net_in_bps', name: 'sysmetrics.network_in', color: '#17becf', dark: '#48dbfb', kind: 'bytes'},
            {key: 'net_out_bps', name: 'sysmetrics.network_out', color: '#bcbd22', dark: '#f4d03f', kind: 'bytes'}
        ],
        power: [
            {key: 'package_watts', name: 'sysmetrics.package_watts', color: '#f7f7f7', kind: 'watts'},
            {key: 'cpu_watts', name: 'sysmetrics.cpu_watts', color: '#e6550d', dark: '#ff7f3a', kind: 'watts'},
            {key: 'gpu_watts', name: 'sysmetrics.gpu_watts', color: '#3182bd', dark: '#5dade2', kind: 'watts'},
            {key: 'ane_watts', name: 'sysmetrics.ane_watts', color: '#6a3d9a', dark: '#c39bd3', kind: 'watts'}
        ],
        pressure: [
            {key: 'mem_used_pct', name: 'sysmetrics.memory_used', color: '#2ca02c', dark: '#58d68d', kind: 'percent'},
            {key: 'mem_pressure', name: 'sysmetrics.pressure', color: '#d95f0e', dark: '#ff8c42', kind: 'percent'}
        ],
        thermal: [
            {key: 'thermal_pressure', name: 'sysmetrics.thermal', color: '#e6550d', dark: '#ff7f3a', kind: 'thermal'}
        ]
    };
    var payload = null;
    var chart = null;
    var active = 'cpu_gpu';
    var displayMode = 'raw';
    var stackable = {user_sys: true, disk: true, network: true, power: true};
    var seriesTitles = {
        cpu_gpu: 'sysmetrics.cpu_gpu',
        user_sys: 'sysmetrics.user_sys',
        load: 'sysmetrics.load',
        pressure: 'sysmetrics.pressure',
        memory: 'sysmetrics.memory_mb',
        disk: 'sysmetrics.disk',
        network: 'sysmetrics.network',
        power: 'sysmetrics.power',
        thermal: 'sysmetrics.thermal_tab'
    };
    var ranges = [28800, 86400, 259200, 604800, 1296000];
    var rangeSeconds = 28800;
    var cache = {};
    var inflight = 0;
    var drawToken = 0;
    var started = false;
    var autoWiden = true;
    var procsMode = 'range'; // range | spike
    var procsSpikeIndex = null;

    function formatBytesPerSec(value) {
        var n = Number(value);
        if (!isFinite(n)) {
            return '';
        }
        var sign = n < 0 ? '-' : '';
        n = Math.abs(n);
        if (n === 0) {
            return '0 B/s';
        }
        var units = ['B/s', 'KB/s', 'MB/s', 'GB/s', 'TB/s'];
        var i = 0;
        while (n >= 1000 && i < units.length - 1) {
            n /= 1000;
            i++;
        }
        return sign + (Math.round(n * 10) / 10) + ' ' + units[i];
    }

    function formatY(kind, value) {
        // Format bytes here (not via global fileSize): flat near-zero charts
        // get fractional/negative ticks, and older fileSize built "undefinedB/s".
        if (kind === 'bytes') {
            return formatBytesPerSec(value);
        }
        if (kind === 'watts') {
            return Number(value).toFixed(2) + ' W';
        }
        if (kind === 'load') {
            return Number(value).toFixed(2);
        }
        if (kind === 'thermal') {
            var levels = [
                i18n.t('sysmetrics.thermal_nominal'),
                i18n.t('sysmetrics.thermal_moderate'),
                i18n.t('sysmetrics.thermal_heavy'),
                i18n.t('sysmetrics.thermal_trapping'),
                i18n.t('sysmetrics.thermal_sleeping')
            ];
            var index = Math.round(Number(value));
            if (index < 0 || index >= levels.length) {
                return '';
            }
            return levels[index];
        }
        if (kind === 'mb' && typeof fileSize === 'function') {
            var label = fileSize(Math.abs(Number(value) * 1048576) || 0, 1);
            return label || '0 B';
        }
        return Math.round(value) + '%';
    }

    function seriesYMax(data) {
        var max = 0;
        var i;
        var j;
        for (i = 0; i < data.length; i++) {
            var values = data[i].values || [];
            for (j = 0; j < values.length; j++) {
                var y = values[j].y;
                if (y !== null && y !== undefined && isFinite(y) && y > max) {
                    max = y;
                }
            }
        }
        return max;
    }

    // Stacked total per index (nulls count as 0) for the y-domain.
    function stackedYMax(data) {
        var max = 0;
        var i;
        var j;
        var count = 0;
        for (i = 0; i < data.length; i++) {
            count = Math.max(count, (data[i].values || []).length);
        }
        for (j = 0; j < count; j++) {
            var sum = 0;
            for (i = 0; i < data.length; i++) {
                var values = data[i].values || [];
                if (j < values.length && values[j].y !== null && values[j].y !== undefined && isFinite(values[j].y)) {
                    sum += values[j].y;
                }
            }
            if (sum > max) {
                max = sum;
            }
        }
        return max;
    }

    // Left: first sample if history is shorter than the range (fill width).
    // Right: last sample, matching the listing trailing-window anchor.
    function viewBounds() {
        var step = (payload && payload.step) ? payload.step : 300;
        var anchor = (payload && payload.latest_ts != null) ? payload.latest_ts : Date.now() / 1000;
        var to = Math.floor(anchor / step) * step;
        var from = to - rangeSeconds;
        var raw = (payload.series && payload.series.cpu_user) || [];
        if (raw.length && payload.start > from) {
            from = payload.start;
        } else if (!raw.length && payload && payload.start) {
            from = payload.start;
        }
        if (from > to) {
            from = to - step;
        }
        return {from: from, to: to};
    }

    function windowStart() {
        return viewBounds().from;
    }

    function canStack() {
        return !!stackable[active];
    }

    function downsampleForBars(data, maxBars) {
        if (!data.length || !data[0].values.length || data[0].values.length <= maxBars) {
            return data;
        }
        // floor (not ceil): one edge-pad point must not halve the bar count.
        var size = Math.max(1, Math.floor(data[0].values.length / maxBars));
        // Shared x per group (first series, group start): nvd3 stacks by x,
        // so per-series last-non-null x would desync the stack.
        var groupXs = [];
        var gi;
        for (gi = 0; gi < data[0].values.length; gi += size) {
            groupXs.push(data[0].values[gi].x);
        }
        return data.map(function(series) {
            var values = [];
            var i;
            var g = 0;
            for (i = 0; i < series.values.length; i += size, g++) {
                var sum = 0;
                var count = 0;
                var j;
                for (j = i; j < i + size && j < series.values.length; j++) {
                    if (series.values[j].y === null || series.values[j].y === undefined) {
                        continue;
                    }
                    sum += series.values[j].y;
                    count++;
                }
                // All-gap groups stay as 0 so stacked series keep index alignment.
                values.push({x: g < groupXs.length ? groupXs[g] : series.values[i].x, y: count ? sum / count : 0});
            }
            return {
                key: series.key,
                color: series.color,
                values: values,
                kind: series.kind
            };
        });
    }

    // Path interpolate alone is invisible on 5-minute samples. ~30-minute average.
    function smoothWindowPoints() {
        var step = (payload && payload.step) ? payload.step : 300;
        var points = Math.round(1800 / step);
        if (points < 3) {
            points = 3;
        }
        if (points > 11) {
            points = 11;
        }
        if (points % 2 === 0) {
            points += 1;
        }
        return points;
    }

    function smoothSeriesValues(values) {
        var window = smoothWindowPoints();
        if (values.length < 3 || window < 3) {
            return values;
        }
        var half = Math.floor(window / 2);
        var out = [];
        var i;
        var j;
        for (i = 0; i < values.length; i++) {
            if (values[i].y === null || values[i].y === undefined) {
                out.push({x: values[i].x, y: null});
                continue;
            }
            var sum = 0;
            var count = 0;
            for (j = i - half; j <= i + half; j++) {
                if (j < 0 || j >= values.length) {
                    continue;
                }
                if (values[j].y === null || values[j].y === undefined) {
                    continue;
                }
                sum += values[j].y;
                count++;
            }
            out.push({
                x: values[i].x,
                y: count ? sum / count : values[i].y
            });
        }
        return out;
    }

    function syncDisplayButtons() {
        var $stacked = $('#sysmetrics-display button[data-display="stacked"]');
        if (canStack()) {
            $stacked.prop('disabled', false).removeClass('disabled').removeAttr('aria-disabled').show();
        } else {
            // aria-disabled (not the disabled attribute) so the tooltip still fires.
            $stacked.prop('disabled', false).addClass('disabled').attr('aria-disabled', 'true');
            if (displayMode === 'stacked') {
                displayMode = 'raw';
            }
        }
        $('#sysmetrics-display button').removeClass('btn-primary active').addClass('btn-default');
        $('#sysmetrics-display button[data-display="' + displayMode + '"]')
            .removeClass('btn-default')
            .addClass('btn-primary active');
    }

    function updateCaption() {
        var key = seriesTitles[active];
        $('#sysmetrics-caption').text(key ? i18n.t(key) : '');
    }

    function seriesRaw(spec) {
        var raw = payload.series[spec.key] || [];
        if (!spec.sum) {
            return raw;
        }
        var left = payload.series[spec.sum[0]] || [];
        var right = payload.series[spec.sum[1]] || [];
        var count = Math.max(left.length, right.length);
        var combined = [];
        var j;
        for (j = 0; j < count; j++) {
            if (left[j] === null || left[j] === undefined || right[j] === null || right[j] === undefined) {
                combined.push(null);
            } else {
                combined.push(Number(left[j]) + Number(right[j]));
            }
        }
        return combined;
    }

    function windowSamples(spec) {
        var raw = seriesRaw(spec);
        var present = payload.present || [];
        var from = windowStart();
        var values = [];
        var j;
        for (j = 0; j < raw.length; j++) {
            var ts = payload.start + (j * payload.step);
            if (ts < from) {
                continue;
            }
            if (present.length && !present[j]) {
                continue;
            }
            if (raw[j] === null || raw[j] === undefined) {
                continue;
            }
            values.push(Number(raw[j]));
        }
        return values;
    }

    function mean(values) {
        var sum = 0;
        var i;
        for (i = 0; i < values.length; i++) {
            sum += values[i];
        }
        return sum / values.length;
    }

    function maxOf(values) {
        var best = values[0];
        var i;
        for (i = 1; i < values.length; i++) {
            if (values[i] > best) {
                best = values[i];
            }
        }
        return best;
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function themeLuminance() {
        var probe = $('#sysmetrics-graph');
        var bg = probe.css('background-color');
        if (!bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)') {
            bg = $('body').css('background-color');
        }
        var match = /rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/.exec(bg || '');
        if (!match) {
            return 0;
        }
        return (0.299 * Number(match[1]) + 0.587 * Number(match[2]) + 0.114 * Number(match[3])) / 255;
    }

    function themeIsDark() {
        return themeLuminance() <= 0.55;
    }

    function contrastInk() {
        return themeIsDark() ? '#f7f7f7' : '#222222';
    }

    function seriesColor(spec) {
        if (spec.key === 'cpu_total' || spec.key === 'package_watts') {
            return contrastInk();
        }
        if (themeIsDark() && spec.dark) {
            return spec.dark;
        }
        return spec.color;
    }

    function thermalStatHtml(values, color) {
        var counts = [0, 0, 0, 0, 0];
        var elevated = 0;
        var i;
        for (i = 0; i < values.length; i++) {
            var level = Math.round(values[i]);
            if (level < 0 || level > 4) {
                continue;
            }
            counts[level]++;
            if (level > 0) {
                elevated++;
            }
        }
        var mode = 0;
        for (i = 1; i < counts.length; i++) {
            if (counts[i] > counts[mode]) {
                mode = i;
            }
        }
        var modeName = formatY('thermal', mode);
        var detail = escapeHtml(modeName);
        if (elevated) {
            detail = escapeHtml(i18n.t('sysmetrics.stat_thermal_elevated', {
                mode: modeName,
                pct: Math.round((100 * elevated) / values.length)
            }));
        }
        return '' +
            '<span class="sysmetrics-stat">' +
                '<span class="sysmetrics-stat-swatch" style="background-color:' + color + ';"></span>' +
                '<span class="sysmetrics-stat-name" style="color:' + color + ';">' +
                    escapeHtml(i18n.t('sysmetrics.thermal')) +
                '</span>' +
                '<span class="sysmetrics-stat-num">' + detail + '</span>' +
            '</span>';
    }

    function seriesStatHtml(spec) {
        var values = windowSamples(spec);
        if (!values.length) {
            return '';
        }
        var color = seriesColor(spec);
        if (spec.kind === 'thermal') {
            return thermalStatHtml(values, color);
        }
        return '' +
            '<span class="sysmetrics-stat">' +
                '<span class="sysmetrics-stat-swatch" style="background-color:' + color + ';"></span>' +
                '<span class="sysmetrics-stat-name" style="color:' + color + ';">' +
                    escapeHtml(i18n.t(spec.name)) +
                '</span>' +
                '<span class="sysmetrics-stat-label">' + escapeHtml(i18n.t('sysmetrics.stat_avg')) + '</span>' +
                '<span class="sysmetrics-stat-num">' + escapeHtml(formatY(spec.kind, mean(values))) + '</span>' +
                '<span class="sysmetrics-stat-sep">·</span>' +
                '<span class="sysmetrics-stat-label">' + escapeHtml(i18n.t('sysmetrics.stat_max')) + '</span>' +
                '<span class="sysmetrics-stat-num">' + escapeHtml(formatY(spec.kind, maxOf(values))) + '</span>' +
            '</span>';
    }

    function summaryTooltipKey() {
        var keys = {
            cpu_gpu: 'sysmetrics.tooltips.stats_cpu_gpu',
            user_sys: 'sysmetrics.tooltips.stats_user_sys',
            load: 'sysmetrics.tooltips.stats_load',
            pressure: 'sysmetrics.tooltips.stats_pressure',
            memory: 'sysmetrics.tooltips.stats_memory',
            disk: 'sysmetrics.tooltips.stats_disk',
            network: 'sysmetrics.tooltips.stats_network',
            power: 'sysmetrics.tooltips.stats_power',
            thermal: 'sysmetrics.tooltips.stats_thermal'
        };
        return keys[active] || keys.cpu_gpu;
    }

    function updateSummaryTooltip() {
        var $el = $('#sysmetrics-summary');
        var text = i18n.t(summaryTooltipKey());
        // Tip must live on each chip: mouseenter does not bubble from
        // .sysmetrics-stat to the parent flex container.
        $el.find('.sysmetrics-stat').each(function() {
            var $chip = $(this);
            try {
                $chip.tooltip('destroy');
            } catch (e) { /* not yet initialized */ }
            $chip.removeAttr('data-original-title');
            if (!$el.is(':visible')) {
                $chip.removeAttr('title');
                return;
            }
            $chip.attr({
                title: text,
                'data-toggle': 'tooltip',
                'data-placement': 'top',
                'data-container': 'body'
            });
            $chip.tooltip({
                placement: 'top',
                container: 'body',
                trigger: 'hover'
            });
        });
    }

    function updateSummary() {
        if (payload && payload.latest_ts) {
            $('#sysmetrics-latest').text(
                i18n.t('sysmetrics.last_sample') + ': ' +
                moment(payload.latest_ts * 1000).format('MMM D HH:mm')
            );
        } else {
            $('#sysmetrics-latest').empty();
        }
        var html = [];
        if (payload && payload.count) {
            var group = groups[active] || [];
            var i;
            for (i = 0; i < group.length; i++) {
                var chip = seriesStatHtml(group[i]);
                if (chip) {
                    html.push(chip);
                }
            }
        }
        $('#sysmetrics-summary').html(html.join('')).toggle(html.length > 0);
        updateSummaryTooltip();
        procsMode = 'range';
        procsSpikeIndex = null;
        updateTopProcs();
    }

    function windowTopProcSamples() {
        var out = [];
        var list = (payload && payload.top_procs) ? payload.top_procs : [];
        var from = windowStart();
        var i;
        for (i = 0; i < list.length; i++) {
            var ts = payload.start + (i * payload.step);
            if (ts < from || !list[i]) {
                continue;
            }
            out.push(list[i]);
        }
        return out;
    }

    function aggregateTopProcs(samples) {
        var interval = [];
        var legacy = [];
        var i;
        for (i = 0; i < samples.length; i++) {
            if (samples[i] && samples[i].interval) {
                interval.push(samples[i]);
            } else if (samples[i]) {
                legacy.push(samples[i]);
            }
        }
        // Prefer interval (d:) math when any measured rows exist in the window.
        var use = interval.length ? interval : legacy;
        var useInterval = interval.length > 0;
        var cpuMap = {};
        var memMap = {};
        var elapsedSum = 0;
        var j;
        for (i = 0; i < use.length; i++) {
            var sample = use[i];
            var elapsed = useInterval ? (Number(sample.elapsed) || 0) : 1;
            if (useInterval) {
                if (elapsed < 1) {
                    continue;
                }
                elapsedSum += elapsed;
            }
            var cpuList = sample.c || [];
            for (j = 0; j < cpuList.length; j++) {
                var cpuItem = cpuList[j];
                if (!cpuItem || !cpuItem.n) {
                    continue;
                }
                if (!cpuMap[cpuItem.n]) {
                    cpuMap[cpuItem.n] = {sec: 0, n: 0, rss: 0};
                }
                if (useInterval) {
                    cpuMap[cpuItem.n].sec += ((Number(cpuItem.cpu) || 0) / 100) * elapsed;
                } else {
                    cpuMap[cpuItem.n].sec += Number(cpuItem.cpu) || 0;
                }
                cpuMap[cpuItem.n].n += 1;
                cpuMap[cpuItem.n].rss += Number(cpuItem.rss) || 0;
            }
            var memList = sample.m || [];
            for (j = 0; j < memList.length; j++) {
                var memItem = memList[j];
                if (!memItem || !memItem.n) {
                    continue;
                }
                if (!memMap[memItem.n]) {
                    memMap[memItem.n] = {sum: 0, cpu: 0, n: 0};
                }
                memMap[memItem.n].sum += Number(memItem.rss) || 0;
                memMap[memItem.n].cpu += Number(memItem.cpu) || 0;
                memMap[memItem.n].n += 1;
            }
        }
        var denom = useInterval ? elapsedSum : 0;
        var cpu = Object.keys(cpuMap).map(function(name) {
            var row = cpuMap[name];
            return {
                n: name,
                cpu: useInterval
                    ? (denom > 0 ? (100 * row.sec / denom) : 0)
                    : (row.n ? row.sec / row.n : 0),
                rss: row.n ? Math.round(row.rss / row.n) : 0
            };
        }).sort(function(a, b) { return b.cpu - a.cpu; }).slice(0, 3);
        var mem = Object.keys(memMap).map(function(name) {
            var row = memMap[name];
            return {
                n: name,
                cpu: row.n ? row.cpu / row.n : 0,
                rss: row.n ? Math.round(row.sum / row.n) : 0
            };
        }).sort(function(a, b) { return b.rss - a.rss; }).slice(0, 3);
        return {
            c: cpu,
            m: mem,
            samples: use.length,
            interval: useInterval,
            minutes: useInterval ? Math.round(elapsedSum / 60) : 0
        };
    }

    function formatRss(mb) {
        if (typeof fileSize === 'function') {
            return fileSize(Number(mb) * 1024 * 1024, 1);
        }
        return Math.round(Number(mb)) + ' MB';
    }

    function procsBarPct(kind, item, items) {
        var current;
        if (kind === 'cpu') {
            // One busy core ≈ 100%; do not stretch a lone 2% row to full width.
            current = Number(item.cpu);
            if (!(current > 0)) {
                return 0;
            }
            return Math.max(4, Math.min(100, Math.round(current)));
        }
        var i;
        var best = 0;
        for (i = 0; i < items.length; i++) {
            var value = Number(items[i].rss);
            if (value > best) {
                best = value;
            }
        }
        if (best <= 0) {
            return 0;
        }
        current = Number(item.rss);
        return Math.max(4, Math.min(100, Math.round((100 * current) / best)));
    }

    function procsRowsHtml(kind, items) {
        if (!items || !items.length) {
            return '<div class="sysmetrics-procs-empty">' +
                escapeHtml(i18n.t('sysmetrics.top_procs_none')) +
                '</div>';
        }
        var html = [];
        var i;
        for (i = 0; i < items.length; i++) {
            var item = items[i];
            var bar = procsBarPct(kind, item, items);
            // Primary metric for the column is bold on top; the other is secondary.
            // CPU col: CPU% then RSS. Memory col: RSS then CPU% (mirror).
            var cpuText = (item.cpu === undefined || item.cpu === null ||
                    (kind === 'mem' && Number(item.cpu) === 0))
                ? '—'
                : (Number(item.cpu).toFixed(1) + '%');
            var rssText = formatRss(item.rss);
            var vals = kind === 'mem'
                ? ('<div class="sysmetrics-procs-cpu">' + escapeHtml(rssText) + '</div>' +
                   '<div class="sysmetrics-procs-rss">' + escapeHtml(cpuText) + '</div>')
                : ('<div class="sysmetrics-procs-cpu">' + escapeHtml(cpuText) + '</div>' +
                   '<div class="sysmetrics-procs-rss">' + escapeHtml(rssText) + '</div>');
            html.push(
                '<div class="sysmetrics-procs-row">' +
                    '<span class="sysmetrics-procs-rank">' + (i + 1) + '</span>' +
                    '<div class="sysmetrics-procs-main">' +
                        '<span class="sysmetrics-procs-name" title="' + escapeHtml(item.n) + '">' +
                            escapeHtml(item.n) +
                        '</span>' +
                        '<div class="sysmetrics-procs-bar"><span style="width:' + bar + '%;"></span></div>' +
                    '</div>' +
                    '<div class="sysmetrics-procs-vals">' + vals + '</div>' +
                '</div>'
            );
        }
        return html.join('');
    }

    function sampleMinutes(overrideSeconds) {
        // Chart buckets: 5 min (8h/24h/3d) or 15 min (7d/15d). Hover may pass elapsed.
        var seconds = overrideSeconds;
        if (seconds === undefined || seconds === null || !(Number(seconds) > 0)) {
            seconds = (payload && payload.step) ? payload.step : 300;
        }
        return String(Math.max(1, Math.round(Number(seconds) / 60)));
    }

    function renderTopProcs(data, titleKey, metaText, isAverage) {
        var $el = $('#sysmetrics-procs');
        if (!data || ((!data.c || !data.c.length) && (!data.m || !data.m.length))) {
            try {
                $el.tooltip('destroy');
            } catch (e) { /* not yet initialized */ }
            $el.removeAttr('title data-original-title').hide().empty();
            return;
        }
        var tipKey = isAverage
            ? 'sysmetrics.tooltips.top_procs_range'
            : 'sysmetrics.tooltips.top_procs_interval';
        var tipMinutes = (!isAverage && data && data.elapsed)
            ? sampleMinutes(data.elapsed)
            : sampleMinutes();
        var tipText = i18n.t(tipKey, {minutes: tipMinutes});
        var avgBadge = isAverage
            ? '<span class="sysmetrics-procs-avg-badge">' +
                escapeHtml(i18n.t('sysmetrics.top_procs_avg')) +
              '</span>'
            : '';
        var meta = metaText
            ? '<span class="sysmetrics-procs-meta">' + escapeHtml(metaText) + '</span>'
            : '';
        var avgHint = isAverage
            ? ' <span class="sysmetrics-procs-avg-hint">(' +
                escapeHtml(i18n.t('sysmetrics.stat_avg')) +
              ')</span>'
            : '';
        try {
            $el.tooltip('destroy');
        } catch (e) { /* not yet initialized */ }
        $el.html(
            '<div class="sysmetrics-procs-head">' +
                '<span class="sysmetrics-procs-title">' +
                    escapeHtml(i18n.t(titleKey)) +
                '</span>' +
                avgBadge +
                meta +
            '</div>' +
            '<div class="sysmetrics-procs-cols">' +
                '<div class="sysmetrics-procs-col" data-kind="cpu">' +
                    '<div class="sysmetrics-procs-heading">' +
                        '<i class="fa fa-cogs"></i> ' +
                        escapeHtml(i18n.t('sysmetrics.top_procs_cpu')) +
                        avgHint +
                    '</div>' +
                    procsRowsHtml('cpu', (data.c || []).slice(0, 3)) +
                '</div>' +
                '<div class="sysmetrics-procs-col" data-kind="mem">' +
                    '<div class="sysmetrics-procs-heading">' +
                        '<i class="fa fa-tasks"></i> ' +
                        escapeHtml(i18n.t('sysmetrics.top_procs_mem')) +
                        avgHint +
                    '</div>' +
                    procsRowsHtml('mem', (data.m || []).slice(0, 3)) +
                '</div>' +
            '</div>'
        ).attr('title', tipText).show();
        $el.tooltip({placement: 'top', container: 'body'});
        if (fitChartHeight() && chart) {
            chart.update();
        }
    }

    function updateTopProcs() {
        if (!payload || !payload.count) {
            $('#sysmetrics-procs').hide().empty();
            if (fitChartHeight() && chart) {
                chart.update();
            }
            return;
        }
        if (procsMode === 'spike' && procsSpikeIndex !== null &&
            payload.top_procs && payload.top_procs[procsSpikeIndex]) {
            var spike = payload.top_procs[procsSpikeIndex];
            var when = moment((payload.start + (procsSpikeIndex * payload.step)) * 1000)
                .format('MMM D HH:mm');
            var spikeTitle = spike.interval
                ? 'sysmetrics.top_procs_interval'
                : 'sysmetrics.top_procs_spike';
            renderTopProcs(spike, spikeTitle, when, false);
            return;
        }
        var samples = windowTopProcSamples();
        if (!samples.length) {
            $('#sysmetrics-procs').hide().empty();
            if (fitChartHeight() && chart) {
                chart.update();
            }
            return;
        }
        var agg = aggregateTopProcs(samples);
        var metaKey = agg.interval
            ? 'sysmetrics.top_procs_minutes'
            : 'sysmetrics.top_procs_samples';
        var metaArg = agg.interval
            ? {count: String(agg.minutes)}
            : {count: String(agg.samples)};
        renderTopProcs(
            agg,
            'sysmetrics.top_procs_range',
            i18n.t(metaKey, metaArg),
            true
        );
    }

    // Shrink the chart so summary + top-procs stay inside the viewport when short.
    // Tall screens keep the original 400px height.
    var CHART_H_MAX = 400;
    var CHART_H_MIN = 160;
    var CHART_FIT_PAD = 10;
    var chartFitTimer = null;

    function belowChartReserve() {
        var total = 0;
        ['#sysmetrics-summary', '#sysmetrics-note', '#sysmetrics-procs'].forEach(function(sel) {
            var el = document.querySelector(sel);
            if (!el || getComputedStyle(el).display === 'none') {
                return;
            }
            var r = el.getBoundingClientRect();
            var cs = getComputedStyle(el);
            total += r.height +
                (parseFloat(cs.marginTop) || 0) +
                (parseFloat(cs.marginBottom) || 0);
        });
        var graph = document.getElementById('sysmetrics-graph');
        if (graph) {
            var gcs = getComputedStyle(graph);
            total += (parseFloat(gcs.paddingBottom) || 0);
        }
        // Panel border / breathing room under the body
        total += 8;
        // Before procs paint, reserve a typical footer so first layout is not oversized
        if (total < 80) {
            total = 250;
        }
        return total;
    }

    function fitChartHeight() {
        var svg = document.getElementById('sysmetrics-chart');
        if (!svg || !$(svg).is(':visible')) {
            return false;
        }
        var top = svg.getBoundingClientRect().top;
        if (top <= 0 && window.innerHeight < 100) {
            return false;
        }
        var available = window.innerHeight - top - belowChartReserve() - CHART_FIT_PAD;
        var h = Math.max(CHART_H_MIN, Math.min(CHART_H_MAX, Math.floor(available)));
        var cur = Math.round(svg.getBoundingClientRect().height);
        if (Math.abs(cur - h) < 2) {
            return false;
        }
        svg.style.height = h + 'px';
        return true;
    }

    function scheduleFitChartHeight() {
        if (chartFitTimer) {
            clearTimeout(chartFitTimer);
        }
        chartFitTimer = setTimeout(function() {
            chartFitTimer = null;
            fitChartHeight();
            // Always update: width may change even when height stays put.
            if (chart) {
                chart.update();
            }
        }, 50);
    }

    // Keep the live UIG tip in the document and drop orphans from prior charts.
    // clearNvTooltips() can detach the node nvd3 still holds; re-attach it.
    function bindUigTooltipFix() {
        if (!chart || !chart.interactiveLayer || !chart.interactiveLayer.dispatch) {
            return;
        }
        chart.interactiveLayer.dispatch.on('elementMousemove.sysmetricsTips', function() {
            var uigTip = chart.interactiveLayer.tooltip;
            if (!uigTip || !uigTip.id) {
                return;
            }
            var node = uigTip.node && uigTip.node();
            if (node && !document.contains(node)) {
                document.body.appendChild(node);
            }
            var tipId = uigTip.id();
            d3.selectAll('.nvtooltip').each(function() {
                if (this.id !== tipId) {
                    d3.select(this).remove();
                }
            });
        });
    }

    function bindTopProcsHover() {
        if (!chart || !chart.interactiveLayer || !chart.interactiveLayer.dispatch) {
            return;
        }
        bindUigTooltipFix();
        chart.interactiveLayer.dispatch.on('elementMousemove.sysmetricsTop', function(e) {
            if (!payload || !payload.top_procs || !payload.step) {
                return;
            }
            var ts = Math.round((e.pointXValue || 0) / 1000);
            var index = Math.round((ts - payload.start) / payload.step);
            if (index < 0 || index >= payload.top_procs.length) {
                if (procsMode === 'spike') {
                    procsMode = 'range';
                    procsSpikeIndex = null;
                    updateTopProcs();
                }
                return;
            }
            if (!payload.top_procs[index]) {
                if (procsMode === 'spike') {
                    procsMode = 'range';
                    procsSpikeIndex = null;
                    updateTopProcs();
                }
                return;
            }
            if (procsMode === 'spike' && procsSpikeIndex === index) {
                return;
            }
            procsMode = 'spike';
            procsSpikeIndex = index;
            updateTopProcs();
        });
        chart.interactiveLayer.dispatch.on('elementMouseout.sysmetricsTop', function() {
            if (procsMode === 'range' && procsSpikeIndex === null) {
                return;
            }
            procsMode = 'range';
            procsSpikeIndex = null;
            updateTopProcs();
        });
    }

    function seriesData(groupName) {
        var group = groups[groupName];
        var out = [];
        var from = windowStart();
        var stacking = displayMode === 'stacked' && stackable[groupName];
        var i;
        var j;
        for (i = 0; i < group.length; i++) {
            var spec = group[i];
            // Package power is the total; stacking the parts with it double-counts.
            if (stacking && spec.key === 'package_watts') {
                continue;
            }
            var values = [];
            var raw = seriesRaw(spec);
            for (j = 0; j < raw.length; j++) {
                var ts = payload.start + (j * payload.step);
                if (ts < from) {
                    continue;
                }
                // Long gaps and missing metrics arrive as null (line break).
                // Short-gap holds carry the previous value and stay continuous.
                if (raw[j] === null || raw[j] === undefined) {
                    values.push({x: ts * 1000, y: null});
                    continue;
                }
                values.push({
                    x: ts * 1000,
                    y: Number(raw[j])
                });
            }
            var plotted = values.filter(function(point) {
                return point.y !== null;
            });
            if (plotted.length === 1 && !stacking) {
                var at = values.indexOf(plotted[0]);
                values.splice(at + 1, 0, {
                    x: plotted[0].x + (payload.step * 1000),
                    y: plotted[0].y
                });
            }
            if (displayMode === 'smooth' && spec.kind !== 'thermal') {
                values = smoothSeriesValues(values);
            }
            out.push({
                key: i18n.t(spec.name),
                color: seriesColor(spec),
                values: values,
                kind: spec.kind
            });
        }
        return out;
    }

    function bindLegendAltClick(svg) {
        if (svg._sysmetricsAltHandler) {
            svg.removeEventListener('click', svg._sysmetricsAltHandler, true);
        }
        svg._sysmetricsAltHandler = function(e) {
            if (!e.altKey || !chart) {
                return;
            }
            var node = e.target;
            while (node && node !== svg) {
                if (node.classList && node.classList.contains('nv-series')) {
                    e.stopPropagation();
                    e.preventDefault();
                    var series = d3.select(node).datum();
                    var data = d3.select(svg).datum();
                    if (!series || !data) {
                        return;
                    }
                    data.forEach(function(item) {
                        item.disabled = true;
                    });
                    series.disabled = false;
                    chart.update();
                    return;
                }
                node = node.parentNode;
            }
        };
        svg.addEventListener('click', svg._sysmetricsAltHandler, true);
    }

    function draw() {
        var token = ++drawToken;
        syncDisplayButtons();
        updateCaption();
        $('#sysmetrics-chart').show();
        var stacking = displayMode === 'stacked' && canStack();
        var data = seriesData(active);
        var kind = data.length ? data[0].kind : 'percent';
        var bounds = viewBounds();
        var x0 = bounds.from * 1000;
        var x1 = bounds.to * 1000;
        if (x1 <= x0) {
            x1 = x0 + ((payload.step || 300) * 1000);
        }
        var span = x1 - x0;
        clearNvTooltips();
        d3.select('#sysmetrics-chart').selectAll('*').remove();
        nv.addGraph(function() {
            if (token !== drawToken) {
                return;
            }
            var stackMax = 0;
            if (stacking) {
                // Keep bars; UIG gives the roaming guideline + one tooltip
                // (same interaction model as the caching report line chart).
                // Pad to the line-mode edges at native step first, so ordinal
                // bars stay time-proportional after downsampling.
                var stepMs = (payload.step || 300) * 1000;
                data.forEach(function(series) {
                    if (!series.values.length) {
                        return;
                    }
                    var head = [];
                    var px;
                    for (px = series.values[0].x - stepMs; px >= x0; px -= stepMs) {
                        head.push({x: px, y: null});
                    }
                    head.reverse();
                    var tail = [];
                    var lastX = series.values[series.values.length - 1].x;
                    for (px = lastX + stepMs; px <= x1; px += stepMs) {
                        tail.push({x: px, y: null});
                    }
                    series.values = head.concat(series.values, tail);
                });
                data = downsampleForBars(data, 96);
                data.forEach(function(series) {
                    series.values.forEach(function(point) {
                        if (point.y === null || point.y === undefined) {
                            point.y = 0;
                        }
                    });
                });
                stackMax = stackedYMax(data);
                chart = nv.models.multiBarChart()
                    .stacked(true)
                    .showControls(false)
                    .reduceXTicks(true)
                    .groupSpacing(0.08)
                    .useInteractiveGuideline(true)
                    .duration(0);
            } else {
                chart = nv.models.lineChart()
                    .useInteractiveGuideline(true)
                    .duration(0);
                chart.defined(function(point) {
                    return point.y !== null && point.y !== undefined && !isNaN(point.y);
                });
                if (kind === 'thermal') {
                    chart.interpolate('step-after');
                } else if (displayMode === 'smooth') {
                    chart.interpolate('monotone');
                } else {
                    chart.interpolate('linear');
                }
                chart.forceX([x0, x1]);
            }
            if (kind === 'percent') {
                chart.yDomain([0, 100]);
                chart.forceY([0, 100]);
            } else if (kind === 'thermal') {
                chart.yDomain([0, 4]);
                chart.forceY([0, 4]);
                chart.yAxis.tickValues([0, 1, 2, 3, 4]);
            } else if (kind === 'bytes' || kind === 'watts' || kind === 'load' || kind === 'mb') {
                // Keep the domain non-negative. Flat asleep charts otherwise
                // get a padded ± range and broken unit labels.
                var yMax = stacking ? stackMax : seriesYMax(data);
                if (yMax <= 0) {
                    yMax = 1;
                }
                chart.yDomain([0, yMax]);
                chart.forceY([0, yMax]);
            } else {
                chart.forceY([0]);
            }
            chart.xAxis.tickFormat(function(d) {
                return moment(d).format(span > 2 * 86400000 ? 'MMM D HH:mm' : 'HH:mm');
            });
            chart.yAxis.tickFormat(function(d) {
                return formatY(kind, d);
            });
            chart.xAxis.showMaxMin(false);
            chart.yAxis.showMaxMin(false);
            // Caching-report style: format the UIG tooltip (not chart.tooltip).
            if (chart.interactiveLayer && chart.interactiveLayer.tooltip) {
                var uigTip = chart.interactiveLayer.tooltip;
                uigTip.headerFormatter(function(d) {
                    return moment(d).format(span > 2 * 86400000 ? 'MMM D HH:mm' : 'HH:mm');
                });
                uigTip.valueFormatter(function(d) {
                    if (d === null || d === undefined) {
                        return '';
                    }
                    return formatY(kind, d);
                });
            }
            // Bottom: closer to summary. Top: leave room for legend so UIG
            // overlay does not steal legend clicks (multiBar default is tight).
            var m = chart.margin();
            chart.margin({
                top: Math.max(m.top || 0, 30),
                right: m.right,
                bottom: 28,
                left: m.left
            });
            var svg = document.getElementById('sysmetrics-chart');
            d3.select(svg)
                .datum(data)
                .call(chart);
            bindLegendAltClick(svg);
            bindTopProcsHover();
            if (fitChartHeight()) {
                chart.update();
            }
            // Reassign every draw so a prior tab inject cannot leave a stale handler.
            window.sysmetricsChartResize = function() {
                scheduleFitChartHeight();
            };
            if (!window.sysmetricsChartResizeBound) {
                window.sysmetricsChartResizeBound = true;
                nv.utils.windowResize(function() {
                    if (typeof window.sysmetricsChartResize === 'function') {
                        window.sysmetricsChartResize();
                    }
                });
            }
            return chart;
        });
    }

    // nvd3 appends one .nvtooltip per chart instance; redraws leave orphans
    // (sometimes under <html>, not only <body>), which then stack on hover.
    function clearNvTooltips() {
        d3.selectAll('.nvtooltip').remove();
    }

    function clearChart() {
        drawToken++;
        clearNvTooltips();
        d3.select('#sysmetrics-chart').selectAll('*').remove();
        chart = null;
        var svg = document.getElementById('sysmetrics-chart');
        if (svg) {
            svg.style.height = '';
        }
        $('#sysmetrics-summary').empty().hide();
        $('#sysmetrics-procs').empty().hide();
        $('#sysmetrics-latest').empty();
        procsMode = 'range';
        procsSpikeIndex = null;
    }

    function nextRange(seconds) {
        var i;
        for (i = 0; i < ranges.length; i++) {
            if (ranges[i] > seconds) {
                return ranges[i];
            }
        }
        return null;
    }

    function selectRangeButton(seconds) {
        rangeSeconds = seconds;
        $('#sysmetrics-range button').removeClass('btn-primary active').addClass('btn-default');
        $('#sysmetrics-range button[data-range="' + seconds + '"]').removeClass('btn-default').addClass('btn-primary active');
    }

    function applyPayload(data) {
        payload = data;
        if (autoWiden && data) {
            var latestAge = data.latest_ts ? (Math.floor(Date.now() / 1000) - data.latest_ts) : null;
            var presentCount = 0;
            var pi;
            if (data.present) {
                for (pi = 0; pi < data.present.length; pi++) {
                    if (data.present[pi]) {
                        presentCount++;
                    }
                }
            }
            var coverage = data.step ? (presentCount * data.step) / rangeSeconds : 0;
            var sparse = (!data.count && data.has_history) ||
                (latestAge !== null && latestAge > rangeSeconds / 2 && coverage < 0.25);
            if (sparse) {
                var wider = nextRange(rangeSeconds);
                if (wider) {
                    selectRangeButton(wider);
                    loadRange(wider);
                    return;
                }
            }
        }
        autoWiden = false;
        if (!data || data.error || (!data.count && !data.has_history)) {
            $('#sysmetrics-body').hide();
            $('#sysmetrics-msg').text(i18n.t('sysmetrics.no_collector')).show();
            return;
        }
        $('#sysmetrics-msg').hide();
        $('#sysmetrics-body').show();
        updateCaption();
        if (!data.count) {
            clearChart();
            $('#sysmetrics-chart').hide();
            $('#sysmetrics-note').text(i18n.t('sysmetrics.no_samples_in_range')).show();
            return;
        }
        showNote();
        updateSummary();
        if ($('#sysmetrics-tab').hasClass('active')) {
            draw();
        }
    }

    var CACHE_TTL_MS = 300000;

    function cacheFresh(seconds) {
        var hit = cache[seconds];
        if (!hit) {
            return null;
        }
        if (Date.now() - hit.at > CACHE_TTL_MS) {
            delete cache[seconds];
            return null;
        }
        return hit.data;
    }

    function loadRange(seconds, keepChart) {
        var hit = cacheFresh(seconds);
        if (hit) {
            applyPayload(hit);
            return;
        }
        var requested = seconds;
        var token = ++inflight;
        if (!keepChart) {
            payload = null;
            $('#sysmetrics-msg').text(i18n.t('listing.loading')).show();
            $('#sysmetrics-note').hide().empty();
            clearChart();
        }
        $.getJSON(appUrl + '/module/sysmetrics/get_graph/' + serialNumber + '/' + requested, function(data) {
            cache[requested] = {data: data, at: Date.now()};
            if (token !== inflight || rangeSeconds !== requested) {
                return;
            }
            applyPayload(data);
        }).fail(function() {
            if (token !== inflight || rangeSeconds !== requested) {
                return;
            }
            // keepChart refreshes retain the old payload: never hide its controls.
            if (!payload && Object.keys(cache).length === 0) {
                $('#sysmetrics-body').hide();
            }
            $('#sysmetrics-msg').text(i18n.t('sysmetrics.load_failed')).show();
        });
    }

    function start() {
        if (started) {
            if (!cacheFresh(rangeSeconds)) {
                loadRange(rangeSeconds, true);
            } else if (payload && payload.count && $('#sysmetrics-tab').hasClass('active')) {
                draw();
            }
            return;
        }
        started = true;
        loadRange(rangeSeconds);
    }

    $(document).on('shown.bs.tab', 'a[href="#sysmetrics-tab"]', function() {
        start();
    });

    function showNote() {
        var note = $('#sysmetrics-note');
        if (payload && !payload.count && payload.has_history) {
            note.text(i18n.t('sysmetrics.no_samples_in_range')).show();
            return;
        }
        // Plain-language note under the chart (same pattern as thermal).
        var noteKeys = {
            cpu_gpu: 'sysmetrics.cpu_gpu_note',
            user_sys: 'sysmetrics.user_sys_note',
            load: 'sysmetrics.load_note',
            disk: 'sysmetrics.disk_note',
            network: 'sysmetrics.network_note',
            power: 'sysmetrics.power_note',
            pressure: 'sysmetrics.pressure_note',
            memory: 'sysmetrics.memory_note',
            thermal: 'sysmetrics.thermal_note'
        };
        var key = noteKeys[active];
        if (key && payload && payload.count) {
            note.text(i18n.t(key, {minutes: sampleMinutes()})).show();
        } else {
            note.hide().empty();
        }
    }

    $('#sysmetrics-series').on('click', 'button', function() {
        active = $(this).data('series');
        $('#sysmetrics-series button').removeClass('btn-primary active').addClass('btn-default');
        $(this).removeClass('btn-default').addClass('btn-primary active');
        syncDisplayButtons();
        updateCaption();
        showNote();
        if (payload && payload.count) {
            updateSummary();
            draw();
        }
    });

    $('#sysmetrics-display').on('click', 'button', function() {
        var mode = $(this).data('display');
        if (mode === 'stacked' && !canStack()) {
            return;
        }
        displayMode = mode;
        syncDisplayButtons();
        if (payload && payload.count) {
            draw();
        }
    });

    $('#sysmetrics-range').on('click', 'button', function() {
        autoWiden = false;
        rangeSeconds = Number($(this).data('range'));
        $('#sysmetrics-range button').removeClass('btn-primary active').addClass('btn-default');
        $(this).removeClass('btn-default').addClass('btn-primary active');
        if (started) {
            loadRange(rangeSeconds);
        }
    });

    // Only show when usage_stats is an active module (client tab present).
    if ($('.client-tabs a[href="#usage_stats-tab"]').length) {
        $('#usage_stats_btn').show();
        var $liveLink = $('#sysmetrics-live');
        if ($liveLink.data('bs.tooltip')) {
            $liveLink.tooltip('destroy');
        }
        $liveLink.tooltip({
            placement: 'top',
            container: 'body',
            trigger: 'hover'
        });
        $liveLink.on('click', function() {
            $liveLink.tooltip('hide');
        });
    }

    $('#sysmetrics-tab [data-toggle="tooltip"]').each(function() {
        var $el = $(this);
        if ($el.data('bs.tooltip')) {
            $el.tooltip('destroy');
        }
        $el.tooltip({
            placement: $el.data('placement') || 'top',
            container: 'body',
            trigger: 'hover'
        });
        $el.on('click', function() {
            $el.tooltip('hide');
        });
    });

    if ($('#sysmetrics-tab').hasClass('active')) {
        start();
    }
});
</script>

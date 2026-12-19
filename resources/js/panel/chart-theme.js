// Chart look: panel font and theme colours, kept in sync when the theme switches

const COLOR_KEYS = ['backgroundColor', 'borderColor', 'pointBackgroundColor', 'pointBorderColor', 'hoverBackgroundColor', 'hoverBorderColor'];

const readVar = (name) => getComputedStyle(document.body).getPropertyValue(name).trim();

// Swap a brand colour for its new value, keeping any alpha suffix such as '33'
const swapColor = (value, swaps) => {
    if (Array.isArray(value)) {
        return value.map((item) => swapColor(item, swaps));
    }
    if (typeof value !== 'string') {
        return value;
    }
    for (const [from, to] of swaps) {
        if (from && to && value.toLowerCase().startsWith(from.toLowerCase())) {
            return to + value.slice(from.length);
        }
    }
    return value;
};

export function applyChartDefaults(chart) {
    chart.defaults.font.family = getComputedStyle(document.body).fontFamily || 'Vazirmatn, system-ui, sans-serif';
    chart.defaults.color = readVar('--color-text-muted') || '#7f7f7f';
    chart.defaults.borderColor = readVar('--color-border') || 'rgba(127, 127, 127, 0.2)';
}

// Scale and legend colours are resolved once per chart, so set them on each chart directly
const paintInstance = (chart, instance) => {
    const options = instance.config.options;
    const scales = options.scales ??= {};
    Object.keys(instance.scales).forEach((id) => {
        const scale = scales[id] ??= {};
        (scale.grid ??= {}).color = chart.defaults.borderColor;
        (scale.ticks ??= {}).color = chart.defaults.color;
    });
    const plugins = options.plugins ??= {};
    const legend = plugins.legend ??= {};
    (legend.labels ??= {}).color = chart.defaults.color;
};

const redraw = (chart) => {
    Object.values(chart.instances).forEach((instance) => {
        paintInstance(chart, instance);
        instance.update('none');
    });
};

export function watchChartTheme(chart) {
    new MutationObserver(() => {
        const primary = readVar('--panel-primary');
        const secondary = readVar('--panel-secondary');
        const swaps = [[window.primaryColor, primary], [window.secondaryColor, secondary]];

        applyChartDefaults(chart);
        Object.values(chart.instances).forEach((instance) => {
            instance.data.datasets.forEach((dataset) => {
                COLOR_KEYS.forEach((key) => {
                    if (dataset[key] !== undefined) {
                        dataset[key] = swapColor(dataset[key], swaps);
                    }
                });
            });
        });
        redraw(chart);

        window.primaryColor = primary;
        window.secondaryColor = secondary;
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });

    // Redraw once web fonts are ready so labels use Vazirmatn
    document.fonts?.ready.then(() => {
        applyChartDefaults(chart);
        redraw(chart);
    });
}

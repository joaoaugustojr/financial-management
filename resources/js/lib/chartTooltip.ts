import { h, render } from 'vue';
import ChartTooltip from '@/components/charts/ChartTooltip.vue';
import type { TooltipContent } from '@/components/charts/ChartTooltip.vue';

/**
 * A unovis crosshair template: renders ChartTooltip to HTML on the client only, so the
 * server and the browser render the same markup (the kit's componentToString does not).
 */
export function tooltipTemplate<T>(content: (datum: T) => TooltipContent) {
    return (datum: T): string => {
        const element = document.createElement('div');
        render(h(ChartTooltip<T>, { payload: datum, content }), element);

        return element.innerHTML;
    };
}
